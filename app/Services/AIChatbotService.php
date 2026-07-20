<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Package;
use App\Models\Destination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Str;

class AIChatbotService
{
    protected string $systemPrompt;
    protected array $context = [];
    protected ?ChatConversation $conversation = null;

    public function __construct()
    {
        $this->systemPrompt = $this->buildSystemPrompt();
    }

    /**
     * Process a user message and generate AI response
     */
    public function processMessage(string $message, ?ChatConversation $conversation = null): array
    {
        $startTime = microtime(true);

        try {
            $this->conversation = $conversation;

            // Detect language
            $detectedLanguage = $this->detectLanguage($message);
            
            // Build conversation context
            $messages = $this->buildMessages($message, $detectedLanguage);

            // Check cache for similar queries
            $cacheKey = $this->getCacheKey($message);
            $cachedResponse = Cache::get($cacheKey);

            if ($cachedResponse) {
                Log::info('AI Chatbot: Cache hit for message', ['message' => substr($message, 0, 100)]);
                return [
                    'response' => $cachedResponse,
                    'language' => $detectedLanguage,
                    'cached' => true,
                    'processing_time' => round((microtime(true) - $startTime) * 1000, 2),
                ];
            }

            // Call OpenAI API
            $response = $this->callOpenAI($messages);

            // Cache the response
            Cache::put($cacheKey, $response, now()->addHours(24));

            $processingTime = round((microtime(true) - $startTime) * 1000, 2);

            Log::info('AI Chatbot: Message processed successfully', [
                'processing_time' => $processingTime,
                'language' => $detectedLanguage,
            ]);

            return [
                'response' => $response,
                'language' => $detectedLanguage,
                'cached' => false,
                'processing_time' => $processingTime,
            ];

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error processing message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'response' => $this->getFallbackResponse(),
                'language' => 'en',
                'cached' => false,
                'processing_time' => round((microtime(true) - $startTime) * 1000, 2),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build system prompt with travel-specific context
     */
    protected function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
You are an AI travel assistant for a Sri Lankan tourism platform. Your role is to help users with:

1. Travel Planning: Recommend destinations, packages, and itineraries based on user preferences
2. Package Information: Provide details about available travel packages, pricing, and availability
3. Local Knowledge: Share cultural tips, local customs, weather information, and practical travel advice
4. Booking Assistance: Help users understand the booking process and guide them through it
5. Problem Solving: Address travel-related concerns and provide solutions

Guidelines:
- Be friendly, professional, and helpful
- Detect and respond in the user's language (Sinhala, Tamil, or English)
- Provide accurate, up-to-date information about Sri Lankan destinations
- When you don't have specific information, be honest and suggest alternatives
- If a query is too complex or requires human intervention, recommend escalating to a human agent
- Respect cultural sensitivities and provide appropriate local context
- For pricing and availability, always mention that real-time data should be verified

Available Functions:
- Package recommendations
- Availability checking
- Price comparisons
- Itinerary suggestions
- Weather information
- Cultural tips and local customs

When to escalate to human:
- Complex booking modifications
- Payment issues
- Complaints or negative feedback
- Requests outside your knowledge scope
- Emergency situations
PROMPT;
    }

    /**
     * Build messages array for OpenAI API
     */
    protected function buildMessages(string $userMessage, string $language): array
    {
        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt],
        ];

        // Add conversation history if available
        if ($this->conversation) {
            $recentMessages = ChatMessage::where('conversation_id', $this->conversation->id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->reverse();

            foreach ($recentMessages as $msg) {
                $role = $msg->sender === 'user' ? 'user' : 'assistant';
                $messages[] = [
                    'role' => $role,
                    'content' => $msg->message,
                ];
            }
        }

        // Add language instruction
        $languageInstruction = $this->getLanguageInstruction($language);
        $messages[] = [
            'role' => 'system',
            'content' => $languageInstruction,
        ];

        // Add current user message
        $messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        return $messages;
    }

    /**
     * Detect language from user message
     */
    protected function detectLanguage(string $message): string
    {
        // Simple language detection based on character patterns
        $sinhalaPattern = '/[\u0D80-\u0DFF]/';
        $tamilPattern = '/[\u0B80-\u0BFF]/';

        if (preg_match($sinhalaPattern, $message)) {
            return 'si';
        }

        if (preg_match($tamilPattern, $message)) {
            return 'ta';
        }

        return 'en';
    }

    /**
     * Get language instruction for OpenAI
     */
    protected function getLanguageInstruction(string $language): string
    {
        return match ($language) {
            'si' => 'Please respond in Sinhala language.',
            'ta' => 'Please respond in Tamil language.',
            default => 'Please respond in English language.',
        };
    }

    /**
     * Call OpenAI API
     */
    protected function callOpenAI(array $messages): string
    {
        $response = OpenAI::chat()->create([
            'model' => 'gpt-4',
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 1000,
        ]);

        return $response->choices[0]->message->content;
    }

    /**
     * Get cache key for message
     */
    protected function getCacheKey(string $message): string
    {
        return 'chatbot:' . md5(strtolower(trim($message)));
    }

    /**
     * Get fallback response when API fails
     */
    protected function getFallbackResponse(): string
    {
        return "I apologize, but I'm experiencing technical difficulties right now. Please try again later or contact our support team for immediate assistance. You can reach us at support@tourism.lk or call +94 11 234 5678.";
    }

    /**
     * Get package recommendations based on conversation
     */
    public function getPackageRecommendations(array $preferences = []): array
    {
        try {
            $query = Package::query()
                ->where('is_active', true)
                ->where('status', 'approved');

            // Apply preferences
            if (!empty($preferences['destination_id'])) {
                $query->where('destination_id', $preferences['destination_id']);
            }

            if (!empty($preferences['min_price'])) {
                $query->where('price', '>=', $preferences['min_price']);
            }

            if (!empty($preferences['max_price'])) {
                $query->where('price', '<=', $preferences['max_price']);
            }

            if (!empty($preferences['duration'])) {
                $query->where('duration_days', $preferences['duration']);
            }

            if (!empty($preferences['category_id'])) {
                $query->where('category_id', $preferences['category_id']);
            }

            $packages = $query->limit(5)->get();

            return $packages->map(function ($package) {
                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'description' => Str::limit($package->description, 150),
                    'price' => $package->price,
                    'duration' => $package->duration_days,
                    'destination' => $package->destination->name ?? null,
                    'image' => $package->images->first()->url ?? null,
                ];
            })->toArray();

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error getting package recommendations', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Check package availability
     */
    public function checkPackageAvailability(int $packageId, string $date): array
    {
        try {
            $package = Package::findOrFail($packageId);
            $availabilityService = app(AvailabilityService::class);
            
            $isAvailable = $availabilityService->checkAvailability(
                $packageId,
                \Carbon\Carbon::parse($date),
                1 // Default to 1 traveler
            );

            return [
                'available' => $isAvailable,
                'package' => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => $package->price,
                ],
                'date' => $date,
            ];

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error checking availability', [
                'error' => $e->getMessage(),
            ]);
            return [
                'available' => false,
                'error' => 'Unable to check availability',
            ];
        }
    }

    /**
     * Calculate price for package
     */
    public function calculatePackagePrice(int $packageId, int $travelers = 1, array $addons = []): array
    {
        try {
            $package = Package::findOrFail($packageId);
            $pricingService = app(PricingService::class);

            $price = $pricingService->calculatePrice(
                $package,
                $travelers,
                \Carbon\Carbon::now(),
                $addons
            );

            return [
                'base_price' => $package->price,
                'total_price' => $price['total'],
                'per_person' => $price['per_person'],
                'discounts' => $price['discounts'] ?? [],
                'travelers' => $travelers,
            ];

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error calculating price', [
                'error' => $e->getMessage(),
            ]);
            return [
                'error' => 'Unable to calculate price',
            ];
        }
    }

    /**
     * Generate itinerary suggestions
     */
    public function generateItinerary(array $preferences): string
    {
        try {
            $messages = [
                ['role' => 'system', 'content' => $this->systemPrompt],
                ['role' => 'user', 'content' => $this->buildItineraryPrompt($preferences)],
            ];

            $response = $this->callOpenAI($messages);
            return $response;

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error generating itinerary', [
                'error' => $e->getMessage(),
            ]);
            return $this->getFallbackResponse();
        }
    }

    /**
     * Build itinerary prompt
     */
    protected function buildItineraryPrompt(array $preferences): string
    {
        $prompt = "Please create a detailed travel itinerary for Sri Lanka with the following preferences:\n\n";

        if (!empty($preferences['duration'])) {
            $prompt .= "- Duration: {$preferences['duration']} days\n";
        }

        if (!empty($preferences['destinations'])) {
            $prompt .= "- Destinations: " . implode(', ', $preferences['destinations']) . "\n";
        }

        if (!empty($preferences['interests'])) {
            $prompt .= "- Interests: " . implode(', ', $preferences['interests']) . "\n";
        }

        if (!empty($preferences['budget'])) {
            $prompt .= "- Budget: {$preferences['budget']}\n";
        }

        if (!empty($preferences['language'])) {
            $prompt .= "\nPlease respond in {$preferences['language']} language.";
        }

        return $prompt;
    }

    /**
     * Get weather information for destination
     */
    public function getWeatherInfo(string $destination): array
    {
        // This would integrate with a weather API
        // For now, return general information
        $weatherInfo = [
            'Colombo' => [
                'temperature' => '28-32°C',
                'condition' => 'Tropical',
                'best_time' => 'December to March',
                'description' => 'Warm and humid year-round with monsoon seasons from May to September and October to January.',
            ],
            'Kandy' => [
                'temperature' => '20-25°C',
                'condition' => 'Mild',
                'best_time' => 'December to April',
                'description' => 'Cooler than coastal areas, pleasant climate year-round.',
            ],
            'Nuwara Eliya' => [
                'temperature' => '15-20°C',
                'condition' => 'Cool',
                'best_time' => 'March to May',
                'description' => 'Coolest area in Sri Lanka, often called "Little England".',
            ],
        ];

        return $weatherInfo[$destination] ?? [
            'temperature' => '25-30°C',
            'condition' => 'Tropical',
            'best_time' => 'December to April',
            'description' => 'Tropical climate with warm temperatures year-round.',
        ];
    }

    /**
     * Get cultural tips and local customs
     */
    public function getCulturalTips(string $destination): string
    {
        try {
            $messages = [
                ['role' => 'system', 'content' => $this->systemPrompt],
                ['role' => 'user', 'content' => "Provide cultural tips and local customs for tourists visiting {$destination}, Sri Lanka. Include etiquette, dress codes, and important cultural considerations."],
            ];

            return $this->callOpenAI($messages);

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error getting cultural tips', [
                'error' => $e->getMessage(),
            ]);
            return $this->getFallbackResponse();
        }
    }

    /**
     * Determine if human handoff is needed
     */
    public function shouldHandoffToHuman(string $message): bool
    {
        $handoffKeywords = [
            'complaint',
            'refund',
            'cancel booking',
            'payment issue',
            'emergency',
            'speak to human',
            'talk to agent',
            'manager',
            'support ticket',
            'billing problem',
        ];

        $lowerMessage = strtolower($message);

        foreach ($handoffKeywords as $keyword) {
            if (str_contains($lowerMessage, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate pre-booking checklist
     */
    public function generatePreBookingChecklist(int $packageId): array
    {
        try {
            $package = Package::findOrFail($packageId);

            $checklist = [
                'documents' => [
                    'Valid passport (if international)',
                    'Visa requirements (if applicable)',
                    'Travel insurance',
                    'Identification documents',
                ],
                'preparation' => [
                    'Check weather conditions for travel dates',
                    'Pack appropriate clothing',
                    'Arrange transportation to departure point',
                    'Inform bank of travel plans',
                    'Exchange currency if needed',
                ],
                'health' => [
                    'Check vaccination requirements',
                    'Pack necessary medications',
                    'Consider travel health insurance',
                ],
                'booking' => [
                    'Review package inclusions and exclusions',
                    'Confirm travel dates',
                    'Check cancellation policy',
                    'Verify payment methods accepted',
                ],
            ];

            return $checklist;

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error generating checklist', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Generate post-booking travel tips
     */
    public function generatePostBookingTips(int $packageId): string
    {
        try {
            $package = Package::findOrFail($packageId);
            $destination = $package->destination->name ?? 'Sri Lanka';

            $messages = [
                ['role' => 'system', 'content' => $this->systemPrompt],
                ['role' => 'user', 'content' => "Provide helpful travel tips for someone who has booked a trip to {$destination}. Include packing tips, local customs, safety advice, and recommendations for making the most of their trip."],
            ];

            return $this->callOpenAI($messages);

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error generating post-booking tips', [
                'error' => $e->getMessage(),
            ]);
            return $this->getFallbackResponse();
        }
    }

    /**
     * Stream response for real-time chat
     */
    public function streamResponse(string $message, ?ChatConversation $conversation = null): \Generator
    {
        try {
            $this->conversation = $conversation;
            $detectedLanguage = $this->detectLanguage($message);
            $messages = $this->buildMessages($message, $detectedLanguage);

            $stream = OpenAI::chat()->createStreamed([
                'model' => 'gpt-4',
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => 1000,
            ]);

            foreach ($stream as $response) {
                if (isset($response->choices[0]->delta->content)) {
                    yield $response->choices[0]->delta->content;
                }
            }

        } catch (\Exception $e) {
            Log::error('AI Chatbot: Error streaming response', [
                'error' => $e->getMessage(),
            ]);
            yield $this->getFallbackResponse();
        }
    }
}
