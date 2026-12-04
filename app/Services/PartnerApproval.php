<?php

namespace App\Services;

use App\Enums\PartnerType;
use App\Enums\UserType;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class PartnerApproval
{
    public function approve(PartnerApplication $application): void
    {
        Gate::authorize('users.manage');
        DB::transaction(function () use ($application) {
            $record = PartnerApplication::lockForUpdate()->findOrFail($application->id);
            if ($record->status === 'invited' || $record->status === 'approved') {
                return;
            }
            if ($record->status !== 'pending') {
                throw ValidationException::withMessages(['application' => 'This application is closed.']);
            }
            $user = User::withTrashed()->where('phone', $record->phone)->lockForUpdate()->first();
            if ($user && ($user->trashed() || ! $user->is_active || ($record->email && $user->email && strcasecmp($record->email, $user->email) !== 0))) {
                throw ValidationException::withMessages(['application' => 'Account details require staff review.']);
            }
            if (! $user && $record->email && User::withTrashed()->where('email', $record->email)->exists()) {
                throw ValidationException::withMessages(['application' => 'Email belongs to another account. Verify the applicant’s contact details.']);
            }
            $user ??= User::create(['name' => $record->name, 'phone' => $record->phone, 'email' => $record->email, 'type' => UserType::Customer, 'is_active' => true]);
            if (PartnerApplication::where('user_id', $user->id)->where('id', '!=', $record->id)->where('type', $record->type)->whereIn('status', ['invited', 'approved'])->exists()) {
                throw ValidationException::withMessages(['application' => 'This partner already has an invitation or approval for this role.']);
            }
            $record->update(['user_id' => $user->id, 'status' => 'invited']);
            $link = URL::temporarySignedRoute('partner.invite.accept', now()->addDays(2), ['application' => $record->id]);
            app(NotificationService::class)->send('partner_invited', null, ['url' => $link], phone: $record->phone);
        }, 3);
    }

    public function reject(PartnerApplication $application): void
    {
        Gate::authorize('users.manage');
        DB::transaction(function () use ($application) {
            $record = PartnerApplication::lockForUpdate()->findOrFail($application->id);
            if ($record->status === 'rejected') {
                return;
            }
            if (! in_array($record->status, ['pending', 'invited'], true)) {
                throw ValidationException::withMessages(['application' => 'This application is closed.']);
            }
            $record->update(['status' => 'rejected', 'submission_key' => null]);
            app(NotificationService::class)->send('partner_rejected', null, [], phone: $record->phone);
        });
    }

    public function accept(PartnerApplication $application, User $recipient, ?string $password): void
    {
        DB::transaction(function () use ($application, $recipient, $password) {
            $record = PartnerApplication::lockForUpdate()->findOrFail($application->id);
            abort_unless($recipient->is_active && $record->user_id === $recipient->id && $recipient->phone === $record->phone, 403);
            abort_unless($record->status === 'invited', 410);
            if (! $recipient->password) {
                validator(['password' => $password], ['password' => 'required|string|min:12|max:72'])->validate();
                $recipient->password = $password;
            }
            $recipient->type = UserType::Staff;
            $recipient->save();
            $recipient->assignRole(PartnerType::from($record->type)->role());
            $record->update(['status' => 'approved']);
        });
    }
}
