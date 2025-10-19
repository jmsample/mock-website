<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpClient\HttpClient;

final class SampleController extends AbstractController
{
    public const POPULAR_TAGS_LIVE = false;

    #[Route('/', name: 'web_home', methods: ['GET'])]
    public function home(): Response
    {
        [$user, $pass] = $this->getApiAuth();

        $responseBody = $this->httpRequest('GET', '/v3/sample/river/thejournal', [
            'auth_basic' => sprintf('%s:%s', $user, $pass),
        ]);
        $posts = [];

        if ($responseBody !== null) {
            $data = json_decode($responseBody, true);
            $posts = $data['response']['articles'] ?? [];
        }

        $tags = $this->fetchPopularTags();

        return $this->render('sample/home.html.twig', [
            'posts' => $posts,
            'tags' => $tags,
            'error' => $responseBody === null,
        ]);
    }

    #[Route('/sample/tag/{tag}', name: 'web_tag', methods: ['GET'])]
    public function tag(string $tag): Response
    {
        [$user, $pass] = $this->getApiAuth();

        $responseBody = $this->httpRequest('GET', "/v3/sample/tag/{$tag}", [
            'auth_basic' => sprintf('%s:%s', $user, $pass),
        ]);
        $posts = [];

        $tagTitle = $tag;
        if ($responseBody !== null) {
            $data = json_decode($responseBody, true);
            $posts = $data['response']['articles'] ?? [];

            if (!empty($posts[0]['tags'])) {
                foreach ($posts[0]['tags'] as $t) {
                    if (($t['slug'] ?? null) === $tag) {
                        $tagTitle = $t['name'] ?? $tagTitle;
                    }
                }
            }
        }

        $tags = $this->fetchPopularTags();

        return $this->render('sample/tag.html.twig', [
            'posts' => $posts,
            'tags' => $tags,
            'tagTitle' => $tagTitle,
            'error' => $responseBody === null,
        ]);
    }

    #[Route('/sample/{id}', name: 'web_article', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function article(int $id): Response
    {
        [$user, $pass] = $this->getApiAuth();

        $responseBody = $this->httpRequest('GET', "/v3/article/{$id}", [
            'auth_basic' => sprintf('%s:%s', $user, $pass),
        ]);
        $post = null;

        if ($responseBody !== null) {
            $data = json_decode($responseBody, true);
            $pageItems = $data['response']['page_items'] ?? [];
            $post = $pageItems[0] ?? null;
        }

        $tags = $this->fetchPopularTags();

        return $this->render('sample/article.html.twig', [
            'post' => $post,
            'tags' => $tags,
            'error' => $responseBody === null,
        ]);
    }

    private function httpRequest(string $method, string $uri, array $options = []): ?string
    {
        // Avoid real HTTP calls during tests
        if ($this->getParameter('kernel.environment') === 'test') {
            return null;
        }

        $client = HttpClient::create();
        $url = $this->buildApiUrl($uri);

        $attempt = 0;
        $maxAttempts = 1; // original retried once after initial

        while ($attempt <= $maxAttempts) {
            try {
                $response = $client->request($method, $url, $options);
                $status = $response->getStatusCode();

                if ($status === 429 && $attempt < $maxAttempts) {
                    $attempt++;

                    error_log(sprintf(
                        '[Retry %d] 429 received for %s %s; retrying after 5s',
                        $attempt,
                        strtoupper($method),
                        $url
                    ));

                    sleep(5); // 5 seconds

                    continue;
                }

                if ($status >= 400) {
                    error_log(sprintf('%s %s failed with status %d', strtoupper($method), $url, $status));

                    $this->renderAlert();

                    return null;
                }

                return $response->getContent(false);
            } catch (\Throwable $e) {
                error_log(sprintf('%s %s failed: %s', strtoupper($method), $url, $e->getMessage()));

                $this->renderAlert();

                return null;
            }
        }

        return null;
    }

    private function fetchPopularTags(): array
    {
        return self::POPULAR_TAGS_LIVE
            ? $this->fetchLivePopularTags()
            : $this->fetchHardcodedPopularTags();
    }

    private function fetchLivePopularTags(): array
    {
        $responseBody = $this->httpRequest('GET', '/v3/sample/popular-tags', [
            'auth_basic' => sprintf('%s:%s', $this->getApiAuth()[0], $this->getApiAuth()[1]),
        ]);

        if ($responseBody === null) {
            return $this->fetchHardcodedPopularTags();
        }

        $data = json_decode($responseBody, true);
        return $data['response']['tags'] ?? [];
    }

    private function buildApiUrl(string $path): string
    {
        return rtrim('https://api.thejournal.ie', '/') . '/' . ltrim($path, '/');
    }

    private function getApiAuth(): array
    {
        // Minimal refactor: keep credentials as in original script
        return ['sample', 'eferw5wr335£65'];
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
