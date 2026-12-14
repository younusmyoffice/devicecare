<?php

namespace App\Services;

use App\Mail\OperationsAlert;
use App\Models\Grievance;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Grievance cases. We acknowledge within two working days (Monday to Saturday)
 * and resolve within 30 days. The customer sees the status in the account.
 */
class GrievanceService
{
    public const ACK_WORKING_DAYS = 2;

    public const RESOLVE_DAYS = 30;

    /** @param array<string, mixed> $data */
    public function open(array $data, ?User $user = null, ?string $ip = null): Grievance
    {
        $customer = [];
        $errors = [];
        foreach (['name' => 'name', 'email' => 'email', 'subject' => 'subject', 'message' => 'message'] as $field => $label) {
            $customer[$field] = trim((string) ($data[$field] ?? ''));
            if ($customer[$field] === '') {
                $errors[$field] = "Give the {$label}.";
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        if (! filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'Give a valid email address.']);
        }

        $grievance = Grievance::create([
            'reference' => 'GRV-'.Str::upper(Str::random(8)),
            'user_id' => $user?->id,
            'name' => $customer['name'],
            'email' => $customer['email'],
            'phone' => $data['phone'] ?? $user?->phone,
            'subject' => $customer['subject'],
            'message' => $customer['message'],
            'related_code' => $data['related_code'] ?? null,
            'status' => 'received',
            'due_acknowledge_at' => $this->addWorkingDays(now(), self::ACK_WORKING_DAYS),
            'due_resolve_at' => now()->addDays(self::RESOLVE_DAYS),
            'ip' => $ip,
        ]);

        activity()->causedBy($user)->withProperties(['reference' => $grievance->reference])->log('Grievance received');

        $this->email($grievance->email, __('We received your grievance').' — '.$grievance->reference, $grievance->reference."\n\n".__('We acknowledge grievances within two working days and resolve them within 30 days.', []));

        $this->alertStaff($grievance);

        return $grievance;
    }

    public function acknowledge(Grievance $grievance, User $actor): Grievance
    {
        $this->checkAccess($grievance, $actor);
        if ($grievance->acknowledged_at === null) {
            $grievance->update(['acknowledged_at' => now(), 'status' => 'acknowledged', 'handled_by' => $actor->id]);
            activity()->causedBy($actor)->performedOn($grievance)->log('Grievance acknowledged');
            $this->email($grievance->email, __('Your grievance is acknowledged').' — '.$grievance->reference, $grievance->reference."\n\n".__('We reviewed your grievance and will resolve it by :date.', ['date' => $grievance->due_resolve_at->format('d M Y')]));
        }

        return $grievance->fresh();
    }

    public function resolve(Grievance $grievance, string $resolution, User $actor): Grievance
    {
        $this->checkAccess($grievance, $actor);
        if (trim($resolution) === '') {
            throw ValidationException::withMessages(['resolution' => 'Record how the grievance was resolved.']);
        }

        $grievance->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'acknowledged_at' => $grievance->acknowledged_at ?? now(),
            'resolution' => trim($resolution),
            'handled_by' => $actor->id,
        ]);

        activity()->causedBy($actor)->performedOn($grievance)->withProperties(['resolution' => trim($resolution)])->log('Grievance resolved');
        $this->email($grievance->email, __('Your grievance is resolved').' — '.$grievance->reference, $grievance->reference."\n\n".__('We resolved your grievance. :resolution', ['resolution' => $resolution]));

        return $grievance->fresh();
    }

    private function checkAccess(Grievance $grievance, User $actor): void
    {
        abort_unless($actor->is_active && ($actor->can('support.manage') || $actor->hasRole('store_manager')), 403);
        if ($grievance->refresh()->resolved_at) {
            throw ValidationException::withMessages(['status' => 'Already resolved.']);
        }
    }

    public function addWorkingDays(Carbon $from, int $days): Carbon
    {
        $date = $from->copy();
        $added = 0;
        while ($added < $days) {
            $date->addDay();
            if (! $date->isSunday()) {
                $added++;
            }
        }

        return $date;
    }

    protected function alertStaff(Grievance $grievance): void
    {
        if (! ($to = brand('email'))) {
            return;
        }

        Mail::to($to)->send(new OperationsAlert('New grievance: '.$grievance->subject, implode("\n", [
            'Reference: '.$grievance->reference,
            'Name: '.$grievance->name,
            'Email: '.$grievance->email,
            'Phone: '.($grievance->phone ?: '-'),
            'Acknowledge by: '.$grievance->due_acknowledge_at->format('d M Y'),
            'Resolve by: '.$grievance->due_resolve_at->format('d M Y'),
            '',
            Str::limit($grievance->message, 800),
        ])));
    }

    protected function email(string $to, string $subject, string $body): void
    {
        Mail::to($to)->send(new OperationsAlert($subject, $body));
    }
}
