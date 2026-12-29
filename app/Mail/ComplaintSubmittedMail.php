<?php

namespace App\Mail;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ComplaintSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Complaint $complaint,
    ) {}

    /**
     * Webmaster receives the complaint; Reply-To is the complainant.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.complaint.from.address'),
                config('mail.complaint.from.name'),
            ),
            replyTo: [
                new Address($this->complaint->email, $this->complaint->name),
            ],
            subject: 'New complaint submitted — '.$this->complaint->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.complaint-submitted',
        );
    }
}
