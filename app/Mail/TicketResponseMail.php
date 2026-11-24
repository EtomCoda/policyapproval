<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Ticket;
use App\Models\Response;

class TicketResponseMail extends Mailable
{
    use Queueable, SerializesModels;

    public $ticket;
    public $response;
    public $responderName;

    public function __construct(Ticket $ticket, Response $response, ?string $responderName = null)
    {
        $this->ticket = $ticket;
        $this->response = $response;
        $this->responderName = $responderName ?? ($response->user->name ?? 'A user');
    }

    public function build()
    {
        return $this->subject('LBS Support System : New Response on Ticket')
                    ->view('emails.ticket_response');
    }

    public function envelope()
    {
        return new Envelope(
            subject: 'LBS Support System : New Response on Ticket',
        );
    }

    public function attachments()
    {
        return [];
    }
}
