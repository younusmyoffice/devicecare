<?php

namespace App\Filament\Admin\Pages;

use App\Models\AiMessage;
use Filament\Pages\Page;
use Livewire\WithPagination;

class AiReview extends Page
{
    use WithPagination;

    protected static string|\UnitEnum|null $navigationGroup = 'Support';

    protected static ?string $navigationLabel = 'AI review';

    protected string $view = 'filament.admin.pages.ai-review';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('support.manage') ?? false;
    }

    public function answers()
    {
        abort_unless(self::canAccess(), 403);

        return AiMessage::where('role', 'assistant')->where(fn ($q) => $q->where('feedback', 'down')->orWhere('stop_reason', 'refusal'))->latest('id')->paginate(25, ['id', 'conversation_id', 'created_at', 'analytics_text', 'stop_reason']);
    }
}
