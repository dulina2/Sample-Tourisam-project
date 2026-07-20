<?php

namespace App\Services;

class NaturalLanguageParser
{
    /**
     * Parse natural language search query into structured filters.
     */
    public function parseQuery(string $query): array
    {
        $filters = [
            'type' => null,
            'location' => null,
            'max_price' => null,
            'min_price' => null,
            'duration' => null,
            'group' => null,
            'mood' => null,
            'interests' => [],
            'amenities' => [],
            'activities' => [],
            'accommodation' => null,
            'meal_plan' => null,
            'keywords' => [],
        ];

        $query = strtolower($query);

        // Extract price information
        if (preg_match('/under\s*\$?(\d+)/i', $query, $matches)) {
            $filters['max_price'] = (float) $matches[1];
        }
        if (preg_match('/below\s*\$?(\d+)/i', $query, $matches)) {
            $filters['max_price'] = (float) $matches[1];
        }
        if (preg_match('/above\s*\$?(\d+)/i', $query, $matches)) {
            $filters['min_price'] = (float) $matches[1];
        }
        if (preg_match('/between\s*\$?(\d+)\s*and\s*\$?(\d+)/i', $query, $matches)) {
            $filters['min_price'] = (float) $matches[1];
            $filters['max_price'] = (float) $matches[2];
        }

        // Extract duration
        if (preg_match('/(\d+)\s*day/i', $query, $matches)) {
            $filters['duration'] = (int) $matches[1];
        }
        if (preg_match('/(\d+)\s*night/i', $query, $matches)) {
            $filters['duration'] = (int) $matches[1];
        }

        // Extract trip type
        if (preg_match('/beach|coastal|seaside|ocean/i', $query)) {
            $filters['type'] = 'beach';
            $filters['activities'][] = 'beach';
        }
        if (preg_match('/mountain|hiking|trek/i', $query)) {
            $filters['type'] = 'adventure';
            $filters['activities'][] = 'hiking';
        }
        if (preg_match('/wildlife|safari|nature/i', $query)) {
            $filters['type'] = 'wildlife';
            $filters['activities'][] = 'wildlife';
        }
        if (preg_match('/cultural|heritage|historical/i', $query)) {
            $filters['type'] = 'cultural';
            $filters['activities'][] = 'culture';
        }
        if (preg_match('/adventure|thrill|extreme/i', $query)) {
            $filters['type'] = 'adventure';
        }

        // Extract group type
        if (preg_match('/family|kid|children/i', $query)) {
            $filters['group'] = 'family';
            $filters['interests'][] = 'kids';
        }
        if (preg_match('/couple|romantic|honeymoon/i', $query)) {
            $filters['group'] = 'couple';
            $filters['mood'] = 'romantic';
        }
        if (preg_match('/solo|single|alone/i', $query)) {
            $filters['group'] = 'solo';
        }
        if (preg_match('/group|team|corporate/i', $query)) {
            $filters['group'] = 'group';
        }

        // Extract mood
        if (preg_match('/romantic|honeymoon|anniversary/i', $query)) {
            $filters['mood'] = 'romantic';
        }
        if (preg_match('/relax|peaceful|quiet|calm/i', $query)) {
            $filters['mood'] = 'relaxing';
        }
        if (preg_match('/exciting|fun|party|vibrant/i', $query)) {
            $filters['mood'] = 'exciting';
        }

        // Extract amenities
        if (preg_match('/spa|wellness|massage/i', $query)) {
            $filters['amenities'][] = 'spa';
        }
        if (preg_match('/pool|swimming/i', $query)) {
            $filters['amenities'][] = 'pool';
        }
        if (preg_match('/gym|fitness|workout/i', $query)) {
            $filters['amenities'][] = 'gym';
        }
        if (preg_match('/wifi|internet/i', $query)) {
            $filters['amenities'][] = 'wifi';
        }
        if (preg_match('/restaurant|dining|fine dining/i', $query)) {
            $filters['amenities'][] = 'restaurant';
        }

        // Extract accommodation type
        if (preg_match('/luxury|5-star|premium/i', $query)) {
            $filters['accommodation'] = 'luxury';
        }
        if (preg_match('/budget|cheap|affordable|economy/i', $query)) {
            $filters['accommodation'] = 'budget';
        }
        if (preg_match('/eco|eco-friendly|sustainable/i', $query)) {
            $filters['accommodation'] = 'eco';
        }

        // Extract meal plan
        if (preg_match('/full board|all meals|all inclusive/i', $query)) {
            $filters['meal_plan'] = 'full_board';
        }
        if (preg_match('/half board|breakfast and dinner/i', $query)) {
            $filters['meal_plan'] = 'half_board';
        }
        if (preg_match('/breakfast only|bed and breakfast/i', $query)) {
            $filters['meal_plan'] = 'breakfast_only';
        }

        // Extract location (Sri Lankan locations)
        $locations = [
            'kandy', 'colombo', 'galle', 'sigiriya', 'dambulla', 'nuwara eliya',
            'ella', 'mirissa', 'unawatuna', 'arugam bay', 'trincomalee', 'jaffna',
            'anuradhapura', 'polonnaruwa', 'yala', 'udawalawe', ' Horton Plains',
            'sinharaja', 'bentota', 'hikkaduwa', 'kalutara', 'negombo'
        ];

        foreach ($locations as $location) {
            if (preg_match('/' . preg_quote($location, '/') . '/i', $query)) {
                $filters['location'] = $location;
                break;
            }
        }

        // Extract remaining keywords
        $stopWords = [
            'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for',
            'with', 'by', 'from', 'as', 'is', 'was', 'are', 'were', 'be', 'been',
            'being', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would',
            'could', 'should', 'may', 'might', 'must', 'shall', 'can', 'under',
            'below', 'above', 'between', 'day', 'days', 'night', 'nights', 'trip',
            'tour', 'vacation', 'holiday', 'package', 'packages', 'looking', 'find',
            'search', 'want', 'need', 'like', 'love', 'prefer', 'best', 'good',
            'great', 'amazing', 'awesome', 'excellent', 'perfect', 'ideal'
        ];

        $words = preg_split('/\s+/', $query);
        foreach ($words as $word) {
            $word = trim($word, ',.!?;:');
            if (!empty($word) && !in_array($word, $stopWords) && !is_numeric($word)) {
                $filters['keywords'][] = $word;
            }
        }

        // Remove duplicates
        $filters['interests'] = array_unique($filters['interests']);
        $filters['amenities'] = array_unique($filters['amenities']);
        $filters['activities'] = array_unique($filters['activities']);
        $filters['keywords'] = array_unique($filters['keywords']);

        return $filters;
    }

    /**
     * Build search query from parsed filters.
     */
    public function buildSearchQuery(array $filters): string
    {
        $queryParts = [];

        if ($filters['location']) {
            $queryParts[] = $filters['location'];
        }

        if ($filters['type']) {
            $queryParts[] = $filters['type'];
        }

        if ($filters['group']) {
            $queryParts[] = $filters['group'];
        }

        if ($filters['mood']) {
            $queryParts[] = $filters['mood'];
        }

        $queryParts = array_merge($queryParts, $filters['keywords']);
        $queryParts = array_merge($queryParts, $filters['activities']);
        $queryParts = array_merge($queryParts, $filters['amenities']);

        return implode(' ', array_filter($queryParts));
    }
}
