<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Plain error report for ErrorAlertService — no template, no assets. */
class ErrorAlertMail extends Mailable
{
    public function __construct(public string $subjectLine, public string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<pre style="font:13px/1.5 monospace;white-space:pre-wrap">'.e($this->body).'</pre>');
    }
}
