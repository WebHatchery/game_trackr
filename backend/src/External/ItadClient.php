<?php

declare(strict_types=1);

namespace App\External;

use App\Core\Env;
use RuntimeException;

final class ItadClient implements ItadClientInterface
{
    private const BASE = 'https://api.isthereanydeal.com';

    /** ITAD shop names → our store enum. Everything else is ignored. */
    private const SHOP_STORES = [
        'steam' => 'steam',
        'greenmangaming' => 'gmg',
        'green man gaming' => 'gmg',
        'fanatical' => 'fanatical',
    ];

    public static function mapShopName(string $shopName): ?string
    {
        return self::SHOP_STORES[strtolower(trim($shopName))] ?? null;
    }

    public function resolveItadId(?string $steamAppId, string $title): ?string
    {
        if ($steamAppId !== null && $steamAppId !== '') {
            $response = $this->get('/games/lookup/v1', ['appid' => $steamAppId]);
            if (($response['found'] ?? false) && isset($response['game']['id'])) {
                return (string) $response['game']['id'];
            }
        }

        $results = $this->get('/games/search/v1', ['title' => $title, 'results' => 1]);
        if (is_array($results) && isset($results[0]['id'])) {
            return (string) $results[0]['id'];
        }

        return null;
    }

    public function fetchPrices(array $itadIds): array
    {
        if ($itadIds === []) {
            return [];
        }

        $response = $this->post(
            '/games/prices/v3',
            ['country' => 'AU', 'deals' => 'false'],
            array_values($itadIds)
        );

        $prices = [];
        foreach (is_array($response) ? $response : [] as $entry) {
            $itadId = (string) ($entry['id'] ?? '');
            foreach ($entry['deals'] ?? [] as $deal) {
                $store = self::mapShopName((string) ($deal['shop']['name'] ?? ''));
                if ($store === null || !isset($deal['price']['amountInt'])) {
                    continue;
                }
                $priceCents = (int) $deal['price']['amountInt'];
                $regularCents = (int) ($deal['regular']['amountInt'] ?? $priceCents);
                $prices[$itadId][] = [
                    'store' => $store,
                    'price_cents' => $priceCents,
                    'regular_price_cents' => $regularCents,
                    'on_sale' => $priceCents < $regularCents,
                    'url' => isset($deal['url']) ? (string) $deal['url'] : null,
                ];
            }
        }

        return $prices;
    }

    private function get(string $path, array $params): array
    {
        return $this->request('GET', $path, $params, null);
    }

    private function post(string $path, array $params, array $body): array
    {
        return $this->request('POST', $path, $params, json_encode($body) ?: '[]');
    }

    private function request(string $method, string $path, array $params, ?string $body): array
    {
        $params['key'] = Env::required('ITAD_API_KEY');
        $url = self::BASE . $path . '?' . http_build_query($params);

        $curl = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $body ?? '';
        }
        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException("ITAD request {$path} failed: {$error}");
        }
        if ($status >= 400) {
            throw new RuntimeException("ITAD HTTP {$status} for {$path}: " . substr((string) $response, 0, 200));
        }

        $decoded = json_decode((string) $response, true);

        return is_array($decoded) ? $decoded : [];
    }
}
