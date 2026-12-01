<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\DeviceModel;
use App\Services\Ai\AssistantTool;
use App\Services\BuybackPricingService;
use Illuminate\Validation\ValidationException;

final class BuybackEstimate implements AssistantTool
{
    public function name(): string
    {
        return 'buyback_estimate';
    }

    public function description(): string
    {
        return 'Estimate a buyback for a model slug and JSON object of condition question keys and option IDs.';
    }

    public function rules(): array
    {
        return ['model' => 'required|string|max:120', 'answers' => 'required|string|json|max:2000'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $answers = json_decode($input['answers'], true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($answers) || ! str_starts_with(ltrim($input['answers']), '{')) {
            throw ValidationException::withMessages(['answers' => 'Expected condition answers.']);
        }
        foreach ($answers as $key => $value) {
            if (! is_string($key) || ($key === 'variant' ? ! is_string($value) : ! is_int($value))) {
                throw ValidationException::withMessages(['answers' => 'Invalid condition answer.']);
            }
        }
        $model = DeviceModel::active()->where('slug', $input['model'])->first();
        $pricing = app(BuybackPricingService::class);
        if (! $model || ! $pricing->basePriceFor($model, $answers['variant'] ?? 'default')) {
            return ['available' => false];
        }
        $result = $pricing->estimate($model, $answers);
        if (count($result['deductions']) !== count($answers) - (int) isset($answers['variant'])) {
            throw ValidationException::withMessages(['answers' => 'Unknown condition answer.']);
        }

        return ['estimate_paise' => $result['estimate']];
    }
}
