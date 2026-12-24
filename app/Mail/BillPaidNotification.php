<?php

namespace App\Mail;

use App\Models\Bill;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BillPaidNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Bill $bill) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('✅ Facture #:id payée — :customer', ['id' => $this->bill->displayNumber(), 'customer' => $this->bill->customer_name]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'email.bill_paid');
    }
}
