<?php

declare(strict_types=1);

namespace App\External;

use App\Core\Env;
use RuntimeException;

final class IgdbClient implements IgdbClientInterface
{
    private const GAME_FIELDS = 'fields name, summary, hypes, first_release_date, '
        . 'release_dates.date, release_dates.category, cover.image_id, genres.name, '
        . 'platforms.name, involved_companies.company.name, involved_companies.developer, '
        . 'involved_companies.publisher;';

    private ?string $token = null;

    public function __construct(private readonly string $tokenCachePath)
    {
    }

    public function searchGames(string $query, int $limit = 10): array
    {
        $escaped = str_replace('"', '', $query);
        $limit = max(1, min(25, $limit));

        return $this->request('games', "search \"{$escaped}\"; " . self::GAME_FIELDS . " limit {$limit};");
    }

    public function fetchGamesByIgdbIds(array $igdbIds): array
    {
        if ($igdbIds === []) {
            return [];
        }

        $ids = implode(',', array_map('intval', $igdbIds));

        return $this->request(
            'games',
            self::GAME_FIELDS . " where id = ({$ids}); limit " . count($igdbIds) . ';'
        );
    }

    private function request(string $endpoint, string $body): array
    {
        $response = $this->httpPost(
            'https://api.igdb.com/v4/' . $endpoint,
            $body,
            [
                'Client-ID: ' . Env::required('IGDB_CLIENT_ID'),
                'Authorization: Bearer ' . $this->accessToken(),
                'Accept: application/json',
            ]
        );

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Unexpected IGDB response: ' . substr($response, 0, 200));
        }

        return $decoded;
    }

    private function accessToken(): string
    {
        if ($this->token !== null) {
            return $this->token;
        }

        if (file_exists($this->tokenCachePath)) {
            $cached = json_decode((string) file_get_contents($this->tokenCachePath), true);
            if (is_array($cached) && ($cached['expires_at'] ?? 0) > time() + 60) {
                $this->token = (string) $cached['access_token'];
                return $this->token;
            }
        }

        $response = $this->httpPost(
            'https://id.twitch.tv/oauth2/token?' . http_build_query([
                'client_id' => Env::required('IGDB_CLIENT_ID'),
                'client_secret' => Env::required('IGDB_CLIENT_SECRET'),
                'grant_type' => 'client_credentials',
            ]),
            '',
            []
        );

        $decoded = json_decode($response, true);
        if (!is_array($decoded) || !isset($decoded['access_token'])) {
            throw new RuntimeException('Twitch OAuth failed: ' . substr($response, 0, 200));
        }

        $this->token = (string) $decoded['access_token'];
        @mkdir(dirname($this->tokenCachePath), 0775, true);
        file_put_contents($this->tokenCachePath, json_encode([
            'access_token' => $this->token,
            'expires_at' => time() + (int) ($decoded['expires_in'] ?? 3600),
        ]));

        return $this->token;
    }

    private function httpPost(string $url, string $body, array $headers): string
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);

        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException("HTTP request to {$url} failed: {$error}");
        }

        if ($status >= 400) {
            throw new RuntimeException("HTTP {$status} from {$url}: " . substr((string) $response, 0, 200));
        }

        return (string) $response;
    }
}
