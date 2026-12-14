<?php

namespace App\Livewire\Staff;

use App\Models\DeviceIntake;
use App\Models\RepairJob;
use App\Models\User;
use App\Services\DeviceIntakeService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Phone-first staff page that records what the shop received at intake or
 * handed back at delivery. A saved record is shown read-only; only an admin
 * may correct it.
 */
#[Layout('components.layouts.site')]
class DeviceIntakeForm extends Component
{
    use WithFileUploads;

    public RepairJob $job;

    #[Locked]
    public string $stage = DeviceIntake::STAGE_INTAKE;

    #[Locked]
    public ?DeviceIntake $record = null;

    public string $conditionNotes = '';

    public string $visibleDamage = '';

    public string $accessories = '';

    public string $serialNumber = '';

    public string $estimatedValue = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $newPhotos = [];

    /** @var list<string> */
    #[Locked]
    public array $existingPhotos = [];

    public string $statusMessage = '';

    public function mount(RepairJob $job, string $stage = DeviceIntake::STAGE_INTAKE): void
    {
        abort_unless(in_array($stage, [DeviceIntake::STAGE_INTAKE, DeviceIntake::STAGE_HANDOVER], true), 404);

        $this->authorizeStaff($job);

        $this->job = $job->load('user', 'deviceModel', 'brand');
        $this->stage = $stage;
        $this->record = $job->intakes()->where('stage', $stage)->with('recordedBy')->first();

        if ($this->record) {
            $this->fillFromRecord($this->record);
        } else {
            $this->existingPhotos = [];
        }
    }

    public function save(DeviceIntakeService $intakes): void
    {
        $this->authorizeStaff($this->job);

        abort_if($this->isLocked(), 403);
        $required = $this->stage === 'intake' ? 'required' : 'nullable';
        $this->validate([
            'conditionNotes' => ['required', 'string', 'max:2000'],
            'visibleDamage' => [$required, 'string', 'max:1000'],
            'accessories' => [$required, 'string', 'max:500'],
            'serialNumber' => [$required, 'string', 'max:120'],
            'estimatedValue' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'newPhotos' => ['array', 'max:8'],
            'newPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $data = [
            'condition_notes' => $this->conditionNotes,
            'visible_damage' => $this->visibleDamage,
            'accessories' => $this->accessories,
            'serial_number' => $this->serialNumber,
            'estimated_value' => $this->estimatedValue,
            'photos' => $this->newPhotos,
        ];

        if ($this->record) {
            if (! auth()->user()?->hasAnyRole(['super_admin', 'admin'])) {
                abort(403);
            }
            $this->record = $intakes->correct($this->record, $data, auth()->user());
            $this->statusMessage = 'Record corrected. The change is in the audit log.';
        } else {
            try {
                $this->record = $intakes->record($this->job, $this->stage, $data, auth()->user());
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    $this->addError($field === 'photos' ? 'newPhotos' : $field, $messages[0]);
                }

                return;
            }
            $this->statusMessage = $this->record->isIntake()
                ? 'Intake recorded. The customer gets the job card by email.'
                : 'Handover recorded.';
        }

        $this->fillFromRecord($this->record);
        $this->job->refresh();
    }

    public function isLocked(): bool
    {
        return $this->record !== null && ! auth()->user()?->hasAnyRole(['super_admin', 'admin']);
    }

    protected function fillFromRecord(DeviceIntake $record): void
    {
        $this->conditionNotes = $record->condition_notes;
        $this->visibleDamage = (string) $record->visible_damage;
        $this->accessories = implode(', ', $record->accessoriesList());
        $this->serialNumber = (string) $record->serial_number;
        $this->estimatedValue = number_format($record->estimated_value / 100, 2, '.', '');
        $this->existingPhotos = $record->photos ?? [];
        $this->newPhotos = [];
    }

    protected function authorizeStaff(RepairJob $job): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User && DeviceIntakeService::canRecord($job, $actor), 403);
    }

    public function render()
    {
        return view('livewire.staff.device-intake', [
            'locked' => $this->isLocked(),
        ]);
    }
}
