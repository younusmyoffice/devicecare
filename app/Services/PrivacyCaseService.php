<?php

namespace App\Services;

use App\Enums\UserType;
use App\Mail\OperationsAlert;
use App\Models\PrivacyRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * DPDP Act cases. Every request gets a tracked case, a 30-day due date, status
 * emails to the customer and an audit entry. Deletion anonymises the account
 * but keeps the financial, invoice and warranty records the law requires.
 */
class PrivacyCaseService
{
    public const DUE_DAYS = 30;

    /**
     * @param  array<string, mixed>  $data
     */
    public function open(array $data, ?User $user = null, ?string $ip = null, string $channel = 'account'): PrivacyRequest
    {
        $type = (string) ($data['type'] ?? '');
        if (! array_key_exists($type, PrivacyRequest::TYPES)) {
            throw ValidationException::withMessages(['type' => 'Choose a request type.']);
        }

        $name = trim((string) ($data['name'] ?? $user?->name ?? ''));
        $email = trim((string) ($data['email'] ?? $user?->email ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'Give your name.']);
        }

        if (! ($user && $user->phone && $email === '') && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'Give an email address so we can reply.']);
        }

        $payload = $this->validatePayload($type, $data);

        $request = PrivacyRequest::create([
            'reference' => 'PRV-'.Str::upper(Str::random(8)),
            'user_id' => $user?->id,
            'name' => $name,
            'email' => $email ?: null,
            'phone' => $data['phone'] ?? $user?->phone,
            'type' => $type,
            'payload' => $payload,
            'status' => 'received',
            'channel' => $channel,
            'ip' => $ip,
            'due_at' => now()->addDays(self::DUE_DAYS),
        ]);

        activity()->causedBy($user)->withProperties(['type' => $type, 'reference' => $request->reference])->log('Privacy request received');

        $this->email($request->email, __('We received your request').' — '.$request->reference, $request->reference."\n\n".__('We received your :type request. We will reply within 30 days. We may contact you to confirm your identity. Grievance officer — :contact', ['type' => __($request->typeLabel()), 'contact' => brand('email')]));

        $this->alertStaff('New privacy request: '.$request->typeLabel(), $request);

        return $request;
    }

    public function start(PrivacyRequest $request, User $actor): PrivacyRequest
    {
        $this->checkOpen($request, $actor);
        $request->update(['status' => 'in_progress', 'handled_by' => $actor->id]);
        activity()->causedBy($actor)->performedOn($request)->log('Privacy request in progress');

        return $request->fresh();
    }

    public function complete(PrivacyRequest $request, User $actor): PrivacyRequest
    {
        $this->checkOpen($request, $actor, true);
        if ($request->type === 'consent_withdrawal' && ($request->payload['subject'] ?? null) === 'marketing' && $request->user) {
            app(ConsentService::class)->record($request->user, 'marketing', 'withdrawn');
        }
        if ($request->type === 'deletion') {
            return $this->completeDeletion($request, $actor);
        }

        $request->update([
            'status' => 'completed',
            'completed_at' => now(),
            'handled_by' => $actor->id,
            'outcome' => $request->type === 'export' ? 'Data export provided' : 'Request completed',
        ]);

        activity()->causedBy($actor)->performedOn($request)->log('Privacy request completed');
        $this->email($request->email, __('Your request is complete').' — '.$request->reference, $request->reference."\n\n".__('Your :type request is complete.', ['type' => __($request->typeLabel())]));

        return $request->fresh();
    }

    public function decline(PrivacyRequest $request, string $reason, User $actor): PrivacyRequest
    {
        $this->checkOpen($request, $actor);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['outcome' => 'Give the reason for declining.']);
        }

        $request->update([
            'status' => 'declined',
            'completed_at' => now(),
            'handled_by' => $actor->id,
            'outcome' => trim($reason),
        ]);

        activity()->causedBy($actor)->performedOn($request)->withProperties(['reason' => trim($reason)])->log('Privacy request declined');
        $this->email($request->email, __('About your request').' — '.$request->reference, $request->reference."\n\n".__('We could not complete your :type request. Reason — :reason. For review, contact our grievance officer at :contact.', ['type' => __($request->typeLabel()), 'contact' => brand('email'), 'reason' => $reason]));

        return $request->fresh();
    }

    /** Keep financial, invoice, repair and warranty records; remove the personal account fields. */
    public function completeDeletion(PrivacyRequest $request, User $actor): PrivacyRequest
    {
        return DB::transaction(function () use ($request, $actor) {
            $request = PrivacyRequest::lockForUpdate()->findOrFail($request->id);
            $this->checkOpen($request, $actor);
            if ($request->type !== 'deletion') {
                throw ValidationException::withMessages(['type' => 'Only a deletion request can delete an account.']);
            }

            $user = $request->user;

            if ($user) {
                abort_if($user->type === UserType::Staff || $user->roles()->whereNotIn('name', ['customer', 'business_customer'])->exists(), 403);
                $user->tokens()->delete();
                $user->addresses()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                app(SupportPrivacy::class)->anonymise($user);
                $user->forceFill([
                    'is_active' => false, 'email_verified_at' => null, 'phone_verified_at' => null,
                    'remember_token' => null, 'password' => Str::random(64), 'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
                    'marketing_opt_in_at' => null, 'marketing_opt_out_at' => now(), 'cart_followup_consent_at' => null,
                    'deletion_reason' => null, 'avatar_path' => null,
                    'name' => 'Deleted customer',
                    'email' => null,
                    'phone' => 'deleted-'.$user->id,
                    'company_name' => null,
                    'gstin' => null,
                    'deletion_requested_at' => $user->deletion_requested_at ?? now(),
                ])->save();
            }

            $request->update([
                'status' => 'completed',
                'completed_at' => now(),
                'handled_by' => $actor->id,
                'outcome' => 'Account anonymised; financial and warranty records kept for 10 years by law',
            ]);

            activity()->causedBy($actor)->performedOn($request)->log('Privacy deletion completed');
            $this->email($request->email, __('Your account deletion is complete').' — '.$request->reference, $request->reference."\n\n".__('Your account was anonymised. We retain repair, warranty and financial records for 10 years from the end of the financial year.', []));

            return $request->fresh();
        });
    }

    private function checkOpen(PrivacyRequest $request, User $actor, bool $export = false): void
    {
        abort_unless($actor->is_active && ($actor->can('users.manage') || ($export && $request->type === 'export' && $request->user_id === $actor->id)), 403);
        if ($request->fresh()->completed_at) {
            throw ValidationException::withMessages(['status' => 'This request is already closed.']);
        }
    }

    /** @param array<string, mixed> $data */
    protected function validatePayload(string $type, array $data): array
    {
        $payload = [
            'details' => trim((string) ($data['details'] ?? '')),
        ];

        $errors = [];
        if ($type === 'correction' && ($payload['details'] === '' || empty($data['field']))) {
            $errors['details'] = __('Tell us which detail is wrong and what it should be.');
        }
        if ($type === 'consent_withdrawal' && empty($data['subject'])) {
            $errors['subject'] = __('Choose which consent you withdraw.');
        }
        if ($type === 'nomination' && (empty($data['nominee_name']) || empty($data['nominee_phone']))) {
            $errors['nominee_name'] = __('Give the nominee name and phone number.');
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $payload + array_filter([
            'field' => $data['field'] ?? null,
            'value' => $data['value'] ?? null,
            'subject' => $data['subject'] ?? null,
            'nominee_name' => $data['nominee_name'] ?? null,
            'nominee_phone' => $data['nominee_phone'] ?? null,
            'nominee_relationship' => $data['nominee_relationship'] ?? null,
        ]);
    }

    protected function alertStaff(string $subject, PrivacyRequest $request): void
    {
        $to = brand('email');
        if (! $to) {
            return;
        }

        Mail::to($to)->send(new OperationsAlert($subject, implode("\n", [
            'Reference: '.$request->reference,
            'Type: '.$request->typeLabel(),
            'Name: '.$request->name,
            'Email: '.$request->email,
            'Phone: '.($request->phone ?: '-'),
            'Due: '.$request->due_at->format('d M Y'),
        ])));
    }

    protected function email(?string $to, string $subject, string $body): void
    {
        if ($to) {
            Mail::to($to)->send(new OperationsAlert($subject, $body));
        }
    }
}
