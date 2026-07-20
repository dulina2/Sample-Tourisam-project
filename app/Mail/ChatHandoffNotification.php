<?php

namespace App\Mail;

use App\Models\ChatConversation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ChatHandoffNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    protected ChatConversation $conversation;

    public function __construct(ChatConversation $conversation)
    {
        $this->conversation = $conversation;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Chat Handoff Request - Support Needed',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.chat-handoff-notification',
            with: [
                'conversation' => $this->conversation,
                'messages' => $this->conversation->messages()->latest()->limit(10)->get(),
                'user' => $this->conversation->user,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
