<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        ContactMessage::create($data);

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
