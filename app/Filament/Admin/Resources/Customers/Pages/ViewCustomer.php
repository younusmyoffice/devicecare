<?php

namespace App\Filament\Admin\Resources\Customers\Pages;

use App\Filament\Admin\Resources\Customers\CustomerResource;
use App\Models\User;
use App\Services\Crm\CustomerProfile;
use App\Services\Crm\MergeCustomers;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class ViewCustomer extends ViewRecord
{
    use WithPagination;

    protected static string $resource = CustomerResource::class;

    protected string $view = 'filament.admin.crm.customer';

    public string $tab = 'Timeline';

    public function showTab(string $tab): void
    {
        abort_unless(isset(CustomerProfile::TABS[$tab]), 404);
        $this->tab = $tab;
        $this->resetPage();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tags')->fillForm(fn (User $record) => ['tags' => DB::table('customer_tag_user')->where('user_id', $record->id)->pluck('customer_tag_id')->all()])
                ->schema([Select::make('tags')->multiple()->options(fn () => DB::table('customer_tags')->orderBy('name')->pluck('name', 'id'))
                    ->createOptionForm([TextInput::make('name')->required()->maxLength(80)->unique('customer_tags', 'name')])
                    ->createOptionUsing(fn ($data) => DB::table('customer_tags')->insertGetId(['name' => $data['name']]))])
                ->action(fn (User $record, array $data) => DB::transaction(function () use ($record, $data) {
                    User::whereKey($record->id)->lockForUpdate()->firstOrFail();
                    DB::table('customer_tag_user')->where('user_id', $record->id)->delete();
                    foreach ($data['tags'] as $tag) {
                        DB::table('customer_tag_user')->insert(['user_id' => $record->id, 'customer_tag_id' => $tag]);
                    }
                })),
            Action::make('note')->label('Add note or task')->schema([Textarea::make('body')->required()->maxLength(4000), DatePicker::make('due_on')])
                ->action(fn (User $record, array $data) => DB::table('crm_follow_ups')->insert($data + ['user_id' => $record->id, 'owner_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()])),
            Action::make('merge')->label('Merge into another customer')->visible(fn () => auth()->user()->hasRole('super_admin'))
                ->schema([TextInput::make('destination')->label('Surviving customer ID')->integer()->required()])->requiresConfirmation()
                ->action(function (User $record, array $data) {
                    app(MergeCustomers::class)->merge(auth()->user(), $record->id, (int) $data['destination']);
                    $this->redirect(CustomerResource::getUrl('view', ['record' => $data['destination']]));
                }),
        ];
    }
}
