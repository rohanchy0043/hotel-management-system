<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingLookupVerification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $verificationUrl)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verify your StayEase booking lookup');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-lookup-verification');
    }
}
