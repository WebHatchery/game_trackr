<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\FuzzyDate;
use App\Models\Money;
use App\Repositories\GameRepository;
use App\Repositories\WishlistRepository;

final class WishlistAction
{
    public const STATUSES = ['interested', 'day_one', 'waiting_for_sale'];
    private const MAX_NOTES_LENGTH = 2000;
    private const MAX_TARGET_PRICE_CENTS = 100000000;

    public function __construct(
        private readonly WishlistRepository $wishlist,
        private readonly GameRepository $games
    ) {
    }

    /**
     * Pure payload validation, unit-testable without a database.
     *
     * @return array{errors: list<string>, data: array{status: string, target_price_cents: ?int, notes: ?string}}
     */
    public static function validate(array $input): array
    {
        $errors = [];

        $status = $input['status'] ?? 'interested';
        if (!is_string($status) || !in_array($status, self::STATUSES, true)) {
            $errors[] = 'status must be one of: ' . implode(', ', self::STATUSES);
            $status = 'interested';
        }

        $targetPrice = $input['target_price_cents'] ?? null;
        if ($targetPrice !== null) {
            if (!is_int($targetPrice) || $targetPrice <= 0 || $targetPrice > self::MAX_TARGET_PRICE_CENTS) {
                $errors[] = 'target_price_cents must be a positive integer number of cents';
                $targetPrice = null;
            }
        }

        $notes = $input['notes'] ?? null;
        if ($notes !== null) {
            if (!is_string($notes)) {
                $errors[] = 'notes must be a string';
                $notes = null;
            } elseif (mb_strlen($notes) > self::MAX_NOTES_LENGTH) {
                $errors[] = 'notes must be at most ' . self::MAX_NOTES_LENGTH . ' characters';
            } elseif (trim($notes) === '') {
                $notes = null;
            }
        }

        return [
            'errors' => $errors,
            'data' => ['status' => $status, 'target_price_cents' => $targetPrice, 'notes' => $notes],
        ];
    }

    public function list(int $userId): array
    {
        $rows = $this->wishlist->itemsForUser($userId);

        $items = [];
        foreach ($rows as $row) {
            $wishlistFields = [
                'wishlist_status' => $row['wishlist_status'],
                'target_price' => $row['target_price_cents'] === null ? null : [
                    'price_cents' => (int) $row['target_price_cents'],
                    'formatted' => Money::format((int) $row['target_price_cents']),
                ],
                'notes' => $row['notes'],
                'added_at' => $row['added_at'],
            ];

            $gameRow = array_diff_key(
                $row,
                array_flip(['wishlist_id', 'wishlist_status', 'target_price_cents', 'notes', 'added_at'])
            );
            [$game] = $this->games->hydrateSummaries([$gameRow]);

            $items[] = array_merge(['game' => $game], $wishlistFields);
        }

        return ['items' => $items, 'total' => count($items)];
    }

    /** @return array{ok: bool, error?: string, code?: int} */
    public function add(int $userId, mixed $gameId, array $input): array
    {
        if (!is_int($gameId) || $gameId <= 0) {
            return ['ok' => false, 'error' => 'game_id must be a positive integer', 'code' => 422];
        }

        if (!$this->games->exists($gameId)) {
            return ['ok' => false, 'error' => 'Game not found', 'code' => 404];
        }

        if ($this->wishlist->find($userId, $gameId) !== null) {
            return ['ok' => false, 'error' => 'Game is already on your wishlist', 'code' => 409];
        }

        $validated = self::validate($input);
        if ($validated['errors'] !== []) {
            return ['ok' => false, 'error' => implode('; ', $validated['errors']), 'code' => 422];
        }

        $data = $validated['data'];
        $this->wishlist->add($userId, $gameId, $data['status'], $data['target_price_cents'], $data['notes']);

        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string, code?: int} */
    public function update(int $userId, int $gameId, array $input): array
    {
        $existing = $this->wishlist->find($userId, $gameId);
        if ($existing === null) {
            return ['ok' => false, 'error' => 'Game is not on your wishlist', 'code' => 404];
        }

        // Merge over the existing row so partial updates work.
        $merged = [
            'status' => $input['status'] ?? $existing['status'],
            'target_price_cents' => array_key_exists('target_price_cents', $input)
                ? $input['target_price_cents']
                : ($existing['target_price_cents'] === null ? null : (int) $existing['target_price_cents']),
            'notes' => array_key_exists('notes', $input) ? $input['notes'] : $existing['notes'],
        ];

        $validated = self::validate($merged);
        if ($validated['errors'] !== []) {
            return ['ok' => false, 'error' => implode('; ', $validated['errors']), 'code' => 422];
        }

        $data = $validated['data'];
        $this->wishlist->update($userId, $gameId, $data['status'], $data['target_price_cents'], $data['notes']);

        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string, code?: int} */
    public function remove(int $userId, int $gameId): array
    {
        if (!$this->wishlist->remove($userId, $gameId)) {
            return ['ok' => false, 'error' => 'Game is not on your wishlist', 'code' => 404];
        }

        return ['ok' => true];
    }
}
