<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PolicyWorkflowMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $heading, public array $details) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.policy.workflow',
            with: ['heading' => $this->heading] + $this->details,
        );
    }
}
