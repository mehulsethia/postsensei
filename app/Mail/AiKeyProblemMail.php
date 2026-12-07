<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\WorkspaceAiKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a workspace admin that the workspace's AI key stopped working (refused, or out of
 * credits), so in-app AI is off until they replace or top it up.
 */
class AiKeyProblemMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public WorkspaceAiKey $key) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __("mail.ai_key_problem.{$this->key->status->value}.subject", ['provider' => $this->key->provider->label()]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.ai-key-problem',
            with: [
                'title' => __("mail.ai_key_problem.{$this->key->status->value}.subject", ['provider' => $this->key->provider->label()]),
                'previewText' => __("mail.ai_key_problem.{$this->key->status->value}.body", ['provider' => $this->key->provider->label()]),
                'status' => $this->key->status->value,
                'provider' => $this->key->provider->label(),
                'workspaceName' => $this->key->workspace->name,
                'keyHint' => $this->key->key_hint,
                'url' => route('app.ai-keys.index'),
            ],
        );
    }
}
