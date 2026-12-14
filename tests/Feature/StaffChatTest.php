<?php

use App\Filament\Admin\Pages\LiveChats;
use App\Jobs\NotifyAwayChat;
use App\Livewire\Chat\Widget;
use App\Mail\OperationsAlert;
use App\Models\AiConversation;
use App\Models\CannedReply;
use App\Models\User;
use App\Services\StaffChat;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->seed();
    config(['ai.enabled' => false, 'features.shop' => false, 'features.buyback' => false, 'features.scrap' => false, 'features.amc' => false, 'features.doorstep_repair' => false, 'features.mobile_repair' => false]);
    Queue::fake();
    Mail::fake();
});
it('supports both sides with AI off, restricts inbox access and hands a transcript to a ticket', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer);
    $this->travelTo(now()->next('Sunday')->setTime(10, 0));
    $widget = Livewire::test(Widget::class)->assertSee('We are closed now')->set('message', 'Need help with screen')->call('send')->assertSee('A staff member will reply.');
    $id = $widget->get('conversationId');
    expect(LiveChats::canAccess())->toBeFalse();
    $chat = AiConversation::findOrFail($id);
    expect($chat->messages()->count())->toBe(1);
    $staff = User::role('super_admin')->firstOrFail();
    $this->actingAs($staff);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $snippet = CannedReply::create(['title' => 'Screen', 'body' => 'Please describe the display.']);
    expect(LiveChats::getNavigationBadge())->toBe('1');
    $staffChat = Livewire::test(LiveChats::class)->call('choose', $id)->assertSee('Need help with screen')->call('canned', $snippet->id)->assertSet('reply', $snippet->body)->call('send')->assertSee($snippet->body);
    expect(LiveChats::getNavigationBadge())->toBe('0');
    Queue::assertPushed(NotifyAwayChat::class);
    $reply = $chat->messages()->latest('id')->firstOrFail();
    $away = new NotifyAwayChat($id, $reply->id);
    $away->handle();
    Mail::assertSent(OperationsAlert::class, fn ($mail) => $mail->hasTo($customer->email) && ! str_contains($mail->bodyText, $snippet->body));
    Mail::fake();
    $this->actingAs($customer);
    Livewire::test(Widget::class)->assertSee($snippet->body);
    $away->handle();
    Mail::assertNothingSent();
    $this->actingAs($staff);
    $staffChat->call('handoff')->assertSee('Support ticket TKT-');
    expect($chat->refresh()->status)->toBe('handed_off');
    $this->actingAs($customer);
    Livewire::test(Widget::class)->assertSee('Support ticket');
});
it('keeps guest email encrypted and denies staff actions by a customer', function () {
    request()->setLaravelSession(session()->driver());
    $guest = AiConversation::create(['session_id' => session()->getId()]);
    app(StaffChat::class)->receive($guest, 'Screen repair', 'visitor@example.test');
    $id = $guest->id;
    expect($guest->messages()->sole()->content)->toBe('Screen repair');
    $chat = AiConversation::findOrFail($id);
    expect($chat->reply_email)->toBe('visitor@example.test')->and($chat->getRawOriginal('reply_email'))->not->toContain('visitor@');
    session()->regenerate();
    expect(fn () => app(StaffChat::class)->receive($chat, 'Cross-session'))->toThrow(HttpException::class);
    expect(fn () => app(StaffChat::class)->respond($id, User::factory()->create(), 'no'))->toThrow(HttpException::class);
});
