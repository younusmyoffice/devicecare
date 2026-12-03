<?php

namespace App\Console\Commands;

use App\Services\Crm\CustomerTimeline;
use App\Services\Crm\LeadCapture;
use Illuminate\Console\Command;

class BackfillCustomerActivities extends Command
{
    protected $signature = 'crm:backfill-activities';

    protected $description = 'Index existing customer records and capture form leads without duplicating previous imports';

    public function handle(CustomerTimeline $timeline, LeadCapture $leads): void
    {
        foreach (array_keys(CustomerTimeline::SOURCES) as $class) {
            $class::query()->eachById(fn ($record) => $timeline->created($record));
        }
        foreach (LeadCapture::FORMS as $class) {
            $class::query()->eachById(fn ($record) => $leads->captureForm($record));
        }
        $leads->scan();
    }
}
