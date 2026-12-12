<?php

namespace App\Services;

use App\Enums\AmcStatus;
use App\Models\AmcContract;
use App\Models\AmcVisit;
use App\Models\User;
use App\Support\CodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AmcService
{
    /**
     * Create the visit calendar for a contract, spreading visits evenly across
     * the term and assigning them round-robin to active technicians.
     */
    public function scheduleVisits(AmcContract $contract): int
    {
        if ($contract->status !== AmcStatus::Active) {
            return 0;
        }

        $perYear = max(1, (int) ($contract->plan?->visits_per_year ?? 4));
        $months = max(1, (int) $contract->start_date->diffInMonths($contract->end_date));
        $count = max(1, (int) ceil($months / 12 * $perYear));
        $interval = max(1, (int) floor($months / $count));

        $technicians = User::role('technician')->where('is_active', true)->orderBy('id')->pluck('id');
        $created = 0;

        for ($i = 0; $i < $count; $i++) {
            $scheduled = $contract->start_date->copy()->addMonths($i * $interval)->setTime(10, 0);

            if ($scheduled->greaterThan($contract->end_date)) {
                break;
            }

            $exists = $contract->visits()->whereDate('scheduled_for', $scheduled->toDateString())->exists();

            if ($exists) {
                continue;
            }

            $contract->visits()->create([
                'scheduled_for' => $scheduled,
                'technician_id' => $technicians->isNotEmpty() ? $technicians[$i % $technicians->count()] : null,
                'status' => 'scheduled',
                'type' => 'scheduled',
                'checklist' => [
                    'Hardware inspection' => false,
                    'OS updates' => false,
                    'Virus scan' => false,
                    'Backup check' => false,
                    'Cleaning' => false,
                ],
            ]);

            $created++;
        }

        return $created;
    }

    public function scheduleAll(): int
    {
        $total = 0;

        AmcContract::where('status', AmcStatus::Active)
            ->with('plan')
            ->chunkById(100, function ($contracts) use (&$total) {
                foreach ($contracts as $contract) {
                    $total += $this->scheduleVisits($contract);
                }
            });

        return $total;
    }

    public function checkIn(AmcVisit $visit, User $technician): AmcVisit
    {
        if ($visit->technician_id && $visit->technician_id !== $technician->id) {
            throw ValidationException::withMessages(['visit' => 'This visit is assigned to another technician.']);
        }

        if ($visit->check_in_at) {
            return $visit;
        }

        $otp = (string) random_int(1000, 9999);

        $visit->update([
            'technician_id' => $technician->id,
            'status' => 'in_progress',
            'check_in_at' => now(),
            'customer_otp' => $otp,
        ]);

        $contract = $visit->contract;

        app(NotificationService::class)->send('amc_visit_otp', $contract?->user, [
            'name' => $contract?->company_name,
            'code' => $contract?->code,
            'otp' => $otp,
            'date' => $visit->scheduled_for->format('d M Y'),
        ], $contract?->user?->phone, $contract?->user?->email);

        return $visit->fresh();
    }

    /**
     * @param  array<string, bool>  $checklist
     */
    public function complete(AmcVisit $visit, User $technician, string $otp, array $checklist = [], ?string $notes = null, ?string $recommendations = null, ?string $signedBy = null): AmcVisit
    {
        if (! $visit->check_in_at) {
            throw ValidationException::withMessages(['visit' => 'Check in before completing the visit.']);
        }

        if ($visit->customer_otp && ! hash_equals((string) $visit->customer_otp, $otp)) {
            throw ValidationException::withMessages(['otp' => 'The customer sign-off code does not match.']);
        }

        return DB::transaction(function () use ($visit, $checklist, $notes, $recommendations, $signedBy) {
            $visit->update([
                'status' => 'completed',
                'check_out_at' => now(),
                'completed_at' => now(),
                'checklist' => $checklist ?: $visit->checklist,
                'notes' => $notes ?? $visit->notes,
                'recommendations' => $recommendations,
                'otp_verified_at' => now(),
                'signed_by' => $signedBy,
            ]);

            return $visit->fresh();
        });
    }

    public function report(AmcVisit $visit): string
    {
        return Pdf::loadView('pdf.amc-visit-report', [
            'visit' => $visit->load('contract.user', 'contract.plan', 'technician'),
            'brand' => [
                'name' => brand('name'), 'phone' => brand('phone'), 'email' => brand('email'),
                'address' => brand('address'), 'gstin' => gst_registered() ? brand('gstin') : null,
            ],
        ])->setPaper('a4')->output();
    }

    /**
     * Create a renewal contract from an expiring one, ready for payment.
     */
    public function renew(AmcContract $contract): AmcContract
    {
        if (! in_array($contract->status, [AmcStatus::Active, AmcStatus::Expired], true)) {
            throw ValidationException::withMessages(['contract' => 'Only active or expired contracts can be renewed.']);
        }

        if ($contract->renewal()->exists()) {
            return $contract->renewal()->first();
        }

        $start = $contract->end_date->copy()->addDay();
        $months = max(1, (int) $contract->start_date->diffInMonths($contract->end_date)) ?: 12;

        return AmcContract::create([
            'code' => CodeGenerator::next('AMC'),
            'user_id' => $contract->user_id,
            'amc_plan_id' => $contract->amc_plan_id,
            'company_name' => $contract->company_name,
            'gstin' => $contract->gstin,
            'devices_count' => $contract->devices_count,
            'start_date' => $start,
            'end_date' => $start->copy()->addMonths($months),
            'amount' => $contract->amount,
            'status' => AmcStatus::Draft,
            'notes' => 'Renewal of '.$contract->code,
            'renewal_of_id' => $contract->id,
        ]);
    }
}
