<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Services\Ai\AssistantTool;
use App\Services\ServiceabilityService;

final class CheckPincode implements AssistantTool
{
    public function name(): string
    {
        return 'check_pincode';
    }

    public function description(): string
    {
        return 'Check supported services and delivery estimate for an Indian pincode.';
    }

    public function rules(): array
    {
        return ['pincode' => 'required|string|digits:6'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $service = app(ServiceabilityService::class);

        return [
            'services' => $service->availableServices($input['pincode']),
            ...(feature_enabled('shop') ? ['delivery_estimate' => $service->deliveryEstimate($input['pincode'])] : []),
        ];
    }
}
