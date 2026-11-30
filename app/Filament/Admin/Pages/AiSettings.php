<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class AiSettings extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('settings.manage'));
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'AI settings';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.admin.pages.ai-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $state = config('ai');
        unset($state['api_key']);
        foreach ($state as $key => $default) {
            $state[$key] = Setting::get('ai.'.$key, $default);
        }
        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        $fields = [];
        foreach (config('ai') as $key => $default) {
            if ($key === 'api_key') {
                continue;
            }
            $fields[] = match ($key) {
                'enabled', 'fallbacks_enabled' => Toggle::make($key),
                'driver' => Select::make($key)->options(['fake' => 'Fake', 'anthropic' => 'Anthropic'])->required(),
                'effort' => Select::make($key)->options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'])->required(),
                'model' => TextInput::make($key)->required()->maxLength(128),
                default => TextInput::make($key)->integer()->minValue(0)->required(),
            };
        }

        return $schema->components($fields)->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $state = $this->form->getState();
        if (app()->isProduction() && $state['enabled'] && $state['driver'] !== 'anthropic') {
            throw ValidationException::withMessages(['data.driver' => 'Choose Anthropic for production.']);
        }
        DB::transaction(function () use ($state) {
            foreach ($state as $key => $value) {
                Setting::set('ai.'.$key, is_bool($value) ? (int) $value : $value, 'ai');
            }
        });
        Notification::make()->title('AI settings saved')->success()->send();
    }
}
