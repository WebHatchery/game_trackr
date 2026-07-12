<?php

declare(strict_types=1);

namespace App\Actions;

use App\Repositories\AlertRepository;

final class AlertAction
{
    public function __construct(private readonly AlertRepository $alerts)
    {
    }

    public function list(int $userId): array
    {
        $items = $this->alerts->forUser($userId);
        $unseen = 0;
        foreach ($items as $item) {
            if ($item['seen_at'] === null) {
                $unseen++;
            }
        }

        return ['items' => $items, 'unseen' => $unseen];
    }

    public function markSeen(int $userId, int $alertId): bool
    {
        return $this->alerts->markSeen($alertId, $userId);
    }
}
