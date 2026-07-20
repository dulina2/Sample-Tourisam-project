<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatRateLimit extends Model
{
    use HasFactory;

    protected $fillable = [
        'identifier',
        'message_count',
        'window_start',
    ];

    protected $casts = [
        'window_start' => 'datetime',
    ];

    public static function checkRateLimit(string $identifier, int $maxMessages = 30, int $windowMinutes = 60): bool
    {
        $rateLimit = self::where('identifier', $identifier)->first();

        if (!$rateLimit) {
            self::create([
                'identifier' => $identifier,
                'message_count' => 1,
                'window_start' => now(),
            ]);
            return true;
        }

        $windowExpired = $rateLimit->window_start->lt(now()->subMinutes($windowMinutes));

        if ($windowExpired) {
            $rateLimit->update([
                'message_count' => 1,
                'window_start' => now(),
            ]);
            return true;
        }

        if ($rateLimit->message_count >= $maxMessages) {
            return false;
        }

        $rateLimit->increment('message_count');
        return true;
    }

    public static function getRemainingMessages(string $identifier, int $maxMessages = 30, int $windowMinutes = 60): int
    {
        $rateLimit = self::where('identifier', $identifier)->first();

        if (!$rateLimit) {
            return $maxMessages;
        }

        $windowExpired = $rateLimit->window_start->lt(now()->subMinutes($windowMinutes));

        if ($windowExpired) {
            return $maxMessages;
        }

        return max(0, $maxMessages - $rateLimit->message_count);
    }

    public static function getResetTime(string $identifier, int $windowMinutes = 60): ?\Illuminate\Support\Carbon
    {
        $rateLimit = self::where('identifier', $identifier)->first();

        if (!$rateLimit) {
            return null;
        }

        return $rateLimit->window_start->addMinutes($windowMinutes);
    }
}
