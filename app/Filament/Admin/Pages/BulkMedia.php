<?php

namespace App\Filament\Admin\Pages;

use App\Models\User;
use App\Services\BulkMediaService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;
use UnitEnum;

class BulkMedia extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ($user->hasRole('super_admin') || (feature_enabled('shop') && $user->can('catalog.manage')));
    }

    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Shop';

    protected static ?string $navigationLabel = 'Bulk product photos';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.admin.pages.bulk-media';

    /** @var array<int, mixed> */
    public array $photos = [];

    public $zip;

    public string $altPrefix = '';

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public function import(BulkMediaService $media): void
    {
        $this->validate([
            'photos.*' => 'nullable|image|max:8192',
            'zip' => 'nullable|file|mimes:zip|max:20480',
            'altPrefix' => 'nullable|string|max:190',
        ]);

        if ($this->photos === [] && ! $this->zip) {
            Notification::make()->title('Choose photos or a ZIP file first')->warning()->send();

            return;
        }

        $result = ['imported' => 0, 'skipped' => []];

        if ($this->zip) {
            $zipResult = $media->importZip($this->zip);
            $result['imported'] += $zipResult['imported'];
            $result['skipped'] = array_merge($result['skipped'], $zipResult['skipped']);
        }

        if ($this->photos !== []) {
            $photoResult = $media->import($this->photos, $this->altPrefix ?: null);
            $result['imported'] += $photoResult['imported'];
            $result['skipped'] = array_merge($result['skipped'], $photoResult['skipped']);
        }

        $this->result = $result;
        $this->photos = [];
        $this->zip = null;

        Notification::make()
            ->title($result['imported'].' photo(s) converted to WebP')
            ->body(count($result['skipped']) > 0 ? count($result['skipped']).' file(s) skipped.' : 'All files mapped by SKU.')
            ->{$result['imported'] > 0 ? 'success' : 'warning'}()
            ->send();
    }
}
