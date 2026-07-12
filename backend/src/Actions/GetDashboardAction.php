<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FuzzyDate;
use App\Models\Money;
use App\Repositories\GameRepository;
use App\Repositories\PriceSyncRepository;
use App\Repositories\ReleaseRepository;
use App\Repositories\WishlistRepository;
use App\Services\ReleaseWindows;

final class GetDashboardAction
{
    public function __construct(
        private readonly ReleaseRepository $releases,
        private readonly GameRepository $games,
        private readonly WishlistRepository $wishlist,
        private readonly PriceSyncRepository $prices,
        private readonly ReleaseWindows $windows
    ) {
    }

    /**
     * Sections are scoped to the user's wishlist when authenticated with a
     * non-empty wishlist; otherwise they are global (a fresh account seeing an
     * empty dashboard everywhere would be useless).
     */
    public function execute(?int $userId): array
    {
        $scopeIds = [];
        $scope = 'global';

        if ($userId !== null) {
            $scopeIds = $this->wishlist->gameIdsForUser($userId);
            if ($scopeIds !== []) {
                $scope = 'wishlist';
            }
        }

        [$weekFrom, $weekTo] = $this->windows->comingWeek();
        [$monthFrom, $monthTo] = $this->windows->comingMonth();
        [$releasedFrom, $releasedTo] = $this->windows->justReleased();

        $week = $this->games->hydrateSummaries($this->releases->releasedBetween($weekFrom, $weekTo, $scopeIds));
        $month = $this->games->hydrateSummaries($this->releases->releasedBetween($monthFrom, $monthTo, $scopeIds));
        $justReleased = $this->games->hydrateSummaries(
            $this->releases->releasedBetween($releasedFrom, $releasedTo, $scopeIds, 'DESC')
        );

        $changes = [];
        foreach ($this->releases->dateChangesSince($this->windows->dateChangedSince(), $scopeIds) as $entry) {
            [$game] = $this->games->hydrateSummaries([$entry['game']]);
            $change = $entry['change'];
            $changes[] = [
                'game' => $game,
                'old_date' => $change['old_date'],
                'old_date_display' => FuzzyDate::display($change['old_date'], $change['old_precision']),
                'new_date' => $change['new_date'],
                'new_date_display' => FuzzyDate::display($change['new_date'], $change['new_precision']),
                'detected_at' => $change['detected_at'],
            ];
        }

        // Deals are always global — a bargain is a bargain.
        $deals = [];
        foreach ($this->prices->currentDeals() as $deal) {
            [$game] = $this->games->hydrateSummaries([$deal['game']]);
            $deals[] = [
                'game' => $game,
                'price_cents' => $deal['price_cents'],
                'price_formatted' => Money::format($deal['price_cents']),
                'regular_price_cents' => $deal['regular_price_cents'],
                'regular_price_formatted' => Money::format($deal['regular_price_cents']),
                'cut_percent' => $deal['cut_percent'],
            ];
        }

        return [
            'scope' => $scope,
            'coming_week' => $week,
            'coming_month' => $month,
            'just_released' => $justReleased,
            'date_changed' => $changes,
            'deals' => $deals,
            'counts' => [
                'coming_week' => count($week),
                'coming_month' => count($month),
                'just_released' => count($justReleased),
                'date_changed' => count($changes),
            ],
        ];
    }
}
