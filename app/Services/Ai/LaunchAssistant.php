<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Page;
use App\Models\Service;
use App\Services\PickupArea;
use App\Services\RepairService;
use App\Services\SupportPrivacy;
use App\Support\RepairWarranty;
use Illuminate\Support\Facades\DB;
use Throwable;

/** The provider can select a topic. Customer answers and URLs always come from local records. */
final class LaunchAssistant
{
    public function answer(AiClient $client, AiConversation $chat, string $text, array $options): AssistantReply
    {
        $chat->messages()->create(['role' => 'user', 'content' => $text]);
        $query = mb_strtolower(trim($text));
        if (preg_match('/payment|charged|cashfree|upi|refund|insur\w*|legal|complain|dispute|lawyer|card number|password|otp|bank|भुगतान|बीमा|शिकायत|कानूनी|रिफंड/iu', $query)) {
            return $this->staff($chat);
        }
        if (preg_match('/buyback|scrap|e-waste|amc\b|doorstep|refurbished|mobile|phone repair|tablet|smartphone|मोबाइल|टैबलेट/iu', $query)) {
            return $this->staff($chat);
        }
        $topics = [];
        if (preg_match('/open|clos|location|address|hours|timing|sunday|शनिवार|रविवार|समय|पता/u', $query)) {
            $topics['hours'] = shop_hours().' · '.brand('address');
        }
        if (preg_match('/warranty|guarantee|वारंटी/u', $query)) {
            $terms = Page::visible()->where('needs_legal_review', false)->whereIn('slug', ['warranty', 'warranty-policy'])->first();
            $topics['warranty'] = __('Repairs have a :days-day warranty from handover. Diagnosis, data backup and recovery have no warranty.', ['days' => RepairWarranty::DAYS]).($terms ? ' '.route('pages.show', $terms) : '');
        }
        if (preg_match('/diagnos|inspection|जाँच|जांच/u', $query) && RepairService::inspectionFee() === 0) {
            $topics['diagnosis'] = __('Diagnosis is free.');
        }
        if (preg_match('/pickup|pick up|drop|pincode|pin code|पिकअप|पिनकोड/u', $query)) {
            $area = app(PickupArea::class);
            $topics['pickup'] = preg_match('/\b\d{6}\b/', $query, $matches)
            ? ($area->covered($matches[0]) ? __('Pickup and drop is available for this pincode.').' '.money($area->charge()) : __('Pickup and drop is not available in this pincode. Please choose a shop visit.'))
            : __('Please share your six-digit pincode to check pickup and drop.');
        }
        if (preg_match('/polic|privacy|terms|नीति|गोपनीयता/u', $query)) {
            $links = Page::visible()->where('needs_legal_review', false)->whereIn('slug', ['privacy-policy', 'warranty', 'warranty-policy', 'terms', 'terms-of-service', 'service-delivery-policy', 'cancellation-policy'])->get()->map(fn ($page) => route('pages.show', $page));
            if ($links->isNotEmpty()) {
                $topics['policies'] = $links->join("\n");
            }
        }
        if (preg_match('/price|cost|rate|कीमत|खर्च|charges/u', $query)) {
            $services = Service::availableForRepair()->with('category')->get()->filter(function ($service) use ($query) {
                $name = mb_strtolower(trim($service->name));

                return $name !== '' && str_contains($query, $name) && ! preg_match('/mobile|phone|tablet|doorstep|insur\w*|refund|amc\b|scrap|buyback/i', $name);
            });
            $matching = $services->filter(fn ($service) => $service->category && str_contains($query, mb_strtolower($service->category->name)));
            if ($matching->isNotEmpty()) {
                $services = $matching;
            }
            if ($services->count() !== 1) {
                return $this->staff($chat);
            }
            $service = $services->first();
            $topics['price'] = $service->name.' · '.money($service->base_price).' '.__('We confirm the final quote after diagnosis.');
        }
        if (! $topics && preg_match('/^((hello|hi|help|namaste|नमस्ते)[!. ]*|what is available\??|what (do you repair|services do you offer)\??|do you repair (laptops?|macbooks?|desktops?)\??)$/iu', $query)) {
            $topics['repairs'] = __('We repair laptops, MacBooks and desktops. Choose a shop visit or check your pincode for pickup and drop.');
        }
        if (! $topics) {
            return $this->staff($chat);
        }
        if (count($topics) === 1) {
            return $this->store($chat, reset($topics), 'end_turn');
        }
        $prompt = 'Select one matching topic. Respond with just its exact key or STAFF. Allowed keys: '.implode(', ', array_keys($topics));
        $options['max_tokens'] = min(32, $options['max_tokens']);
        $options['fallbacks_enabled'] = false;
        $masked = SupportPrivacy::mask($text);
        $maxCost = (int) ceil(((strlen($masked) + strlen($prompt) + 500) * max($options['input_paise_per_million'], $options['cache_write_paise_per_million'], $options['cache_read_paise_per_million']) + $options['max_tokens'] * $options['output_paise_per_million']) / 1000000);
        if (AiMessage::where('created_at', '>=', today())->sum('cost_paise') + $maxCost > $options['daily_budget_paise']) {
            return $this->staff($chat);
        }
        try {
            $response = $client->complete([['role' => 'user', 'content' => $masked]], [['type' => 'text', 'text' => $prompt]], [], $options);
        } catch (Throwable) {
            return $this->store($chat, __('A staff member will reply. You can also reach us through /contact.'), 'provider_error');
        }
        $topic = trim((string) ($response['content'][0]['text'] ?? ''));
        $verified = ($response['stop_reason'] ?? null) === 'end_turn' && isset($topics[$topic]);
        $usage = $response['usage'] ?? [];
        $cost = 0;
        $tokens = 0;
        foreach (['input_tokens' => 'input', 'output_tokens' => 'output', 'cache_read_input_tokens' => 'cache_read', 'cache_creation_input_tokens' => 'cache_write'] as $key => $rate) {
            $count = max(0, (int) ($usage[$key] ?? 0));
            $tokens += $count;
            $cost += $count * $options[$rate.'_paise_per_million'];
        }

        return $this->store($chat, $verified ? $topics[$topic] : __('A staff member will reply.'), $verified ? 'end_turn' : 'unverified', (int) ceil($cost / 1000000), $tokens, $options['model']);
    }

    private function staff(AiConversation $chat): AssistantReply
    {
        return $this->store($chat, __('A staff member will reply.'), 'unverified');
    }

    private function store(AiConversation $chat, string $text, string $reason, int $cost = 0, int $tokens = 0, ?string $model = null): AssistantReply
    {
        DB::transaction(function () use ($chat, $text, $reason, $cost, $tokens, $model) {
            $chat->messages()->create(['role' => 'assistant', 'content' => $text, 'stop_reason' => $reason, 'model' => $model, 'cost_paise' => $cost, 'input_tokens' => $tokens]);
            $chat->increment('total_tokens', $tokens);
            $chat->increment('total_cost_paise', $cost);
            if ($reason !== 'end_turn') {
                $chat->forceFill(['staff_chat' => true, 'waiting_at' => now()])->save();
            }
        });

        return new AssistantReply($text, $reason);
    }
}
