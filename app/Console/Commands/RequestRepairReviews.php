<?php

namespace App\Console\Commands;

use App\Mail\OperationsAlert;
use App\Models\RepairJob;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RequestRepairReviews extends Command
{
    protected $signature = 'repairs:request-reviews';

    protected $description = 'Ask for a rating three days after handover when a review link is configured';

    public const URL_RULE = 'regex:~^https://(?:g\.page|(?:www\.|maps\.|search\.)?google\.com|maps\.app\.goo\.gl)/[^\s]+$~i';

    public function handle(): void
    {
        $url = (string) Setting::get('repairs.google_review_url', '');
        if (! $url || validator(['link' => $url], ['link' => ['url:https', self::URL_RULE]])->fails()) {
            return;
        }
        $eligible = fn () => RepairJob::whereIn('status', ['delivered', 'completed'])->whereNull('review_requested_at')->whereNull('rejected_at')->where('completed_at', '<=', now()->subDays(3));
        $eligible()->select('id')->chunkById(100, function ($jobs) use ($eligible, $url) {
            foreach ($jobs as $row) {
                DB::transaction(function () use ($row, $eligible, $url) {
                    $job = $eligible()->with('user')->lockForUpdate()->find($row->id);
                    if (! $job || ! $job->user?->email || ! $job->user->is_active) {
                        return;
                    }
                    $job->forceFill(['review_requested_at' => now()])->save();
                    Mail::to($job->user->email)->queue((new OperationsAlert(__('Rate your repair').' — '.$job->code, __('How was your repair? Please leave a rating on Google.')."\n".$url))->afterCommit());
                });
            }
        });
    }
}
