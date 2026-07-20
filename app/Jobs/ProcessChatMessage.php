<?php

namespace App\Jobs;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\AIChatbotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessChatMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $conversationId;
    protected int $messageId;

    public function __construct(int $conversationId, int $messageId)
    {
        $this->conversationId = $conversationId;
        $this->messageId = $messageId;
    }

    public function handle(AIChatbotService $chatbotService): void
    {
        try {
            $conversation = ChatConversation::findOrFail($this->conversationId);
            $userMessage = ChatMessage::findOrFail($this->messageId);

            // Process the message with AI
            $result = $chatbotService->processMessage(
                $userMessage->message,
                $conversation
            );

            // Update conversation language if detected
            if (isset($result['language']) && $conversation->language !== $result['language']) {
                $conversation->update(['language' => $result['language']]);
            }

            // Broadcast the response to Livewire component
            broadcast(new \App\Events\MessageProcessed([
                'conversation_id' => $this->conversationId,
                'message_id' => $this->messageId,
                'response' => $result['response'],
                'language' => $result['language'],
                'cached' => $result['cached'],
                'processing_time' => $result['processing_time'],
            ]));

            Log::info('Chat message processed successfully', [
                'conversation_id' => $this->conversationId,
                'message_id' => $this->messageId,
                'processing_time' => $result['processing_time'],
            ]);

        } catch (\Exception $e) {
            Log::error('Error processing chat message', [
                'conversation_id' => $this->conversationId,
                'message_id' => $this->messageId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Send fallback response
            broadcast(new \App\Events\MessageProcessed([
                'conversation_id' => $this->conversationId,
                'message_id' => $this->messageId,
                'response' => "I apologize, but I encountered an error processing your message. Please try again or contact our support team.",
                'language' => 'en',
                'cached' => false,
                'processing_time' => 0,
                'error' => $e->getMessage(),
            ]));
        }
    }
}
