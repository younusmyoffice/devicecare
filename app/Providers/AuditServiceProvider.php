<?php

namespace App\Providers;

use App\Models\InventoryStageLog;
use App\Models\NotificationLog;
use App\Models\RepairStatusLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

/**
 * Records an activity-log entry for every business record a staff member
 * creates, changes or deletes, including the ones written through Filament.
 *
 * Customer/session activity and bookkeeping tables are not audited here.
 */
class AuditServiceProvider extends ServiceProvider
{
    /** @var list<class-string<Model>> */
    protected array $except = [
        Activity::class,
        NotificationLog::class,
        RepairStatusLog::class,
        InventoryStageLog::class,
    ];

    /** @var list<string> */
    protected array $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
        'created_at', 'updated_at', 'deleted_at',
    ];

    public function boot(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event): void {
                $model = $payload[0] ?? null;

                if (! $model instanceof Model || in_array($model::class, $this->except, true)) {
                    return;
                }

                $user = Auth::user();

                if (! $user || ! method_exists($user, 'isStaff') || ! $user->isStaff()) {
                    return;
                }

                $changes = $event === 'updated'
                    ? [
                        'before' => Arr::only($model->getOriginal(), array_keys($model->getChanges())),
                        'after' => $model->getChanges(),
                    ]
                    : $model->getAttributes();

                $changes = Arr::except($changes, $this->hidden);

                activity('admin')
                    ->performedOn($model)
                    ->withProperties(['changes' => $changes])
                    ->log(class_basename($model).' '.$event);
            });
        }
    }
}
