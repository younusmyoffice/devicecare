<?php

namespace App\Services\Ai\Tools;

use App\Enums\OtpPurpose;
use App\Models\AiConversation;
use App\Services\Ai\AssistantTool;
use App\Services\Ai\ConversationAccess;
use App\Services\OtpService;
use Illuminate\Support\Facades\Cache;

final class VerifyCustomer implements AssistantTool
{
    public function name(): string
    {
        return 'verify_customer';
    }

    public function description(): string
    {
        return 'Check verification status and direct guests to the secure verification form. Never collect codes in chat.';
    }

    public function rules(): array
    {
        return [];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $verified = ConversationAccess::owns($conversation)
            && (auth()->check() || ($conversation->verified_phone_hash && $conversation->verified_until?->isFuture()));

        return ['verified' => $verified, 'next_step' => $verified ? 'Continue tracking.' : 'Open the secure phone verification form.'];
    }

    public function send(AiConversation $conversation, string $phone): void
    {
        abort_unless(ConversationAccess::owns($conversation), 403);
        $otp = app(OtpService::class);
        $phone = $otp->normalise($phone);
        validator(['phone' => $phone], ['phone' => ['required', 'regex:/^[6-9][0-9]{9}$/']])->validate();
        $otp->send($phone, OtpPurpose::Support);
        session()->put('support_challenge.'.$conversation->uuid, ConversationAccess::phoneHash($phone));
    }

    public function confirm(AiConversation $conversation, string $phone, string $code): bool
    {
        abort_unless(ConversationAccess::owns($conversation), 403);
        $key = 'support_challenge.'.$conversation->uuid;
        $hash = ConversationAccess::phoneHash($phone);
        if (! hash_equals((string) session($key), $hash)) {
            return false;
        }

        return Cache::lock('support-verify:'.$hash, 10)->block(3, function () use ($conversation, $phone, $code, $hash, $key) {
            if (! app(OtpService::class)->verify($phone, $code, OtpPurpose::Support)) {
                return false;
            }
            $conversation->forceFill(['verified_phone_hash' => $hash, 'verified_until' => now()->addMinutes(30)])->save();
            session()->put('support_contact.'.$conversation->uuid, app(OtpService::class)->normalise($phone));
            session()->forget($key);

            return true;
        });
    }
}
