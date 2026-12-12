<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Service;
use App\Services\Ai\AssistantTool;
use Illuminate\Support\Str;

final class SearchHelp implements AssistantTool
{
    public function name(): string
    {
        return 'search_help';
    }

    public function description(): string
    {
        return 'Search public FAQs, policies and repair services.';
    }

    public function rules(): array
    {
        return ['query' => 'required|string|min:2|max:100'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $term = '%'.$input['query'].'%';

        return [
            'faqs' => Faq::where('is_active', true)->where('question', 'like', $term)->orderBy('sort_order')->limit(4)->get()
                ->map(fn (Faq $faq) => ['question' => $faq->question, 'answer' => Str::limit(strip_tags($faq->answer), 450)])->all(),
            'pages' => Page::where('is_published', true)->where('title', 'like', $term)->limit(4)->get(['title', 'slug', 'excerpt'])->toArray(),
            'services' => feature_enabled('repairs')
                ? Service::active()->where('name', 'like', $term)->limit(4)->get(['name', 'slug'])->toArray()
                : [],
        ];
    }
}
