<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\AIChatbotService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    protected AIChatbotService $chatbotService;

    public function __construct(AIChatbotService $chatbotService)
    {
        $this->chatbotService = $chatbotService;
    }

    /**
     * Get or create conversation for user
     */
    public function getConversation(Request $request): JsonResponse
    {
        $sessionId = $request->session()->get('chat_session_id', Str::uuid()->toString());
        $request->session()->put('chat_session_id', $sessionId);

        $conversation = ChatConversation::where('status', 'active')
            ->where(function ($query) use ($request, $sessionId) {
                if (Auth::check()) {
                    $query->where('user_id', Auth::id());
                } else {
                    $query->where('session_id', $sessionId);
                }
            })
            ->latest()
            ->first();

        if (!$conversation) {
            $conversation = ChatConversation::create([
                'user_id' => Auth::id(),
                'session_id' => Auth::check() ? null : $sessionId,
                'status' => 'active',
                'language' => 'en',
            ]);
        }

        return response()->json([
            'conversation' => $conversation->load('messages'),
        ]);
    }

    /**
     * Send a message and get AI response
     */
    public function sendMessage(ChatMessageRequest $request): JsonResponse
    {
        try {
            $sessionId = $request->session()->get('chat_session_id');
            $identifier = Auth::check() ? 'user_' . Auth::id() : 'session_' . $sessionId;

            $conversation = ChatConversation::findOrFail($request->conversation_id);

            // Verify user owns this conversation
            if (Auth::check() && $conversation->user_id !== Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if (!Auth::check() && $conversation->session_id !== $sessionId) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            // Check if should handoff to human
            if ($this->chatbotService->shouldHandoffToHuman($request->message)) {
                return response()->json([
                    'handoff_suggested' => true,
                    'message' => 'This conversation may require human assistance. Would you like to connect with a support agent?',
                ]);
            }

            // Save user message
            $userMessage = ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender' => 'user',
                'message' => $request->message,
                'metadata' => [
                    'language' => $this->chatbotService->detectLanguage($request->message),
                ],
            ]);

            // Process with AI
            $result = $this->chatbotService->processMessage(
                $request->message,
                $conversation
            );

            // Save AI response
            $aiMessage = ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender' => 'ai',
                'message' => $result['response'],
                'metadata' => [
                    'language' => $result['language'],
                    'cached' => $result['cached'],
                    'processing_time' => $result['processing_time'],
                ],
            ]);

            // Update conversation language
            $conversation->update([
                'language' => $result['language'],
                'last_activity_at' => now(),
            ]);

            return response()->json([
                'user_message' => $userMessage,
                'ai_message' => $aiMessage,
                'language' => $result['language'],
                'cached' => $result['cached'],
                'processing_time' => $result['processing_time'],
                'remaining_messages' => \App\Models\ChatRateLimit::getRemainingMessages($identifier),
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error sending message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Failed to process message',
                'message' => 'An error occurred while processing your message. Please try again.',
            ], 500);
        }
    }

    /**
     * Get conversation history
     */
    public function getHistory(Request $request, int $conversationId): JsonResponse
    {
        $sessionId = $request->session()->get('chat_session_id');

        $conversation = ChatConversation::findOrFail($conversationId);

        // Verify user owns this conversation
        if (Auth::check() && $conversation->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (!Auth::check() && $conversation->session_id !== $sessionId) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'conversation' => $conversation,
            'messages' => $conversation->messages()->orderBy('created_at')->get(),
        ]);
    }

    /**
     * Request human handoff
     */
    public function requestHandoff(Request $request, int $conversationId): JsonResponse
    {
        try {
            $sessionId = $request->session()->get('chat_session_id');

            $conversation = ChatConversation::findOrFail($conversationId);

            // Verify user owns this conversation
            if (Auth::check() && $conversation->user_id !== Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if (!Auth::check() && $conversation->session_id !== $sessionId) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $conversation->markAsHandedOff(null);

            // Create support ticket
            \App\Jobs\CreateSupportTicketJob::dispatch($conversation->id);

            return response()->json([
                'message' => 'Handoff requested. A support agent will be with you shortly.',
                'conversation' => $conversation,
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error requesting handoff', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to request handoff',
            ], 500);
        }
    }

    /**
     * Get package recommendations
     */
    public function getRecommendations(Request $request): JsonResponse
    {
        try {
            $preferences = $request->only(['destination_id', 'min_price', 'max_price', 'duration', 'category_id']);

            $recommendations = $this->chatbotService->getPackageRecommendations($preferences);

            return response()->json([
                'recommendations' => $recommendations,
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error getting recommendations', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to get recommendations',
            ], 500);
        }
    }

    /**
     * Check package availability
     */
    public function checkAvailability(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'package_id' => 'required|integer|exists:packages,id',
                'date' => 'required|date',
            ]);

            $availability = $this->chatbotService->checkPackageAvailability(
                $request->package_id,
                $request->date
            );

            return response()->json($availability);

        } catch (\Exception $e) {
            Log::error('ChatController: Error checking availability', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to check availability',
            ], 500);
        }
    }

    /**
     * Calculate package price
     */
    public function calculatePrice(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'package_id' => 'required|integer|exists:packages,id',
                'travelers' => 'required|integer|min:1',
            ]);

            $addons = $request->input('addons', []);

            $price = $this->chatbotService->calculatePackagePrice(
                $request->package_id,
                $request->travelers,
                $addons
            );

            return response()->json($price);

        } catch (\Exception $e) {
            Log::error('ChatController: Error calculating price', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to calculate price',
            ], 500);
        }
    }

    /**
     * Generate itinerary
     */
    public function generateItinerary(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'duration' => 'required|integer|min:1|max:30',
                'destinations' => 'array',
                'interests' => 'array',
                'budget' => 'string',
                'language' => 'string|in:en,si,ta',
            ]);

            $itinerary = $this->chatbotService->generateItinerary($request->all());

            return response()->json([
                'itinerary' => $itinerary,
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error generating itinerary', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to generate itinerary',
            ], 500);
        }
    }

    /**
     * Get weather information
     */
    public function getWeather(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'destination' => 'required|string',
            ]);

            $weather = $this->chatbotService->getWeatherInfo($request->destination);

            return response()->json($weather);

        } catch (\Exception $e) {
            Log::error('ChatController: Error getting weather', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to get weather information',
            ], 500);
        }
    }

    /**
     * Get cultural tips
     */
    public function getCulturalTips(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'destination' => 'required|string',
            ]);

            $tips = $this->chatbotService->getCulturalTips($request->destination);

            return response()->json([
                'tips' => $tips,
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error getting cultural tips', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to get cultural tips',
            ], 500);
        }
    }

    /**
     * Get pre-booking checklist
     */
    public function getChecklist(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'package_id' => 'required|integer|exists:packages,id',
            ]);

            $checklist = $this->chatbotService->generatePreBookingChecklist($request->package_id);

            return response()->json([
                'checklist' => $checklist,
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error generating checklist', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to generate checklist',
            ], 500);
        }
    }

    /**
     * Get post-booking tips
     */
    public function getPostBookingTips(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'package_id' => 'required|integer|exists:packages,id',
            ]);

            $tips = $this->chatbotService->generatePostBookingTips($request->package_id);

            return response()->json([
                'tips' => $tips,
            ]);

        } catch (\Exception $e) {
            Log::error('ChatController: Error getting post-booking tips', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to get post-booking tips',
            ], 500);
        }
    }
}
