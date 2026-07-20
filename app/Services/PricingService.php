<?php

namespace App\Services;

use App\Models\Package;
use App\Models\PricingRule;
use Carbon\Carbon;

class PricingService
{
    /**
     * Calculate pricing for a package with all applicable rules.
     */
    public function calculatePrice(Package $package, Carbon $bookingDate, int $travelersCount = 1): array
    {
        $basePrice = $package->display_price;
        $discountAmount = 0;
        $surchargeAmount = 0;
        $appliedRules = [];

        // Get applicable pricing rules
        $rules = $this->getApplicableRules($package, $bookingDate, $travelersCount);

        foreach ($rules as $rule) {
            $result = $this->applyRule($rule, $basePrice, $travelersCount);
            
            if ($result['discount'] > 0) {
                $discountAmount += $result['discount'];
                $appliedRules[] = [
                    'rule' => $rule->name,
                    'type' => 'discount',
                    'amount' => $result['discount'],
                    'percentage' => $rule->discount_percentage,
                ];
            }
            
            if ($result['surcharge'] > 0) {
                $surchargeAmount += $result['surcharge'];
                $appliedRules[] = [
                    'rule' => $rule->name,
                    'type' => 'surcharge',
                    'amount' => $result['surcharge'],
                    'percentage' => $rule->surcharge_percentage,
                ];
            }
        }

        // Calculate group discount if not already applied
        if (!$this->hasRuleType($rules, 'group')) {
            $groupDiscount = $this->calculateGroupDiscount($travelersCount, $basePrice);
            if ($groupDiscount > 0) {
                $discountAmount += $groupDiscount;
                $appliedRules[] = [
                    'rule' => 'Group Discount',
                    'type' => 'discount',
                    'amount' => $groupDiscount,
                    'percentage' => $travelersCount >= 10 ? 10 : 5,
                ];
            }
        }

        // Calculate early bird discount if not already applied
        if (!$this->hasRuleType($rules, 'early_bird')) {
            $earlyBirdDiscount = $this->calculateEarlyBirdDiscount($bookingDate, $basePrice);
            if ($earlyBirdDiscount > 0) {
                $discountAmount += $earlyBirdDiscount;
                $appliedRules[] = [
                    'rule' => 'Early Bird Discount',
                    'type' => 'discount',
                    'amount' => $earlyBirdDiscount,
                    'percentage' => 15,
                ];
            }
        }

        // Calculate last minute discount if not already applied
        if (!$this->hasRuleType($rules, 'last_minute')) {
            $lastMinuteDiscount = $this->calculateLastMinuteDiscount($bookingDate, $basePrice);
            if ($lastMinuteDiscount > 0) {
                $discountAmount += $lastMinuteDiscount;
                $appliedRules[] = [
                    'rule' => 'Last Minute Discount',
                    'type' => 'discount',
                    'amount' => $lastMinuteDiscount,
                    'percentage' => 10,
                ];
            }
        }

        // Calculate seasonal surcharge if not already applied
        if (!$this->hasRuleType($rules, 'seasonal')) {
            $seasonalSurcharge = $this->calculateSeasonalSurcharge($bookingDate, $basePrice);
            if ($seasonalSurcharge > 0) {
                $surchargeAmount += $seasonalSurcharge;
                $appliedRules[] = [
                    'rule' => 'Peak Season Surcharge',
                    'type' => 'surcharge',
                    'amount' => $seasonalSurcharge,
                    'percentage' => 20,
                ];
            }
        }

        // Calculate totals
        $subtotal = $basePrice * $travelersCount;
        $totalDiscount = $discountAmount * $travelersCount;
        $totalSurcharge = $surchargeAmount * $travelersCount;
        $taxAmount = $this->calculateTax($subtotal - $totalDiscount + $totalSurcharge);
        $serviceFee = $this->calculateServiceFee($subtotal - $totalDiscount + $totalSurcharge);
        $totalAmount = $subtotal - $totalDiscount + $totalSurcharge + $taxAmount + $serviceFee;

        return [
            'base_price' => $basePrice,
            'subtotal' => $subtotal,
            'discount_amount' => $totalDiscount,
            'surcharge_amount' => $totalSurcharge,
            'tax_amount' => $taxAmount,
            'service_fee' => $serviceFee,
            'total_amount' => $totalAmount,
            'applied_rules' => $appliedRules,
            'per_person_total' => $totalAmount / $travelersCount,
        ];
    }

    /**
     * Get applicable pricing rules for the given context.
     */
    protected function getApplicableRules(Package $package, Carbon $bookingDate, int $travelersCount): \Illuminate\Database\Eloquent\Collection
    {
        return PricingRule::active()
            ->forPackage($package->id)
            ->forDate($bookingDate)
            ->orderedByPriority()
            ->get()
            ->filter(function ($rule) use ($bookingDate, $travelersCount) {
                // Check days before constraint
                if ($rule->min_days_before || $rule->max_days_before) {
                    $daysBefore = now()->diffInDays($bookingDate, false);
                    
                    if ($rule->min_days_before && $daysBefore < $rule->min_days_before) {
                        return false;
                    }
                    
                    if ($rule->max_days_before && $daysBefore > $rule->max_days_before) {
                        return false;
                    }
                }

                // Check travelers constraint
                if ($rule->min_travelers || $rule->max_travelers) {
                    if ($rule->min_travelers && $travelersCount < $rule->min_travelers) {
                        return false;
                    }
                    
                    if ($rule->max_travelers && $travelersCount > $rule->max_travelers) {
                        return false;
                    }
                }

                return true;
            });
    }

    /**
     * Apply a single pricing rule.
     */
    protected function applyRule(PricingRule $rule, float $basePrice, int $travelersCount): array
    {
        $discount = 0;
        $surcharge = 0;

        if ($rule->discount_percentage) {
            $discount = ($basePrice * $rule->discount_percentage / 100);
        }

        if ($rule->surcharge_percentage) {
            $surcharge = ($basePrice * $rule->surcharge_percentage / 100);
        }

        return [
            'discount' => $discount,
            'surcharge' => $surcharge,
        ];
    }

    /**
     * Calculate group discount.
     * 5+ travelers = 5% off
     * 10+ travelers = 10% off
     */
    protected function calculateGroupDiscount(int $travelersCount, float $basePrice): float
    {
        if ($travelersCount >= 10) {
            return $basePrice * 0.10; // 10% discount
        } elseif ($travelersCount >= 5) {
            return $basePrice * 0.05; // 5% discount
        }

        return 0;
    }

    /**
     * Calculate early bird discount.
     * Book 30+ days before = 15% off
     */
    protected function calculateEarlyBirdDiscount(Carbon $bookingDate, float $basePrice): float
    {
        $daysBefore = now()->diffInDays($bookingDate, false);
        
        if ($daysBefore >= 30) {
            return $basePrice * 0.15; // 15% discount
        }

        return 0;
    }

    /**
     * Calculate last minute discount.
     * Within 7 days = 10% off
     */
    protected function calculateLastMinuteDiscount(Carbon $bookingDate, float $basePrice): float
    {
        $daysBefore = now()->diffInDays($bookingDate, false);
        
        if ($daysBefore >= 0 && $daysBefore <= 7) {
            return $basePrice * 0.10; // 10% discount
        }

        return 0;
    }

    /**
     * Calculate seasonal surcharge.
     * Peak season (December-January, June-August) = 20% surcharge
     */
    protected function calculateSeasonalSurcharge(Carbon $bookingDate, float $basePrice): float
    {
        $month = $bookingDate->month;
        
        // Peak season: December (12), January (1), June (6), July (7), August (8)
        if (in_array($month, [12, 1, 6, 7, 8])) {
            return $basePrice * 0.20; // 20% surcharge
        }

        return 0;
    }

    /**
     * Calculate tax (assuming 10% tax rate).
     */
    protected function calculateTax(float $amount): float
    {
        return $amount * 0.10;
    }

    /**
     * Calculate service fee (assuming 5% service fee).
     */
    protected function calculateServiceFee(float $amount): float
    {
        return $amount * 0.05;
    }

    /**
     * Check if rules contain a specific type.
     */
    protected function hasRuleType(\Illuminate\Database\Eloquent\Collection $rules, string $type): bool
    {
        return $rules->contains('rule_type', $type);
    }

    /**
     * Get pricing preview for multiple dates.
     */
    public function getPricingPreview(Package $package, Carbon $startDate, Carbon $endDate, int $travelersCount = 1): array
    {
        $preview = [];
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            $preview[$currentDate->format('Y-m-d')] = $this->calculatePrice($package, $currentDate, $travelersCount);
            $currentDate->addDay();
        }

        return $preview;
    }
}
