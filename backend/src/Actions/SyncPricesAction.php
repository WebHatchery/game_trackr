<?php

declare(strict_types=1);

namespace App\Actions;

use App\External\ItadClientInterface;
use App\Repositories\AlertRepository;
use App\Repositories\PriceSyncRepository;

final class SyncPricesAction
{
    public function __construct(
        private readonly ItadClientInterface $itad,
        private readonly PriceSyncRepository $prices,
        private readonly AlertRepository $alerts
    ) {
    }

    /**
     * Fetch current PC prices for every released, store-linked game; append
     * price history rows; raise deduped price_target alerts where the best
     * new price meets a wishlist target.
     *
     * @return array{games: int, prices: int, alerts: int}
     */
    public function syncAll(): array
    {
        $games = $this->prices->gamesForPriceSync();
        if ($games === []) {
            return ['games' => 0, 'prices' => 0, 'alerts' => 0];
        }

        // Resolve missing ITAD ids (via Steam appid, falling back to title).
        $itadIdToGame = [];
        foreach ($games as &$game) {
            if ($game['itad_id'] === null) {
                $resolved = $this->itad->resolveItadId($game['steam_appid'], $game['title']);
                if ($resolved === null) {
                    continue;
                }
                $this->prices->saveItadId($game['id'], $resolved);
                $game['itad_id'] = $resolved;
            }
            $itadIdToGame[$game['itad_id']] = $game;
        }
        unset($game);

        if ($itadIdToGame === []) {
            return ['games' => 0, 'prices' => 0, 'alerts' => 0];
        }

        $priceRows = 0;
        $alertCount = 0;
        $gamesSynced = 0;

        $allPrices = $this->itad->fetchPrices(array_keys($itadIdToGame));
        foreach ($allPrices as $itadId => $deals) {
            $game = $itadIdToGame[$itadId] ?? null;
            if ($game === null || $deals === []) {
                continue;
            }

            $gamesSynced++;
            $best = null;
            foreach ($deals as $deal) {
                $this->prices->insertPrice(
                    $game['id'],
                    $deal['store'],
                    $deal['price_cents'],
                    $deal['regular_price_cents'],
                    $deal['on_sale']
                );
                $priceRows++;
                if ($best === null || $deal['price_cents'] < $best['price_cents']) {
                    $best = $deal;
                }
            }

            foreach ($this->prices->targetsForGame($game['id']) as $target) {
                if ($best['price_cents'] > $target['target_price_cents']) {
                    continue;
                }
                if ($this->alerts->hasUnseen($target['user_id'], $game['id'], 'price_target')) {
                    continue;
                }
                $this->alerts->insert($target['user_id'], $game['id'], 'price_target', [
                    'price_cents' => $best['price_cents'],
                    'target_price_cents' => $target['target_price_cents'],
                    'store' => $best['store'],
                ]);
                $alertCount++;
            }
        }

        return ['games' => $gamesSynced, 'prices' => $priceRows, 'alerts' => $alertCount];
    }
}
