<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class BrandingSettings extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('settings.manage'));
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-paint-brush';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Branding';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.admin.pages.branding-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $keys = [
            'name', 'tagline', 'logo', 'favicon', 'og_image', 'primary_color', 'accent_color',
            'address', 'gstin', 'phone', 'whatsapp', 'email', 'support_email', 'social_facebook',
            'social_instagram', 'social_linkedin', 'social_youtube', 'store_locations',
        ];

        $state = [];
        foreach ($keys as $key) {
            $state[$key] = setting('brand.'.$key);
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')->columns(2)->schema([
                    TextInput::make('name')->required(),
                    TextInput::make('tagline'),
                    FileUpload::make('logo')->image()->disk('public')->directory('brand')->imageEditor(),
                    FileUpload::make('favicon')->image()->disk('public')->directory('brand'),
                    FileUpload::make('og_image')->image()->disk('public')->directory('brand'),
                ]),
                Section::make('Colours')->columns(2)->schema([
                    ColorPicker::make('primary_color')->default('#0F766E'),
                    ColorPicker::make('accent_color')->default('#F59E0B'),
                ]),
                Section::make('Contact & compliance')->columns(2)->schema([
                    TextInput::make('phone')->tel(),
                    TextInput::make('whatsapp')->tel(),
                    TextInput::make('email')->email(),
                    TextInput::make('support_email')->email(),
                    TextInput::make('gstin')->maxLength(20),
                    Textarea::make('address')->rows(2)->columnSpanFull(),
                ]),
                Section::make('Social links')->columns(2)->schema([
                    TextInput::make('social_facebook')->url(),
                    TextInput::make('social_instagram')->url(),
                    TextInput::make('social_linkedin')->url(),
                    TextInput::make('social_youtube')->url(),
                ]),
                Section::make('Store locations')->schema([
                    Repeater::make('store_locations')
                        ->schema([
                            TextInput::make('name')->required(),
                            TextInput::make('address')->required(),
                            TextInput::make('map_url')->url(),
                            TextInput::make('hours')->placeholder('Mon–Sat, 10am–7pm'),
                            TextInput::make('phone')->tel(),
                        ])
                        ->columns(2)
                        ->defaultItems(0),
                ]),
            ])
            ->statePath('data');
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Save branding')->submit('save')];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            Setting::set('brand.'.$key, $value === '' ? null : $value, 'brand', is_array($value) ? 'json' : 'string');
        }

        Notification::make()->title('Branding saved')->success()->send();
    }
}
