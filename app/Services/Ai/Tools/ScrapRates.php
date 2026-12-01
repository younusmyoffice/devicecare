<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\City;
use App\Services\Ai\AssistantTool;
use App\Services\ScrapService;

final class ScrapRates implements AssistantTool
{
    public function name(): string
    {
        return 'scrap_rates';
    }

    public function description(): string
    {
        return 'Look up published scrap rates for a city slug and category.';
    }

    public function rules(): array
    {
        return ['city' => 'required|string|max:80', 'category' => 'required|string|max:80'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $city = City::where('is_active', true)->where('slug', $input['city'])->first();
        if (! $city) {
            return ['rates' => []];
        }

        return ['rates' => app(ScrapService::class)->rateCard($city->id)
            ->where('category', $input['category'])->where('rate', '>', 0)->take(12)->values()->all()];
    }
}
