<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Log;

class ReviewSentimentService
{
    /**
     * Analyze sentiment of a review.
     *
     * @param string $text
     * @return array
     */
    public function analyzeSentiment(string $text): array
    {
        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a sentiment analysis expert. Analyze the sentiment of the given text and provide a JSON response with the following structure:
                        {
                            "sentiment": "positive|neutral|negative",
                            "score": 0.0-1.0,
                            "key_phrases": ["phrase1", "phrase2"],
                            "is_inappropriate": false,
                            "flag_reason": null
                        }
                        
                        - sentiment: overall sentiment (positive, neutral, or negative)
                        - score: confidence score from 0.0 to 1.0 where 1.0 is extremely positive and 0.0 is extremely negative
                        - key_phrases: extract 3-5 key phrases that represent the main points (e.g., "amazing guide", "bad food")
                        - is_inappropriate: true if the review contains hate speech, profanity, or inappropriate content
                        - flag_reason: reason if flagged, null otherwise
                        
                        Respond only with valid JSON.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $text
                    ]
                ],
                'temperature' => 0.3,
                'response_format' => ['type' => 'json_object'],
            ]);

            $result = json_decode($response->choices[0]->message->content, true);

            return [
                'sentiment_label' => $result['sentiment'] ?? 'neutral',
                'sentiment_score' => $result['score'] ?? 0.5,
                'key_phrases' => $result['key_phrases'] ?? [],
                'is_flagged' => $result['is_inappropriate'] ?? false,
                'flag_reason' => $result['flag_reason'] ?? null,
            ];

        } catch (\Exception $e) {
            Log::error('Sentiment analysis failed: ' . $e->getMessage());
            
            // Return default values on failure
            return [
                'sentiment_label' => 'neutral',
                'sentiment_score' => 0.5,
                'key_phrases' => [],
                'is_flagged' => false,
                'flag_reason' => null,
            ];
        }
    }

    /**
     * Generate a summary of all reviews for a package.
     *
     * @param array $reviews
     * @return array
     */
    public function generateReviewSummary(array $reviews): array
    {
        if (empty($reviews)) {
            return [
                'summary' => 'No reviews yet.',
                'positive_percentage' => 0,
                'common_praises' => [],
                'common_complaints' => [],
                'response_suggestion' => null,
            ];
        }

        try {
            $reviewTexts = collect($reviews)->map(function ($review) {
                return "Rating: {$review['rating']}/5, Comment: {$review['comment']}";
            })->implode("\n\n");

            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a review analysis expert. Analyze the given reviews and provide a JSON response with the following structure:
                        {
                            "summary": "A 2-3 sentence summary of what guests think (e.g., \"85% of guests loved the sunset view and amazing service\")",
                            "positive_percentage": 85,
                            "common_praises": ["praise1", "praise2", "praise3"],
                            "common_complaints": ["complaint1", "complaint2"],
                            "response_suggestion": "A suggested response for the vendor to address common feedback"
                        }
                        
                        - summary: concise summary of overall sentiment
                        - positive_percentage: percentage of positive reviews
                        - common_praises: 3-5 most mentioned positive aspects
                        - common_complaints: 3-5 most mentioned negative aspects
                        - response_suggestion: a helpful response suggestion for the vendor
                        
                        Respond only with valid JSON.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $reviewTexts
                    ]
                ],
                'temperature' => 0.5,
                'response_format' => ['type' => 'json_object'],
            ]);

            $result = json_decode($response->choices[0]->message->content, true);

            return [
                'summary' => $result['summary'] ?? 'No summary available.',
                'positive_percentage' => $result['positive_percentage'] ?? 50,
                'common_praises' => $result['common_praises'] ?? [],
                'common_complaints' => $result['common_complaints'] ?? [],
                'response_suggestion' => $result['response_suggestion'] ?? null,
            ];

        } catch (\Exception $e) {
            Log::error('Review summary generation failed: ' . $e->getMessage());
            
            // Calculate basic statistics on failure
            $positiveCount = collect($reviews)->where('sentiment_label', 'positive')->count();
            $totalCount = count($reviews);
            
            return [
                'summary' => 'Review summary unavailable.',
                'positive_percentage' => $totalCount > 0 ? round(($positiveCount / $totalCount) * 100) : 0,
                'common_praises' => [],
                'common_complaints' => [],
                'response_suggestion' => null,
            ];
        }
    }

    /**
     * Generate response suggestions for a specific review.
     *
     * @param string $reviewText
     * @param string $sentiment
     * @return array
     */
    public function generateResponseSuggestions(string $reviewText, string $sentiment): array
    {
        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a customer service expert. Generate 3 professional and empathetic response suggestions for a vendor to reply to a customer review. The review sentiment is: ' . $sentiment . '. 
                        
                        Provide a JSON response with the following structure:
                        {
                            "suggestions": [
                                "Response suggestion 1",
                                "Response suggestion 2",
                                "Response suggestion 3"
                            ]
                        }
                        
                        Each suggestion should be:
                        - Professional and polite
                        - Address the customer by name (use [Customer Name])
                        - Thank them for their feedback
                        - Address specific points mentioned
                        - For negative reviews: offer solutions or express regret
                        - For positive reviews: express gratitude and invite them back
                        
                        Respond only with valid JSON.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $reviewText
                    ]
                ],
                'temperature' => 0.7,
                'response_format' => ['type' => 'json_object'],
            ]);

            $result = json_decode($response->choices[0]->message->content, true);

            return $result['suggestions'] ?? [];

        } catch (\Exception $e) {
            Log::error('Response suggestion generation failed: ' . $e->getMessage());
            
            return [
                'Thank you for your feedback. We appreciate you taking the time to share your experience with us.',
                'We value your review and will use your feedback to improve our services.',
                'Thanks for choosing us! We\'re glad you had the opportunity to experience our package.',
            ];
        }
    }

    /**
     * Extract keywords for word cloud generation.
     *
     * @param array $reviews
     * @param int $limit
     * @return array
     */
    public function extractKeywords(array $reviews, int $limit = 50): array
    {
        if (empty($reviews)) {
            return [];
        }

        try {
            $reviewTexts = collect($reviews)->pluck('comment')->filter()->implode("\n\n");

            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a text analysis expert. Extract the most frequently mentioned keywords and phrases from the reviews. 
                        
                        Provide a JSON response with the following structure:
                        {
                            "keywords": [
                                {"word": "amazing", "count": 15},
                                {"word": "guide", "count": 12},
                                {"word": "food", "count": 8}
                            ]
                        }
                        
                        - word: the keyword or phrase
                        - count: approximate frequency (estimated based on importance)
                        
                        Include both positive and negative keywords. Return up to ' . $limit . ' keywords.
                        Respond only with valid JSON.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $reviewTexts
                    ]
                ],
                'temperature' => 0.3,
                'response_format' => ['type' => 'json_object'],
            ]);

            $result = json_decode($response->choices[0]->message->content, true);

            return $result['keywords'] ?? [];

        } catch (\Exception $e) {
            Log::error('Keyword extraction failed: ' . $e->getMessage());
            
            return [];
        }
    }

    /**
     * Check if content is inappropriate.
     *
     * @param string $text
     * @return array
     */
    public function checkInappropriateContent(string $text): array
    {
        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a content moderation expert. Check if the given text contains inappropriate content such as:
                        - Hate speech or discrimination
                        - Profanity or offensive language
                        - Personal attacks or harassment
                        - Spam or malicious content
                        
                        Provide a JSON response with the following structure:
                        {
                            "is_inappropriate": false,
                            "reason": null,
                            "category": null
                        }
                        
                        - is_inappropriate: true if content is inappropriate
                        - reason: explanation of why it was flagged
                        - category: category of inappropriate content (hate_speech, profanity, harassment, spam, other)
                        
                        Respond only with valid JSON.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $text
                    ]
                ],
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
            ]);

            $result = json_decode($response->choices[0]->message->content, true);

            return [
                'is_flagged' => $result['is_inappropriate'] ?? false,
                'flag_reason' => $result['reason'] ?? null,
                'flag_category' => $result['category'] ?? null,
            ];

        } catch (\Exception $e) {
            Log::error('Content moderation check failed: ' . $e->getMessage());
            
            return [
                'is_flagged' => false,
                'flag_reason' => null,
                'flag_category' => null,
            ];
        }
    }
}
