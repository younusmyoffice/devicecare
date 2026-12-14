<?php

return [
    'chat_retention_days' => 180,
    'ticket_retention_days' => 365,
    'enabled' => env('AI_ENABLED', false),
    'driver' => env('AI_DRIVER', 'fake'),
    'api_key' => env('ANTHROPIC_API_KEY'),
    'model' => trim((string) env('AI_MODEL')) ?: 'claude-haiku-5-5',
    'effort' => env('AI_EFFORT', 'low'),
    'max_tokens' => 2000,
    'max_tool_rounds' => 6,
    'daily_budget_paise' => env('AI_DAILY_BUDGET_PAISE', 0),
    'per_conversation_message_limit' => 40,
    'input_paise_per_million' => env('AI_INPUT_PAISE_PER_MILLION', 0),
    'output_paise_per_million' => env('AI_OUTPUT_PAISE_PER_MILLION', 0),
    'cache_read_paise_per_million' => env('AI_CACHE_READ_PAISE_PER_MILLION', 0),
    'cache_write_paise_per_million' => env('AI_CACHE_WRITE_PAISE_PER_MILLION', 0),
    'fallbacks_enabled' => true,
];
