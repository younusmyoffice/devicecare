<?php

namespace App\Mail;

use App\Models\RepairReceipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopReceipt extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RepairReceipt $receipt)
    {
        $receipt->loadMissing('job');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Payment receipt').' '.$this->receipt->number());
    }

    public function content(): Content
    {
        return new Content(view: 'emails.branded', with: ['subjectLine' => __('Payment receipt').' '.$this->receipt->number(), 'bodyText' => __('We received :amount for repair :code. Your receipt is attached.', ['amount' => money($this->receipt->amount), 'code' => $this->receipt->job->code])]);
    }

    public static function pdf(RepairReceipt $receipt): \Barryvdh\DomPDF\PDF
    {
        $receipt->loadMissing('job');

        return Pdf::loadView('pages.pdf.receipt', compact('receipt'));
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => self::pdf($this->receipt)->output(), $this->receipt->number().'.pdf')->withMime('application/pdf')];
    }
}
