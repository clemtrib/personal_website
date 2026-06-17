<?php

namespace App\Mail;

use App\Models\SupportMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportMessageMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SupportMessage $support) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Support] ' . $this->support->subject,
            replyTo: [$this->support->email],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'email.support_message');
    }
}
