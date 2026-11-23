<?php

namespace App\Services;

use App\Models\BuybackBasePrice;
use App\Models\BuybackQuestion;
use App\Models\BuybackQuestionOption;
use App\Models\DeviceModel;

class BuybackPricingService
{
    public function basePriceFor(DeviceModel $model, string $variant = 'default'): ?BuybackBasePrice
    {
        return BuybackBasePrice::where('device_model_id', $model->id)
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN variant = ? THEN 0 ELSE 1 END', [$variant])
            ->first();
    }

    /**
     * Apply the condition questionnaire to the base price.
     *
     * @param  array<string, int|string>  $answers  question key => option id
     * @return array{base: int, deductions: array<int, array<string, mixed>>, floor: int, estimate: int}
     */
    public function estimate(DeviceModel $model, array $answers): array
    {
        $variant = (string) ($answers['variant'] ?? 'default');
        $basePrice = $this->basePriceFor($model, $variant);

        if (! $basePrice) {
            return ['base' => 0, 'deductions' => [], 'floor' => 0, 'estimate' => 0];
        }

        $base = $basePrice->base_price;
        $deductions = [];
        $totalDeduction = 0;

        $questionKeys = array_diff(array_keys($answers), ['variant']);
        $questions = BuybackQuestion::whereIn('key', $questionKeys)->get()->keyBy('key');

        foreach ($answers as $key => $optionId) {
            if ($key === 'variant' || ! $questions->has($key)) {
                continue;
            }

            $option = BuybackQuestionOption::find($optionId);

            if (! $option || $option->buyback_question_id !== $questions[$key]->id) {
                continue;
            }

            $amount = $option->deduction_type === 'percent'
                ? (int) round($base * $option->deduction_value / 100)
                : $option->deduction_value;

            $totalDeduction += $amount;
            $deductions[] = [
                'question' => $questions[$key]->question,
                'answer' => $option->label,
                'amount' => $amount,
            ];
        }

        $estimate = max($basePrice->floor_price, $base - $totalDeduction);

        return [
            'base' => $base,
            'deductions' => $deductions,
            'floor' => $basePrice->floor_price,
            'estimate' => $estimate,
        ];
    }
}
