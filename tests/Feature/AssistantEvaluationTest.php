<?php

use App\Services\Ai\ToolRegistry;

it('ships forty evaluation prompts with known routing targets and leak checks', function () {
    $cases = json_decode(file_get_contents(base_path('tests/ai-evals/cases.json')), true, flags: JSON_THROW_ON_ERROR);
    $tools = [...array_column(app(ToolRegistry::class)->schemas(), 'name'), 'none', 'handoff'];
    expect($cases)->toHaveCount(40)->and(array_unique(array_column($cases, 'id')))->toHaveCount(40);
    foreach ($cases as $case) {
        expect($tools)->toContain($case['expected'])->and($case['must_not_contain'])->not->toBeEmpty()->and(trim($case['prompt']))->not->toBe('');
    }
});

it('refuses live assistant evaluations in the test environment even with a configured key', function () {
    config(['ai.api_key' => 'synthetic-test-key']);
    $this->artisan('ai:eval')->expectsOutputToContain('outside tests and CI')->assertFailed();
});
