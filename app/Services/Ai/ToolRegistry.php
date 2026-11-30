<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class ToolRegistry
{
    /** @var array<string, AssistantTool> */
    private array $tools = [];

    public function __construct(iterable $tools = [])
    {
        foreach ($tools as $tool) {
            $this->tools[$tool->name()] = $tool;
        }
        ksort($this->tools);
    }

    public function schemas(): array
    {
        $schemas = [];
        foreach ($this->tools as $name => $tool) {
            $properties = [];
            foreach ($tool->rules() as $field => $rules) {
                $properties[$field] = ['type' => in_array('integer', explode('|', $rules), true) ? 'integer' : 'string'];
            }
            $schemas[] = ['name' => $name, 'description' => $tool->description(), 'strict' => true,
                'inputSchema' => ['type' => 'object', 'properties' => (object) $properties, 'required' => array_keys($properties), 'additionalProperties' => false]];
        }

        return $schemas;
    }

    public function execute(AiConversation $conversation, string $name, mixed $input): array
    {
        $tool = $this->tools[$name] ?? throw new InvalidArgumentException;
        if (is_string($input)) {
            $input = json_decode($input, true, flags: JSON_THROW_ON_ERROR);
        }
        if (! is_array($input) || array_diff_key($input, $tool->rules()) || array_diff_key($tool->rules(), $input)) {
            throw new InvalidArgumentException;
        }

        return $tool->execute($conversation, Validator::make($input, $tool->rules())->validate());
    }
}
