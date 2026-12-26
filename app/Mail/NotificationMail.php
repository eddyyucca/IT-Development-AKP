<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NotificationMail extends Mailable
{
    public function __construct(public User $user, public array $items) {}

    public function envelope(): Envelope
    {
        $n = count($this->items);

        return new Envelope(subject: $n === 1 ? '['.config('app.name').'] '.$this->items[0]->title : '['.config('app.name').'] '.$n.' notifikasi baru');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.notification');
    }
}
