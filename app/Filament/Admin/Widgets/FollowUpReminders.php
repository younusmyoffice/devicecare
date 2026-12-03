<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Lead;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class FollowUpReminders extends Widget
{
    protected string $view = 'filament.admin.crm.reminders';

    public static function canView(): bool
    {
        return auth()->user()?->can('support.manage') ?? false;
    }

    public function complete(int $id): void
    {
        abort_unless(self::canView(), 403);
        DB::table('crm_follow_ups')->where('id', $id)->where('owner_id', auth()->id())->whereNull('completed_at')->update(['completed_at' => now()]);
    }

    protected function getViewData(): array
    {
        return ['tasks' => DB::table('crm_follow_ups')->where('owner_id', auth()->id())->whereNull('completed_at')->whereDate('due_on', '<=', today())->orderBy('due_on')->limit(25)->get(),
            'leads' => Lead::where('owner_id', auth()->id())->whereNotIn('stage', ['won', 'lost'])->whereDate('follow_up_on', '<=', today())->orderBy('follow_up_on')->limit(25)->get()];
    }
}
