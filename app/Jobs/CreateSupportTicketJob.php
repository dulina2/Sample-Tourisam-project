<?php

namespace App\Jobs;

use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CreateSupportTicketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $conversationId;

    public function __construct(int $conversationId)
    {
        $this->conversationId = $conversationId;
    }

    public function handle(): void
    {
        try {
            $conversation = ChatConversation::with('messages', 'user')->findOrFail($this->conversationId);

            // Create support ticket (assuming you have a support tickets system)
            // For now, we'll notify admins via email
            
            $adminUsers = User::role('admin')->get();

            foreach ($adminUsers as $admin) {
                Mail::to($admin->email)->send(new \App\Mail\ChatHandoffNotification($conversation));
            }

            Log::info('Support ticket created for chat handoff', [
                'conversation_id' => $this->conversationId,
                'user_id' => $conversation->user_id,
            ]);

        } catch (\Exception $e) {
            Log::error('Error creating support ticket', [
                'conversation_id' => $this->conversationId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
