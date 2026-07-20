<?php

namespace App\Http\Livewire\Admin;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Livewire\Component;
use Livewire\WithPagination;

class ChatConversationManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all';
    public string $languageFilter = 'all';
    public ?int $selectedConversation = null;
    public array $conversationMessages = [];
    public string $adminMessage = '';

    protected $paginationTheme = 'tailwind';

    public function render()
    {
        $query = ChatConversation::with(['user', 'messages', 'handedOffTo'])
            ->orderBy('last_activity_at', 'desc');

        // Apply search
        if ($this->search) {
            $query->where(function ($q) {
                $q->whereHas('user', function ($subQ) {
                    $subQ->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                })
                ->orWhere('session_id', 'like', '%' . $this->search . '%');
            });
        }

        // Apply status filter
        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        // Apply language filter
        if ($this->languageFilter !== 'all') {
            $query->where('language', $this->languageFilter);
        }

        $conversations = $query->paginate(20);

        return view('livewire.admin.chat-conversation-manager', [
            'conversations' => $conversations,
        ]);
    }

    public function selectConversation(int $conversationId): void
    {
        $this->selectedConversation = $conversationId;
        $conversation = ChatConversation::with(['messages', 'user'])->findOrFail($conversationId);
        
        $this->conversationMessages = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($message) {
                return [
                    'id' => $message->id,
                    'sender' => $message->sender,
                    'message' => $message->message,
                    'created_at' => $message->created_at->format('H:i'),
                    'is_read' => $message->is_read,
                ];
            })
            ->toArray();
    }

    public function sendAdminMessage(): void
    {
        $this->validate([
            'adminMessage' => 'required|string|max:1000',
        ]);

        if (!$this->selectedConversation) {
            return;
        }

        $conversation = ChatConversation::findOrFail($this->selectedConversation);

        // If conversation is active, take it over
        if ($conversation->status === 'active') {
            $conversation->markAsHandedOff(auth()->id());
        }

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender' => 'human_agent',
            'message' => $this->adminMessage,
            'metadata' => [
                'agent_id' => auth()->id(),
                'agent_name' => auth()->user()->name,
            ],
        ]);

        $conversation->updateLastActivity();

        $this->adminMessage = '';
        $this->selectConversation($this->selectedConversation);

        $this->dispatch('messageSent');
    }

    public function closeConversation(int $conversationId): void
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        $conversation->markAsClosed();

        $this->dispatch('conversationClosed');
    }

    public function takeOverConversation(int $conversationId): void
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        $conversation->markAsHandedOff(auth()->id());

        $this->dispatch('conversationTakenOver');
    }

    public function deleteConversation(int $conversationId): void
    {
        $conversation = ChatConversation::findOrFail($conversationId);
        $conversation->delete();

        $this->selectedConversation = null;
        $this->conversationMessages = [];

        $this->dispatch('conversationDeleted');
    }

    public function getStats(): array
    {
        return [
            'total' => ChatConversation::count(),
            'active' => ChatConversation::where('status', 'active')->count(),
            'handed_off' => ChatConversation::where('status', 'handed_off')->count(),
            'closed' => ChatConversation::where('status', 'closed')->count(),
        ];
    }
}
