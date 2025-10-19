<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpClient\HttpClient;

class TheJournalApiService
{
    public const BASE_API_URL = 'https://api.thejournal.ie';

    private string $environment;

    public function __construct(
        private ParameterBagInterface $params,
        private string $apiUser = 'user',
        private string $apiPass = 'pass',
    )
    {
        $this->environment = (string) $this->params->get('kernel.environment');
    }

    public function getRiver(string $site = 'thejournal'): ?array
    {
        $body = $this->request('GET', "/v3/sample/river/{$site}");
        if ($body === null) {
            return null;
        }

        $data = json_decode($body, true);

        return $data['response']['articles'] ?? [];
    }

    public function getTag(string $tag): ?array
    {
        $body = $this->request('GET', "/v3/sample/tag/{$tag}");
        if ($body === null) {
            return null;
        }

        $data = json_decode($body, true);

        return $data['response']['articles'] ?? [];
    }

    public function getArticle(int $id): ?array
    {
        $body = $this->request('GET', "/v3/article/{$id}");
        if ($body === null) {
            return null;
        }

        $data = json_decode($body, true);

        $pageItems = $data['response']['page_items'] ?? [];

        return $pageItems[0] ?? null;
    }

    public function getPopularTags(bool $live): array
    {
        return $live ? $this->fetchLivePopularTags() : $this->fetchHardcodedPopularTags();
    }

    public function request(string $method, string $uri, array $options = []): ?string
    {
        // Avoid real HTTP calls during tests
        if ($this->environment === 'test') {
            return null;
        }

        [$user, $pass] = $this->getApiAuth();

        // Ensure basic auth is provided unless explicitly overridden
        $options['auth_basic'] = $options['auth_basic'] ?? sprintf('%s:%s', $user, $pass);

        $client = HttpClient::create();
        $url = $this->buildApiUrl($uri);

        $attempt = 0;
        $maxAttempts = 1; // retry once after initial on 429

        while ($attempt <= $maxAttempts) {
            try {
                $response = $client->request($method, $url, $options);
                $status = $response->getStatusCode();

                if ($status === 429 && $attempt < $maxAttempts) {
                    $attempt++;
                    error_log(sprintf('[Retry %d] 429 received for %s %s; retrying after 5s', $attempt, strtoupper($method), $url));
                    sleep(5);
                    continue;
                }

                if ($status >= 400) {
                    error_log(sprintf('%s %s failed with status %d', strtoupper($method), $url, $status));
                    return null;
                }

                return $response->getContent(false);
            } catch (\Throwable $e) {
                error_log(sprintf('%s %s failed: %s', strtoupper($method), $url, $e->getMessage()));
                return null;
            }
        }

        return null;
    }

    private function fetchLivePopularTags(): array
    {
        $responseBody = $this->request('GET', '/v3/sample/popular-tags');

        if ($responseBody === null) {
            return $this->fetchHardcodedPopularTags();
        }

        $data = json_decode($responseBody, true);

        return $data['response']['tags'] ?? [];
    }

    private function buildApiUrl(string $path): string
    {
        return rtrim(self::BASE_API_URL, '/') . '/' . ltrim($path, '/');
    }

    private function getApiAuth(): array
    {
        return [$this->apiUser, $this->apiPass];
    }

    private function fetchHardcodedPopularTags(): array
    {
        $tagsConfig = [
            'aras25' => 'aras25',
            'dail-eireann' => 'Dáil Éireann',
            'donald-trump' => 'Donald Trump',
            'palestine-action' => 'Palestine Action',
        ];

        $tags = [];
        foreach ($tagsConfig as $tagSlug => $tagName) {
            $tags[] = [
                'name' => $tagName,
                'slug' => $tagSlug,
                'description' => '',
                'count' => '0',
            ];
        }

        return $tags;
    }
}
