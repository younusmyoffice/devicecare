<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountTicketController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.account.tickets', ['tickets' => Ticket::where('user_id', $request->user()->id)->latest('id')->paginate(20)]);
    }

    private function owned(Request $request, string $code): Ticket
    {
        return Ticket::where('user_id', $request->user()->id)->where('code', $code)->firstOrFail();
    }

    public function show(Request $request, string $code): View
    {
        $ticket = $this->owned($request, $code);

        return view('pages.account.ticket', ['ticket' => $ticket, 'messages' => $ticket->messages()->where('is_internal', false)->orderBy('id')->get()]);
    }

    public function reply(Request $request, string $code, TicketService $service): RedirectResponse
    {
        $ticket = $this->owned($request, $code);
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $service->reply($ticket, $request->user(), $data['body']);

        return back();
    }

    public function close(Request $request, string $code, TicketService $service): RedirectResponse
    {
        $service->transition($this->owned($request, $code), TicketStatus::Closed);

        return back();
    }

    public function rate(Request $request, string $code): RedirectResponse
    {
        $ticket = $this->owned($request, $code);
        abort_unless($ticket->resolved_at && in_array($ticket->status, ['resolved', 'closed'], true), 409);
        $ticket->update($request->validate(['csat' => 'required|integer|between:1,5']));

        return back();
    }
}
