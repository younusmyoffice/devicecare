<?php

namespace App\Filament\Technician\Resources\AmcVisits;

use App\Filament\Technician\Resources\AmcVisits\Pages\ListAmcVisits;
use App\Models\AmcVisit;
use App\Services\AmcService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AmcVisitResource extends Resource
{
    protected static ?string $model = AmcVisit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $navigationLabel = 'AMC visits';

    protected static ?string $modelLabel = 'AMC visit';

    public static function canViewAny(): bool
    {
        return feature_enabled('amc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(fn (Builder $q) => $q->where('technician_id', auth()->id())->orWhereNull('technician_id'))
            ->with('contract');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract.code')->label('Contract')->searchable(),
                TextColumn::make('contract.company_name')->label('Customer')->searchable(),
                TextColumn::make('scheduled_for')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'completed' => 'success', 'in_progress' => 'warning', 'missed' => 'danger', default => 'gray',
                }),
                TextColumn::make('check_in_at')->dateTime('d M, h:i A')->placeholder('—')->label('Checked in'),
            ])
            ->defaultSort('scheduled_for')
            ->recordActions([
                Action::make('checkIn')
                    ->label('Check in')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->visible(fn (AmcVisit $record): bool => ! $record->check_in_at)
                    ->requiresConfirmation()
                    ->action(function (AmcVisit $record): void {
                        app(AmcService::class)->checkIn($record, auth()->user());
                        Notification::make()->title('Checked in')->body('A sign-off code was sent to the customer.')->success()->send();
                    }),
                Action::make('complete')
                    ->label('Complete visit')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (AmcVisit $record): bool => $record->check_in_at && $record->status !== 'completed')
                    ->schema([
                        TextInput::make('otp')->label('Customer sign-off code')->required()->length(4),
                        CheckboxList::make('checklist')
                            ->options([
                                'Hardware inspection' => 'Hardware inspection',
                                'OS updates' => 'OS updates',
                                'Virus scan' => 'Virus scan',
                                'Backup check' => 'Backup check',
                                'Cleaning' => 'Cleaning',
                            ])
                            ->columns(2),
                        Textarea::make('notes')->label('Work done')->rows(3),
                        Textarea::make('recommendations')->rows(2),
                        TextInput::make('signed_by')->label('Signed off by (customer name)'),
                    ])
                    ->action(function (AmcVisit $record, array $data): void {
                        $checklist = collect($data['checklist'] ?? [])->mapWithKeys(fn ($item) => [$item => true])->all();

                        try {
                            $visit = app(AmcService::class)->complete(
                                $record,
                                auth()->user(),
                                (string) $data['otp'],
                                $checklist,
                                $data['notes'] ?? null,
                                $data['recommendations'] ?? null,
                                $data['signed_by'] ?? null,
                            );

                            $path = 'amc-reports/'.$visit->contract->code.'-'.$visit->id.'.pdf';
                            Storage::disk('local')->put($path, app(AmcService::class)->report($visit));
                            $visit->update(['report_path' => $path]);

                            Notification::make()->title('Visit completed. Report ready.')->success()->send();
                        } catch (ValidationException $e) {
                            Notification::make()->title('Could not complete visit')->body(collect($e->errors())->flatten()->first())->danger()->send();
                        }
                    }),
                Action::make('report')
                    ->label('Report')
                    ->icon('heroicon-o-document-arrow-down')
                    ->visible(fn (AmcVisit $record): bool => $record->status === 'completed')
                    ->url(fn (AmcVisit $record): string => route('amc.visits.report', $record))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAmcVisits::route('/'),
        ];
    }
}
