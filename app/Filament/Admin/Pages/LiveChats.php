<?php

namespace App\Filament\Admin\Pages;

use App\Models\AiConversation;
use App\Models\CannedReply;
use App\Services\StaffChat;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use UnitEnum;

class LiveChats extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Support';

    protected string $view = 'filament.admin.pages.live-chats';

    #[Locked]
    public ?int $selected = null;

    public string $reply = '';

    public string $ticket = '';

    public static function canAccess(): bool
    {
        return (bool) (auth()->user()?->is_active && auth()->user()->can('support.manage'));
    }

    private static function inbox()
    {
        abort_unless(self::canAccess(), 403);

        return AiConversation::where('staff_chat', true)->where('status', 'active');
    }

    public static function getNavigationBadge(): ?string
    {
        return self::canAccess() ? (string) self::inbox()->whereNotNull('waiting_at')->count() : null;
    }

    public function choose(int $id): void
    {
        $this->selected = self::inbox()->findOrFail($id)->id;
        $this->reply = $this->ticket = '';
    }

    public function greeting(): void
    {
        abort_unless(self::canAccess(), 403);
        $this->reply = __('Thanks for getting in touch. Which device needs repair?');
    }

    public function canned(int $id): void
    {
        abort_unless(self::canAccess(), 403);
        $this->reply = CannedReply::findOrFail($id)->body;
    }

    public function send(): void
    {
        $this->validate(['reply' => 'required|string|max:4000']);
        app(StaffChat::class)->respond((int) $this->selected, auth()->user(), $this->reply);
        $this->reply = '';
    }

    public function handoff(): void
    {
        $this->ticket = app(StaffChat::class)->handoff((int) $this->selected, auth()->user());
        $this->selected = null;
    }

    protected function getViewData(): array
    {
        $chats = self::inbox()->orderByDesc('waiting_at')->latest('updated_at')->limit(100)->get();
        $current = $this->selected ? self::inbox()->find($this->selected) : null;

        return ['chats' => $chats, 'entries' => $current?->messages()->where(fn ($q) => $q->whereNull('stop_reason')->orWhere('stop_reason', '!=', 'tool_use'))->orderBy('id')->get(), 'snippets' => CannedReply::orderBy('title')->get()];
    }
}
