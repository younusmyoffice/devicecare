<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Services\NotificationService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('pages.contact');
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'subject' => ['nullable', 'string', 'max:191'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($data, $request) {
            ContactMessage::create($data);
            $ticket = app(TicketService::class)->open('web', $data['subject'] ?? 'Contact request', $request->user(), $data);
            $ticket->messages()->create(['author_id' => $request->user()?->id, 'body' => $data['message']]);
        });

        $notifications->send('contact_message', null, [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'message' => $data['message'],
        ], $data['phone'], $data['email'] ?? null);

        return back()->with('status', 'Thanks for reaching out. Our team replies within one working day.');
    }

    public function newsletter(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:191']]);

        NewsletterSubscriber::firstOrCreate(['email' => $data['email']]);

        return back()->with('status', 'You are subscribed. Watch out for repair tips and offers.');
    }
}
