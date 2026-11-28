<?php

namespace App\Filament\Admin\Pages;

use App\Models\User;
use App\Services\BulkDataService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\WithFileUploads;
use UnitEnum;

class BulkData extends Page
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('super_admin') || $user->can('catalog.manage'));
    }

    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Bulk import / export';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.admin.pages.bulk-data';

    public string $type = 'brands';

    public $file;

    public bool $dryRun = true;

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    /**
     * @return array<string, string>
     */
    public function getTypeOptionsProperty(): array
    {
        return app(BulkDataService::class)->typeOptions();
    }

    public function updatedType(): void
    {
        $this->result = null;
    }

    public function preview(BulkDataService $data): void
    {
        $this->validate([
            'type' => 'required|string',
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

        $rows = $data->readFile($this->file);
        $this->result = $data->import($this->type, $rows, true) + ['rows' => count($rows)];

        $this->notifyResult('Dry run complete');
    }

    public function import(BulkDataService $data): void
    {
        $this->validate([
            'type' => 'required|string',
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

        $rows = $data->readFile($this->file);
        $this->result = $data->import($this->type, $rows, false) + ['rows' => count($rows)];

        $this->notifyResult('Import finished');
    }

    protected function notifyResult(string $title): void
    {
        $errors = count($this->result['errors'] ?? []);

        Notification::make()
            ->title($title)
            ->body($errors > 0
                ? "{$errors} row(s) need attention. Download the validation report for details."
                : 'All rows passed validation.')
            ->{$errors > 0 ? 'warning' : 'success'}()
            ->send();
    }
}
