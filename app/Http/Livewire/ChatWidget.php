<?php

namespace App\Http\Livewire;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatRateLimit;
use App\Services\AIChatbotService;
use Livewire\Attributes\On;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class ChatWidget extends Component
{
    public string $message = '';
    public array $messages = [];
    public bool $isOpen = false;
    public bool $isTyping = false;
    public string $sessionId;
    public ?ChatConversation $conversation = null;
    public int $remainingMessages = 30;
    public ?\Illuminate\Support\Carbon $rateLimitReset = null;
    public bool $isHandedOff = false;
    public bool $showHandoffOption = false;

    protected AIChatbotService $chatbotService;

    protected $listeners = [
        'packageViewed' => 'onPackageViewed',
        'cartAbandoned' => 'onCartAbandoned',
        'bookingCompleted' => 'onBookingCompleted',
    ];

    public function boot(AIChatbotService $chatbotService)
    {
        $this->chatbotService = $chatbotService;
    }

    public function mount(): void
    {
        $this->sessionId = Session::get('chat_session_id', Str::uuid()->toString());
        Session::put('chat_session_id', $this->sessionId);

        $this->loadConversation();
        $this->checkRateLimit();
    }

    protected function loadConversation(): void
    {
        $identifier = Auth::check() ? 'user_' . Auth::id() : 'session_' . $this->sessionId;

        $this->conversation = ChatConversation::where('status', 'active')
            ->where(function ($query) use ($identifier) {
                if (Auth::check()) {
                    $query->where('user_id', Auth::id());
                } else {
                    $query->where('session_id', $this->sessionId);
                }
            })
            ->latest()
            ->first();

        if (!$this->conversation) {
            $this->conversation = ChatConversation::create([
                'user_id' => Auth::id(),
                'session_id' => Auth::check() ? null : $this->sessionId,
                'status' => 'active',
                'language' => 'en',
            ]);
        }

        $this->loadMessages();
        $this->isHandedOff = $this->conversation->status === 'handed_off';
    }

    protected function loadMessages(): void
    {
        $this->messages = $this->conversation->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($message) {
                return [
                    'id' => $message->id,
                    'sender' => $message->sender,
                    'message' => $message->message,
                    'is_read' => $message->is_read,
                    'created_at' => $message->created_at->format('H:i'),
                ];
            })
            ->toArray();

        // Mark unread messages as read
        if (Auth::check()) {
            $this->conversation->messages()
                ->where('is_read', false)
                ->where('sender', '!=', 'user')
                ->update(['is_read' => true, 'read_at' => now()]);
        }
    }

    protected function checkRateLimit(): void
    {
        $identifier = Auth::check() ? 'user_' . Auth::id() : 'session_' . $this->sessionId;
        $this->remainingMessages = ChatRateLimit::getRemainingMessages($identifier);
        $this->rateLimitReset = ChatRateLimit::getResetTime($identifier);
    }

    public function sendMessage(): void
    {
        $this->validate([
            'message' => 'required|string|max:1000',
        ]);

        $identifier = Auth::check() ? 'user_' . Auth::id() : 'session_' . $this->sessionId;

        // Check rate limit
        if (!ChatRateLimit::checkRateLimit($identifier)) {
            $this->addError('rate_limit', 'You have exceeded the message limit. Please try again later.');
            return;
        }

        // Check if should handoff to human
        if ($this->chatbotService->shouldHandoffToHuman($this->message)) {
            $this->showHandoffOption = true;
        }

        // Save user message
        $userMessage = ChatMessage::create([
            'conversation_id' => $this->conversation->id,
            'sender' => 'user',
            'message' => $this->message,
            'metadata' => [
                'language' => $this->chatbotService->detectLanguage($this->message),
            ],
        ]);

        $this->messages[] = [
            'id' => $userMessage->id,
            'sender' => 'user',
            'message' => $this->message,
            'is_read' => true,
            'created_at' => now()->format('H:i'),
        ];

        $this->message = '';
        $this->conversation->updateLastActivity();

        // If handed off, don't process with AI
        if ($this->isHandedOff) {
            $this->notifyHumanAgent();
            return;
        }

        // Check if streaming is enabled
        $enableStreaming = config('chatbot.enable_streaming', true);

        if ($enableStreaming) {
            // Show typing indicator and start streaming
            $this->isTyping = true;
            $this->dispatch('startStreaming', [
                'conversation_id' => $this->conversation->id,
                'message_id' => $userMessage->id,
            ]);
        } else {
            // Show typing indicator
            $this->isTyping = true;

            // Process with AI (dispatch job for async processing)
            ProcessChatMessage::dispatch($this->conversation->id, $userMessage->id);
        }

        $this->checkRateLimit();
    }

    public function requestHumanHandoff(): void
    {
        $this->conversation->markAsHandedOff(null); // Will be assigned to available admin
        $this->isHandedOff = true;
        $this->showHandoffOption = false;

        // Create support ticket
        CreateSupportTicketJob::dispatch($this->conversation->id);

        $this->dispatch('handoffRequested');
    }

    protected function notifyHumanAgent(): void
    {
        // Notify admin/vendor about new message in handed-off conversation
        $this->dispatch('notifyHumanAgent', [
            'conversation_id' => $this->conversation->id,
        ]);
    }

    #[On('messageProcessed')]
    public function onMessageProcessed(array $data): void
    {
        $this->isTyping = false;

        $aiMessage = ChatMessage::create([
            'conversation_id' => $this->conversation->id,
            'sender' => 'ai',
            'message' => $data['response'],
            'metadata' => [
                'language' => $data['language'],
                'cached' => $data['cached'],
                'processing_time' => $data['processing_time'],
            ],
        ]);

        $this->messages[] = [
            'id' => $aiMessage->id,
            'sender' => 'ai',
            'message' => $data['response'],
            'is_read' => false,
            'created_at' => now()->format('H:i'),
        ];

        $this->conversation->updateLastActivity();

        // Check if AI recommended handoff
        if (str_contains(strtolower($data['response']), 'human agent') || 
            str_contains(strtolower($data['response']), 'support team')) {
            $this->showHandoffOption = true;
        }
    }

    public function onPackageViewed($packageId): void
    {
        $this->isOpen = true;

        $proactiveMessage = $this->generateProactiveMessage('package_viewed', $packageId);
        
        if ($proactiveMessage) {
            $aiMessage = ChatMessage::create([
                'conversation_id' => $this->conversation->id,
                'sender' => 'ai',
                'message' => $proactiveMessage,
                'metadata' => [
                    'type' => 'proactive',
                    'trigger' => 'package_viewed',
                    'package_id' => $packageId,
                ],
            ]);

            $this->messages[] = [
                'id' => $aiMessage->id,
                'sender' => 'ai',
                'message' => $proactiveMessage,
                'is_read' => false,
                'created_at' => now()->format('H:i'),
            ];
        }
    }

    public function onCartAbandoned($cartData): void
    {
        $this->isOpen = true;

        $proactiveMessage = $this->generateProactiveMessage('cart_abandoned', $cartData);
        
        if ($proactiveMessage) {
            $aiMessage = ChatMessage::create([
                'conversation_id' => $this->conversation->id,
                'sender' => 'ai',
                'message' => $proactiveMessage,
                'metadata' => [
                    'type' => 'proactive',
                    'trigger' => 'cart_abandoned',
                    'cart_data' => $cartData,
                ],
            ]);

            $this->messages[] = [
                'id' => $aiMessage->id,
                'sender' => 'ai',
                'message' => $proactiveMessage,
                'is_read' => false,
                'created_at' => now()->format('H:i'),
            ];
        }
    }

    public function onBookingCompleted($bookingId): void
    {
        $this->isOpen = true;

        $proactiveMessage = $this->generateProactiveMessage('booking_completed', $bookingId);
        
        if ($proactiveMessage) {
            $aiMessage = ChatMessage::create([
                'conversation_id' => $this->conversation->id,
                'sender' => 'ai',
                'message' => $proactiveMessage,
                'metadata' => [
                    'type' => 'proactive',
                    'trigger' => 'booking_completed',
                    'booking_id' => $bookingId,
                ],
            ]);

            $this->messages[] = [
                'id' => $aiMessage->id,
                'sender' => 'ai',
                'message' => $proactiveMessage,
                'is_read' => false,
                'created_at' => now()->format('H:i'),
            ];
        }
    }

    protected function generateProactiveMessage(string $trigger, $data): ?string
    {
        try {
            return match ($trigger) {
                'package_viewed' => "I see you're viewing this package. Would you like me to help you with more details, check availability, or compare it with similar packages?",
                'cart_abandoned' => "I noticed you have items in your cart. Do you have any questions about the booking process or would you like me to help you complete your reservation?",
                'booking_completed' => "Congratulations on your booking! I can help you with travel tips, packing advice, or answer any questions you might have about your upcoming trip.",
                default => null,
            };
        } catch (\Exception $e) {
            \Log::error('Error generating proactive message', [
                'trigger' => $trigger,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function toggleChat(): void
    {
        $this->isOpen = !$this->isOpen;
        
        if ($this->isOpen) {
            $this->loadMessages();
            $this->conversation->updateLastActivity();
        }
    }

    public function closeChat(): void
    {
        $this->isOpen = false;
    }

    public function getPackageRecommendations(array $preferences = []): void
    {
        $recommendations = $this->chatbotService->getPackageRecommendations($preferences);

        $response = "Based on your preferences, here are some package recommendations:\n\n";

        foreach ($recommendations as $package) {
            $response .= "📦 **{$package['name']}**\n";
            $response .= "   {$package['description']}\n";
            $response .= "   Price: {$package['price']} USD | Duration: {$package['duration']} days\n";
            $response .= "   Destination: {$package['destination']}\n\n";
        }

        $aiMessage = ChatMessage::create([
            'conversation_id' => $this->conversation->id,
            'sender' => 'ai',
            'message' => $response,
            'metadata' => [
                'type' => 'recommendations',
                'packages' => $recommendations,
            ],
        ]);

        $this->messages[] = [
            'id' => $aiMessage->id,
            'sender' => 'ai',
            'message' => $response,
            'is_read' => false,
            'created_at' => now()->format('H:i'),
        ];
    }

    public function getPreBookingChecklist($packageId): void
    {
        $checklist = $this->chatbotService->generatePreBookingChecklist($packageId);

        $response = "Here's your pre-booking checklist:\n\n";

        foreach ($checklist as $category => $items) {
            $response .= "**{$category}**\n";
            foreach ($items as $item) {
                $response .= "☐ {$item}\n";
            }
            $response .= "\n";
        }

        $aiMessage = ChatMessage::create([
            'conversation_id' => $this->conversation->id,
            'sender' => 'ai',
            'message' => $response,
            'metadata' => [
                'type' => 'checklist',
                'package_id' => $packageId,
            ],
        ]);

        $this->messages[] = [
            'id' => $aiMessage->id,
            'sender' => 'ai',
            'message' => $response,
            'is_read' => false,
            'created_at' => now()->format('H:i'),
        ];
    }

    public function render()
    {
        return view('livewire.chat-widget');
    }
}
