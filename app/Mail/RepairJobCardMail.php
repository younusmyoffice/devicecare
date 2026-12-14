<?php

namespace App\Mail;

use App\Models\RepairJob;
use App\Services\RepairDocumentService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The written intake record the customer keeps, with the job card attached. */
class RepairJobCardMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RepairJob $job) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your device intake record').' — '.$this->job->code);
    }

    public function content(): Content
    {
        $intake = $this->job->intakes->firstWhere('stage', 'intake');
        $accessories = $intake?->accessoriesList() ?? [];
        $lines = [
            __('Hello').' '.($this->job->user?->name ?? 'there').',',
            '',
            __('We have received your device for repair. Your written record is attached as a PDF job card.'),
            '',
            __('Repair code').': '.$this->job->code,
            __('Device').': '.$this->job->deviceLabel(),
            __('Condition at intake').': '.($intake?->condition_notes ?? __('Not recorded')),
            __('Visible damage').': '.($intake?->visible_damage ?: __('None recorded')),
            __('Accessories received').': '.($accessories !== [] ? implode(', ', $accessories) : __('None')),
            __('Serial number').': '.($intake?->serial_number ?: __('Not recorded')),
            __('Estimated device value').': '.money($intake?->estimated_value ?? 0),
            '',
            __('This value is the agreed limit for our custody of your device.'),
            __('Diagnosis is free. We send a written quote before any paid work starts.'),
            __('Track your repair').': '.route('track.show', $this->job->code),
        ];

        return new Content(view: 'emails.branded', with: [
            'subjectLine' => __('Your device intake record').' — '.$this->job->code,
            'bodyText' => implode("\n", $lines),
        ]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $pdf = app(RepairDocumentService::class)->jobCard($this->job);

        return [
            Attachment::fromData(fn () => $pdf->output(), 'job-card-'.$this->job->code.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
