<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\Enquiry;
use App\Support\CodeGenerator;

final class RequestCallback extends CreateRequest
{
    public function name(): string
    {
        return 'request_callback';
    }

    public function description(): string
    {
        return 'Request a callback for the signed-in or verified customer.';
    }

    public function rules(): array
    {
        return ['subject' => 'required|string|max:160'];
    }

    protected function createRecord(AiConversation $conversation, array $input): string
    {
        $phone = $this->contactPhone($conversation);
        $code = CodeGenerator::next('CB');
        Enquiry::create(['type' => 'callback', 'name' => auth()->user()?->name ?? 'Guest', 'phone' => $phone,
            'message' => $input['subject'], 'meta' => ['code' => $code]]);

        return $code;
    }
}
