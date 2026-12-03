<?php

namespace App\Filament\Admin\Resources\CustomerSegments;

use App\Filament\Admin\Resources\CustomerSegments\Pages\ListCustomerSegments;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\City;
use App\Models\CustomerSegment;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class CustomerSegmentResource extends PermissionAwareResource
{
    protected static ?string $model = CustomerSegment::class;

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    public static function permission(): string
    {
        return 'support.manage';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()->maxLength(100)->unique(ignoreRecord: true),
            Select::make('filters.city_id')->label('City')->options(fn () => City::pluck('name', 'id')),
            Select::make('filters.tag_id')->label('Tag')->options(fn () => DB::table('customer_tags')->pluck('name', 'id')),
            TextInput::make('filters.repair_days')->label('Repair within last N days')->integer()->minValue(1)->maxValue(3650),
            Toggle::make('filters.no_purchase')->label('No paid orders')]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('members')->state(fn (CustomerSegment $record) => $record->members()->count())])
            ->recordActions([EditAction::make(), Action::make('export')->action(fn (CustomerSegment $record) => response()->streamDownload(function () use ($record) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Customer ID', 'Name', 'Email', 'Phone'], ',', '"', '');
                foreach ($record->members()->orderBy('id')->cursor() as $member) {
                    $row = [$member->id, $member->name, $member->email, $member->phone];
                    fputcsv($file, array_map(fn ($cell) => preg_match('/^[\s=+@-]/', (string) $cell) ? "'".$cell : $cell, $row), ',', '"', '');
                }
                fclose($file);
            }, 'segment-'.$record->id.'.csv', ['Content-Type' => 'text/csv'])), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomerSegments::route('/')];
    }
}
