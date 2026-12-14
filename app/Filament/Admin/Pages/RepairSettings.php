<?php

namespace App\Filament\Admin\Pages;

use App\Console\Commands\RequestRepairReviews;
use App\Models\Setting;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/** @property-read Schema $form */
class RepairSettings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected string $view = 'filament.admin.pages.repair-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'super_admin']) ?? false;
    }

    private const LIMITS = [
        'admin_waive' => 'authority.admin.waive_limit', 'admin_return' => 'authority.admin.refund_limit',
        'manager_waive' => 'authority.store_manager.waive_limit', 'manager_return' => 'authority.store_manager.refund_limit',
    ];

    public function mount(): void
    {
        $values = ['unclaimed' => filter_var(Setting::get('repairs.unclaimed_process', false), FILTER_VALIDATE_BOOL)];
        foreach (self::LIMITS as $field => $key) {
            $values[$field] = (int) Setting::get($key, 0);
        }
        $values['review_url'] = Setting::get('repairs.google_review_url', '');
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $fields = [Toggle::make('unclaimed')->label('Unclaimed-device process')->helperText('Reminders always run. This switch permits formal notices and disposal after the waiting periods.')];
        foreach (self::LIMITS as $field => $key) {
            $fields[] = TextInput::make($field)->label(ucfirst(str_replace('_', ' ', $field)).' limit (paise)')->required()->integer()->minValue(0)->maxValue(999999999);
        }

        $fields[] = TextInput::make('review_url')->label('Google Business review URL')->url()->maxLength(1000)->rules(['nullable', RequestRepairReviews::URL_RULE])->helperText('Blank disables review invitations.');

        return $schema->components($fields)->statePath('data');
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $state = $this->form->getState();
        DB::transaction(function () use ($state) {
            foreach (self::LIMITS as $field => $key) {
                Setting::set($key, (int) $state[$field], 'authority', 'integer');
            }
            Setting::set('repairs.google_review_url', trim((string) ($state['review_url'] ?? '')), 'repairs');
            Setting::set('repairs.unclaimed_process', (int) $state['unclaimed'], 'repairs', 'boolean');
            activity()->causedBy(auth()->user())->withProperties($state)->log('Repair settings changed');
        });
        Notification::make()->success()->title('Repair settings saved')->send();
    }
}
