<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class InboundSupportController extends Controller
{
    private const MAX_FILE = 2097152;

    public function receive(Request $request, string $channel, TicketService $desk)
    {
        if ($channel === 'email') {
            $secret = config('services.inbound.mailgun_key');
            abort_unless($secret, 404);
            $timestamp = (string) $request->input('timestamp');
            $token = (string) $request->input('token');
            abort_unless($token !== '' && ctype_digit($timestamp) && abs(time() - (int) $timestamp) <= 300
                && hash_equals(hash_hmac('sha256', $timestamp.$token, $secret), (string) $request->input('signature')), 403);
            $sender = strtolower((string) $request->input('sender'));
            $id = $request->input('Message-Id');
            $parent = $request->input('In-Reply-To');
            $body = $request->input('stripped-text') ?: $request->input('body-plain');
            $subject = $request->input('subject') ?: 'Email enquiry';
            $count = $request->input('attachment-count', 0);
            $delivery = $token;
        } else {
            $secret = config('services.inbound.twilio_token');
            $account = config('services.inbound.twilio_account');
            $url = config('services.inbound.twilio_url');
            abort_unless($secret && $account && $url, 404);
            $params = $request->request->all();
            ksort($params, SORT_STRING);
            foreach ($params as $key => $value) {
                abort_unless(is_string($value), 403);
                $url .= $key.$value;
            }
            abort_unless(hash_equals(base64_encode(hash_hmac('sha1', $url, $secret, true)), (string) $request->header('X-Twilio-Signature'))
                && $request->input('AccountSid') === $account, 403);
            $sender = (string) $request->input('From');
            abort_unless(str_starts_with($sender, 'whatsapp:'), 422);
            $sender = substr($sender, 9);
            $id = $request->input('MessageSid');
            $delivery = $id;
            $parent = $request->input('OriginalRepliedMessageSid');
            $body = $request->input('Body');
            $subject = 'WhatsApp enquiry';
            $count = $request->input('NumMedia', 0);
        }
        validator(compact('id', 'sender', 'parent', 'subject', 'body', 'count'), [
            'id' => 'required|string|max:255', 'sender' => $channel === 'email' ? 'required|email|max:255' : ['required', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'subject' => 'required|string|max:255', 'parent' => 'nullable|string|max:255', 'body' => 'nullable|string|max:5000',
            'count' => 'required|integer|between:0,3',
        ])->validate();
        abort_if(! trim((string) $body) && ! $count, 422);
        $eventKey = hash('sha256', $channel.':'.$id);
        $senderKey = hash('sha256', $channel.':'.$sender);
        DB::transaction(function () use ($request, $desk, $channel, $sender, $id, $parent, $body, $subject, $count, $delivery, $eventKey, $senderKey) {
            $receipts = DB::table('inbound_support_receipts');
            if (! (clone $receipts)->insertOrIgnore(['event_key' => $eventKey, 'sender_key' => $senderKey, 'delivery_key' => hash('sha256', $channel.':'.$delivery)])) {
                return;
            }
            $thread = $parent ? (clone $receipts)->where('event_key', hash('sha256', $channel.':'.$parent))->where('sender_key', $senderKey)->value('ticket_id') : null;
            $ticket = $thread ? Ticket::lockForUpdate()->find($thread) : null;
            $ticket ??= $desk->open($channel, $subject, contact: [$channel === 'email' ? 'email' : 'phone' => $sender]);
            $message = $ticket->messages()->create(['body' => (string) $body]);
            $files = [];
            for ($i = 0; $i < (int) $count; $i++) {
                if ($channel === 'email') {
                    $upload = $request->file('attachment-'.($i + 1));
                    abort_unless($upload && $upload->isValid() && $upload->getSize() <= self::MAX_FILE, 422);
                    $bytes = $upload->getContent();
                } else {
                    $bytes = $this->fetchMedia($id, (string) $request->input('MediaUrl'.$i));
                }
                $extension = match ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes)) {
                    'image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf',
                    default => throw ValidationException::withMessages(['attachment' => 'Unsupported attachment type.']),
                };
                $name = 'attachment-'.($i + 1).'.'.$extension;
                $attachmentId = DB::table('support_attachments')->insertGetId(['ticket_message_id' => $message->id, 'filename' => $name, 'contents' => Crypt::encryptString(base64_encode($bytes))]);
                $files[] = ['id' => $attachmentId, 'name' => $name];
            }
            $message->update(['attachments' => $files]);
            (clone $receipts)->where('event_key', $eventKey)->update(['ticket_id' => $ticket->id]);
        });

        return $channel === 'whatsapp' ? response('<Response/>', 200, ['Content-Type' => 'text/xml']) : response()->noContent();
    }

    private function fetchMedia(string $id, string $url): string
    {
        $account = config('services.inbound.twilio_account');
        $prefix = 'https://api.twilio.com/2010-04-01/Accounts/'.$account.'/Messages/'.$id.'/Media/';
        abort_unless(str_starts_with($url, $prefix) && preg_match('/^ME[a-f0-9]{32}$/iD', substr($url, strlen($prefix))), 422);
        $response = Http::withBasicAuth($account, config('services.inbound.twilio_token'))->timeout(10)->withoutRedirecting()
            ->withOptions(['stream' => true])->get($url);
        abort_unless($response->successful(), 502);
        $stream = $response->toPsrResponse()->getBody();
        $bytes = '';
        try {
            while (true) {
                $chunk = $stream->read(65536);
                if ($chunk === '') {
                    abort_unless($stream->eof(), 502);
                    break;
                }
                $bytes .= $chunk;
                abort_if(strlen($bytes) > self::MAX_FILE, 422);
            }
        } finally {
            $stream->close();
        }

        return $bytes;
    }

    public function attachment(int $id)
    {
        Gate::authorize('support.manage');
        $file = DB::table('support_attachments')->where('id', $id)->first();
        abort_unless($file !== null, 404);

        return response()->streamDownload(fn () => print (base64_decode(Crypt::decryptString($file->contents), true)), $file->filename, ['Cache-Control' => 'private, no-store', 'Content-Type' => 'application/octet-stream']);
    }
}
