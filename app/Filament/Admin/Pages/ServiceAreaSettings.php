<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Models\User;
use App\Services\PickupArea;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ServiceAreaSettings extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('settings.manage'));
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Service area';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.admin.pages.service-area-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $area = app(PickupArea::class);

        $this->form->fill([
            'pickup_pincodes' => array_column($area->allowlist(), 'pincode'),
            'pickup_charge' => intdiv($area->charge(), 100),
            'pickup_beyond_city' => $area->beyondCityEnabled(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pickup and drop charge')->columns(2)->schema([
                    TextInput::make('pickup_charge')
                        ->label('Charge (₹)')
                        ->required()->integer()->maxValue(100000)
                        ->minValue(0)
                        ->default(0)
                        ->helperText('Shown in the booking wizard before the customer confirms. Use 0 for free pickup and drop.'),
                ]),
                Section::make('Pickup and drop area')->schema([
                    CheckboxList::make('pickup_pincodes')
                        ->label('Approved Karnataka pincodes')
                        ->options(collect($this->directory())->mapWithKeys(fn ($item) => [
                            $item['pincode'] => $item['pincode'].' '.$item['place'].($item['beyond_city'] ? ' (nearby)' : ''),
                        ])->all())
                        ->columns(3)->searchable()->bulkToggleable(),
                ]),
                Section::make('Nearby areas')->schema([
                    Toggle::make('pickup_beyond_city')
                        ->label('Offer pickup and drop in selected nearby Karnataka areas')
                        ->helperText('Keep this off until the lawyer approves the service-delivery wording. Shop visits are open to every pincode in any case.'),
                ]),
            ])
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Save service area')->submit('save')];
    }

    private function directory(): array
    {
        return app(PickupArea::class)->defaults();
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $state = $this->form->getState();
        $selected = array_map('strval', $state['pickup_pincodes'] ?? []);
        $pincodes = array_values(array_filter($this->directory(), fn ($item) => in_array($item['pincode'], $selected, true)));
        abort_unless(count($pincodes) === count($selected), 422);

        DB::transaction(function () use ($pincodes, $state) {
            Setting::set(PickupArea::PINCODES_KEY, $pincodes, 'service_area', 'json');
            Setting::set(PickupArea::CHARGE_KEY, (int) $state['pickup_charge'], 'service_area', 'integer');
            Setting::set(PickupArea::BEYOND_CITY_KEY, (bool) ($state['pickup_beyond_city'] ?? false), 'service_area', 'boolean');
        });

        Notification::make()->title('Service area saved')->success()->send();
    }
}
