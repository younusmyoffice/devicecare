<?php

namespace App\Services;

use App\Models\RepairJob;
use Barryvdh\DomPDF\Facade\Pdf;

class RepairDocumentService
{
    /** One source for the job card PDF: the download route and the intake email. */
    public function jobCard(RepairJob $job): \Barryvdh\DomPDF\PDF
    {
        $job->loadMissing('services', 'parts', 'technician', 'user', 'brand', 'deviceModel');
        $job->loadMissing(['intakes' => fn ($query) => $query->with('recordedBy')->orderBy('recorded_at')]);

        return Pdf::loadView('pages.pdf.jobcard', ['job' => $job])->setPaper('a4');
    }
}
