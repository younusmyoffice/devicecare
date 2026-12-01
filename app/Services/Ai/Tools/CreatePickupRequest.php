<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Services\ScrapService;
use App\Services\ServiceabilityService;

final class CreatePickupRequest extends CreateRequest
{
    public function name(): string
    {
        return 'create_pickup_request';
    }

    public function description(): string
    {
        return 'Request an unscheduled scrap pickup for a serviceable pincode.';
    }

    public function rules(): array
    {
        return ['pincode' => 'required|string|digits:6'];
    }

    protected function createRecord(AiConversation $conversation, array $input): string
    {
        $phone = $this->contactPhone($conversation);
        abort_unless(app(ServiceabilityService::class)->check($input['pincode'], 'scrap'), 422);

        return app(ScrapService::class)->createPickup($input + ['customer_phone' => $phone], [], auth()->user())->code;
    }
}
