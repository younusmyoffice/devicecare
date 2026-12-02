<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatHistoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.account.chats', ['chats' => AiConversation::where('user_id', $request->user()->id)->latest('id')->paginate(20)]);
    }

    public function show(Request $request, string $uuid): View
    {
        $chat = AiConversation::where('user_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();

        return view('pages.account.chat', ['chat' => $chat, 'messages' => $chat->messages()->where(fn ($query) => $query->whereNull('stop_reason')->orWhere('stop_reason', '!=', 'tool_use'))->orderBy('id')->get()]);
    }
}
