<?php

namespace App\Filament\Admin\Resources\Leads;

use App\Filament\Admin\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\PermissionAwareResource;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeadResource extends PermissionAwareResource
{
    protected static ?string $model = Lead::class;

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    public static function permission(): string
    {
        return 'support.manage';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('stage')->options(array_combine(Lead::STAGES, Lead::STAGES))->required(),
            Select::make('owner_id')->options(fn () => User::role(['support_agent', 'admin', 'super_admin'])->where('is_active', true)->pluck('name', 'id')),
            DatePicker::make('follow_up_on'), Textarea::make('notes')->maxLength(8000),
            TextInput::make('converted_customer_id')->integer()->rule(Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('type', ['customer', 'business_customer'])->whereNull('deleted_at'))),
            TextInput::make('converted_order_id')->integer()->exists('orders', 'id'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('email'), TextColumn::make('phone'), TextColumn::make('stage')->badge(), TextColumn::make('follow_up_on')->sortable()])
            ->recordActions([EditAction::make(), Action::make('history')->label('Notes and tasks')
                ->modalContent(fn (Lead $record) => view('filament.admin.crm.lead-notes', ['lead' => $record, 'entries' => DB::table('crm_follow_ups')->where('lead_id', $record->id)->latest('id')->get()]))
                ->modalSubmitAction(false), Action::make('task')->label('Add note or task')->schema([Textarea::make('body')->required()->maxLength(4000), DatePicker::make('due_on')])
                ->action(fn (Lead $record, array $data) => DB::table('crm_follow_ups')->insert($data + ['lead_id' => $record->id, 'owner_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]))]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLeads::route('/')];
    }
}
