<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

it('authenticates and threads inbound support events and ignores retries', function (string $channel) {
    $this->seed();
    $path = '/webhooks/support/'.$channel;
    $this->post($path, [])->assertNotFound();
    config(['services.inbound.mailgun_key' => 'test-sign', 'services.inbound.twilio_token' => 'test-token',
        'services.inbound.twilio_account' => 'AC'.str_repeat('a', 32), 'services.inbound.twilio_url' => url($path)]);
    $this->post($path, [])->assertForbidden();
    $start = Ticket::count();
    $previous = null;
    foreach ([1, 2, 2] as $n) {
        $id = 'SM'.str_repeat((string) $n, 32);
        if ($channel === 'email') {
            $data = ['timestamp' => (string) time(), 'token' => 'token-'.$n, 'sender' => 'client@example.test', 'subject' => 'Order issue',
                'body-plain' => 'Message '.$n, 'Message-Id' => $id, 'attachment-count' => 0];
            $data['signature'] = hash_hmac('sha256', $data['timestamp'].$data['token'], 'test-sign');
            if ($n === 2) {
                $data['In-Reply-To'] = $previous;
            }
            $headers = [];
        } else {
            $data = ['AccountSid' => config('services.inbound.twilio_account'), 'From' => 'whatsapp:+919111111111', 'MessageSid' => $id, 'Body' => 'Message '.$n, 'NumMedia' => '0'];
            if ($n === 2) {
                $data['OriginalRepliedMessageSid'] = $previous;
            }
            ksort($data);
            $signed = url($path);
            foreach ($data as $key => $value) {
                $signed .= $key.$value;
            }
            $headers = ['X-Twilio-Signature' => base64_encode(hash_hmac('sha1', $signed, 'test-token', true))];
        }
        $this->post($path, $data, $headers)->assertSuccessful();
        $previous ??= $id;
    }
    expect(Ticket::count())->toBe($start + 1)->and(Ticket::latest('id')->firstOrFail()->messages()->count())->toBe(2);
})->with(['email', 'whatsapp']);

it('caps signed email attachments and serves accepted files only to support staff', function () {
    $this->seed();
    config(['services.inbound.mailgun_key' => 'test-sign']);
    $data = ['timestamp' => (string) time(), 'token' => 'media-test', 'sender' => 'customer@example.test', 'subject' => 'Repair photo',
        'body-plain' => 'See attachment', 'Message-Id' => 'with-media', 'attachment-count' => 4];
    $data['signature'] = hash_hmac('sha256', $data['timestamp'].$data['token'], 'test-sign');
    $this->postJson('/webhooks/support/email', $data)->assertUnprocessable();
    $data['attachment-count'] = 1;
    $data['attachment-1'] = UploadedFile::fake()->image('repair.png');
    $this->post('/webhooks/support/email', $data)->assertNoContent();
    $attachment = DB::table('support_attachments')->first();
    $this->actingAs(User::factory()->create())->get('/staff/support/attachments/'.$attachment->id)->assertForbidden();
    $this->actingAs(User::where('phone', '9000000001')->firstOrFail())->get('/staff/support/attachments/'.$attachment->id)->assertDownload('attachment-1.png');
});
