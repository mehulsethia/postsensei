<?php

declare(strict_types=1);

namespace App\Mail\Lifecycle;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * A personal email from the founder (welcome, check-in, trial ending, stopped posting).
 * English only, like the other PostSensei features (DECISIONS.md 031): the copy lives in
 * the Maizzle template, not in `lang/*`. It goes out under the founder's name with a
 * reply-to that reaches them, and carries a one-click unsubscribe (RFC 8058) that turns
 * the user's "Tips from the founder" switch off.
 */
abstract class FounderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    /** The Maizzle template under `resources/views/mail`. */
    abstract protected function template(): string;

    abstract protected function subjectLine(): string;

    abstract protected function preview(): string;

    /**
     * The template's own data, next to the first name, signature and unsubscribe link.
     *
     * @return array<string, mixed>
     */
    protected function data(): array
    {
        return [];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), (string) config('trypost.lifecycle_emails.from_name')),
            replyTo: [new Address((string) config('trypost.lifecycle_emails.reply_to'), (string) config('trypost.lifecycle_emails.from_name'))],
            subject: $this->subjectLine(),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl()}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: "mail.{$this->template()}",
            with: [
                'title' => $this->subjectLine(),
                'previewText' => $this->preview(),
                'firstName' => $this->firstName(),
                'signature' => (string) config('trypost.lifecycle_emails.signature'),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
                ...$this->data(),
            ],
        );
    }

    private function firstName(): string
    {
        $first = Str::of((string) $this->user->name)->trim()->before(' ')->toString();

        if (blank($first)) {
            return 'there';
        }

        return $first;
    }

    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('lifecycle-emails.unsubscribe.show', ['user' => $this->user]);
    }
}
