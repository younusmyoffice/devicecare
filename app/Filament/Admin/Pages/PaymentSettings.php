<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class PaymentSettings extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('settings.manage'));
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Payments & payouts';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.admin.pages.payment-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'active_gateways' => app(PaymentManager::class)->active(),
            'payout_driver' => config('payments.payouts.driver', 'manual'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                CheckboxList::make('active_gateways')
                    ->label('Active payment gateways')
                    ->options([
                        'razorpay' => 'Razorpay',
                        'cashfree' => 'Cashfree',
                    ])
                    ->required()
                    ->helperText('Customers choose between the enabled gateways at checkout. COD is always available up to the configured limit.'),
                Select::make('payout_driver')
                    ->label('Payout driver')
                    ->options([
                        'manual' => 'Manual (record UPI / cash / bank payouts by hand)',
                        'cashfree' => 'Cashfree Payouts',
                        'razorpayx' => 'RazorpayX Payouts',
                    ])
                    ->required()
                    ->helperText('Requires the matching keys in .env. Failed payouts can always be retried or paid manually.'),
            ])
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save payment settings')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        Setting::set('payments.active_gateways', array_values($state['active_gateways']), 'payments', 'json');

        Notification::make()->title('Payment settings saved')->success()->send();
    }
}
