<?php

namespace App\Domain\Sales;

use App\Enums\RevenueBand;

/**
 * Revenue band and prioritization score for a lead. Pure rules, no Eloquent:
 * the Prospect model only applies them on save.
 */
final class LeadQualification
{
    /** R$75.000,00 */
    public const FULL_SERVICE_THRESHOLD_CENTS = 7_500_000;

    /** R$15.000,00 */
    public const RETAINER_THRESHOLD_CENTS = 1_500_000;

    /** R$4.000,00 */
    public const ENTRY_THRESHOLD_CENTS = 400_000;

    /**
     * Revenue band used to route the offer:
     * full service >= R$75k, retainer >= R$15k, 697 >= R$4k, nurture below.
     */
    public static function bandForCents(?int $revenueCents): RevenueBand
    {
        if ($revenueCents === null || $revenueCents <= 0) {
            return RevenueBand::Unknown;
        }

        return match (true) {
            $revenueCents >= self::FULL_SERVICE_THRESHOLD_CENTS => RevenueBand::FullService,
            $revenueCents >= self::RETAINER_THRESHOLD_CENTS => RevenueBand::Retainer,
            $revenueCents >= self::ENTRY_THRESHOLD_CENTS => RevenueBand::Entry,
            default => RevenueBand::Nurture,
        };
    }

    /**
     * Prioritization score, 0–100. It is a queue order, not a gate: a low score
     * never blocks a human from qualifying the prospect.
     */
    public static function scoreFor(
        ?int $revenueCents,
        ?int $ticketCents,
        ?int $sessionsMonthly,
        ?float $adminHoursDay,
    ): int {
        $score = 0;

        $revenue = (int) ($revenueCents ?? 0);
        $score += match (true) {
            $revenue >= self::FULL_SERVICE_THRESHOLD_CENTS => 40,
            $revenue >= 2_000_000 => 35,   // R$20k
            $revenue >= self::RETAINER_THRESHOLD_CENTS => 30,
            $revenue >= 1_000_000 => 20,   // R$10k
            $revenue >= self::ENTRY_THRESHOLD_CENTS => 10,
            default => 0,
        };

        $ticket = (int) ($ticketCents ?? 0);
        $score += match (true) {
            $ticket >= 300_000 => 25,      // R$3k
            $ticket >= 150_000 => 20,      // R$1.5k
            $ticket >= 100_000 => 15,      // R$1k
            $ticket >= 50_000 => 10,       // R$500
            default => 5,
        };

        $sessions = (int) ($sessionsMonthly ?? 0);
        $score += match (true) {
            $sessions >= 20 => 20,
            $sessions >= 15 => 16,
            $sessions >= 10 => 12,
            $sessions >= 5 => 8,
            default => 4,
        };

        $hours = (float) ($adminHoursDay ?? 0);
        $score += match (true) {
            $hours >= 4 => 15,
            $hours >= 2 => 10,
            $hours >= 1 => 5,
            default => 0,
        };

        return max(0, min(100, $score));
    }
}
