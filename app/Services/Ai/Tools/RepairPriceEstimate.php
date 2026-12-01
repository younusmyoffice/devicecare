<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\City;
use App\Models\DeviceModel;
use App\Models\Service;
use App\Services\Ai\AssistantTool;
use App\Services\PricingService;

final class RepairPriceEstimate implements AssistantTool
{
    public function name(): string
    {
        return 'repair_price_estimate';
    }

    public function description(): string
    {
        return 'Estimate a repair using the device model, service and city slugs.';
    }

    public function rules(): array
    {
        return ['model' => 'required|string|max:120', 'service' => 'required|string|max:120', 'city' => 'required|string|max:80'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $model = DeviceModel::active()->where('slug', $input['model'])->first();
        $city = City::where('is_active', true)->where('slug', $input['city'])->first();
        $service = Service::active()->where('slug', $input['service'])->first();
        if (! $model || ! $city || ! $service || $model->category_id !== $service->category_id) {
            return ['available' => false];
        }

        return ['range_paise' => app(PricingService::class)->priceFor($service, $model, $city->id)];
    }
}
