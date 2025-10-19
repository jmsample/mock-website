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
        // Old-style rendering preserved via output buffering for minimal changes
        ob_start();

        [$user, $pass] = $this->getApiAuth();

        $responseBody = $this->httpRequest('GET', '/v3/sample/river/thejournal', [
            'auth_basic' => sprintf('%s:%s', $user, $pass),
        ]);

        $this->renderPageStart('Journal Media Sample');

        echo "<h1>Journal Media Sample Website</h1>";

        if ($responseBody !== null) {
            $data = json_decode($responseBody, true);

            echo "<div class=\"row\">";
            echo "<div class='col-8'><div class=\"list-group\">";

            foreach (($data['response']['articles'] ?? []) as $post) {
                if (($post['type'] ?? null) !== 'post') {
                    continue;
                }

                $this->renderPost($post);
            }

            echo "</div></div>";

            echo "<div class='col-4'>";
            $tags = $this->fetchPopularTags();
            $this->renderPopularTags($tags);
            echo "</div></div>";
        }

        $this->renderPageEnd();

        return new Response(ob_get_clean(), Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    #[Route('/sample/tag/{tag}', name: 'web_tag', methods: ['GET'])]
    public function tag(string $tag): Response
    {
        ob_start();

        [$user, $pass] = $this->getApiAuth();

        $responseBody = $this->httpRequest('GET', "/v3/sample/tag/{$tag}", [
            'auth_basic' => sprintf('%s:%s', $user, $pass),
        ]);

        $this->renderPageStart('Journal Media Sample');

        if ($responseBody !== null) {
            $data = json_decode($responseBody, true);
            $posts = $data['response']['articles'] ?? [];

            $tagTitle = $tag;
            if (!empty($posts[0]['tags'])) {
                foreach ($posts[0]['tags'] as $t) {
                    if (($t['slug'] ?? null) === $tag) {
                        $tagTitle = $t['name'] ?? $tagTitle;
                    }
                }
            }

            echo "<h1>{$tagTitle}</h1>";

            echo "<div class=\"row\">";

            echo "<div class='col-8'><div class=\"list-group\">";

            foreach ($posts as $post) {
                if (($post['type'] ?? null) !== 'post') {
                    continue;
                }

                $this->renderPost($post);
            }

            echo "</div></div>";

            echo "<div class='col-4'>";
            $tags = $this->fetchPopularTags();
            $this->renderPopularTags($tags);
            echo "</div></div>";
        }

        $this->renderPageEnd();

        return new Response(ob_get_clean(), Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    #[Route('/sample/{id}', name: 'web_article', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function article(int $id): Response
    {
        ob_start();

        [$user, $pass] = $this->getApiAuth();

        $responseBody = $this->httpRequest('GET', "/v3/article/{$id}", [
            'auth_basic' => sprintf('%s:%s', $user, $pass),
        ]);

        $this->renderPageStart('Journal Media Sample');

        if ($responseBody !== null) {
            $data = json_decode($responseBody, true);
            $pageItems = $data['response']['page_items'] ?? [];
            $post = $pageItems[0] ?? null;

            if ($post) {
                echo "<h1>" . ($post['title'] ?? '') . "</h1>";
                echo "<div class=\"row\">";

                echo "<div class='col-8'>";
                if (!empty($post['primary_image'])) {
                    $img = $post['primary_image'];
                    $src = sprintf(
                        'https://img2.thejournal.ie/%s/%s/river?version=%s&width=600',
                        $img['object_type'] ?? '',
                        $img['object_id'] ?? '',
                        $img['version'] ?? ''
                    );
                    echo "<img src=\"{$src}\" class='mx-auto d-block' style='padding-bottom: 2rem;'>";
                }

                echo $post['content'] ?? '';
                echo "</div>";

                echo "<div class='col-4'>";
                $tags = $this->fetchPopularTags();
                $this->renderPopularTags($tags);
                echo "</div></div>";
            }
        }

        $this->renderPageEnd();

        return new Response(ob_get_clean(), Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    // --- Helpers ported from old script ---
    private function renderPost(array $post): void
    {
        $postImage = $post['primary_image'] ?? [];
        $postImageSrc = sprintf(
            'https://img2.thejournal.ie/%s/%s/square?version=%s&width=160',
            $postImage['object_type'] ?? '',
            $postImage['object_id'] ?? '',
            $postImage['version'] ?? ''
        );
        $postDate = isset($post['date']) ? date("H:i, d M Y", strtotime((string)$post['date'])) : '';

        echo <<<HTML
            <a href="/sample/{$post['id']}" class="list-group-item list-group-item-action">
                <img src="{$postImageSrc}" class="rounded float-start" style="margin-right: 2rem;">
                <h5>{$post['title']}</h5>
                <p>{$post['excerpt']}</p>
                <p><small>Published {$postDate}</small></p>
            </a>
        HTML;
    }

    private function renderAlert(): void
    {
        echo <<<HTML
            <div class="alert alert-danger fade show" role="alert">
                An error occurred while fetching data from the API. Please try again later.
            </div>
        HTML;
    }

    private function renderPageStart(string $title): void
    {
        echo <<<HTML
            <!doctype html>
            <html lang="en">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <title>{$title}</title>

                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
                integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
                crossorigin="anonymous" rel="stylesheet" >
            </head>
            <body>
            <div class="container" style="padding: 1rem 0 3rem;">
        HTML;
    }

    private function renderPageEnd(): void
    {
        echo <<<HTML
            </div>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
                integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
                crossorigin="anonymous"></script>
            </body>
            </html>
        HTML;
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

    private function renderPopularTags(array $tags): void
    {
        echo "<h2>Popular Tags</h2>";
        echo "<div class=\"list-group\">";

        foreach ($tags as $tag) {
            echo <<<HTML
                <a href="/sample/tag/{$tag['slug']}" class="list-group-item list-group-item-action">{$tag['name']}</a>
            HTML;
        }

        echo "</div>";
    }
}
