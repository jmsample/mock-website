<?php

namespace App;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class ApiClient
{
    /** @var Client */
    private $client;
    /** @var array */
    private $auth;

    const POPULAR_TAGS_LIVE = false;

    public function __construct()
    {
        $this->client = new Client(['base_uri' => 'https://api.thejournal.ie']);
        
        $user = getenv('API_USER');
        $pass = getenv('API_PASS');

        $this->auth = [$user, $pass];
    }

    private function makeRequest($method, $uri)
    {
        try {
            $response = $this->client->request($method, $uri, ['auth' => $this->auth]);
            return json_decode($response->getBody()->getContents(), true);
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                $statusCode = $e->getResponse()->getStatusCode();
                if ($statusCode === 429) {
                    throw new \Exception("Rate limit exceeded. Please wait a few seconds before trying again.");
                }
                if ($statusCode === 404) {
                    throw new \Exception("The requested resource could not be found.");
                }
            }
            throw new \Exception("An API communication error occurred: " . $e->getMessage());
        }
    }

    public function getArticlesByPublication($publication)
    {
        $data = $this->makeRequest('GET', "/v3/sample/$publication/");
        return $data['response']['articles'] ?: [];
    }

    public function getArticlesByTag($tagSlug)
    {
        $data = $this->makeRequest('GET', "/v3/sample/tag/$tagSlug");
        $articles = $data['response']['articles'] ?: [];

        $tagTitle = ucfirst(str_replace('-', ' ', $tagSlug));
        if (!empty($articles) && isset($articles[0]['tags'])) {
            foreach ($articles[0]['tags'] as $tag) {
                if ($tag['slug'] === $tagSlug) {
                    $tagTitle = $tag['name'];
                    break;
                }
            }
        }
        return ['articles' => $articles, 'tagTitle' => $tagTitle];
    }
    
    public function getArticleById($id)
    {
        $data = $this->makeRequest('GET', "/v3/sample/article/$id");
        if (empty($data['response']['articles'][0])) {
            throw new \Exception("Article with ID $id not found.");
        }
        $article = $data['response']['articles'][0];

        // Process embeds if they exist
        if (!empty($article['content']) && !empty($article['embeds'])) {
            $article['content'] = $this->processEmbeds($article['content'], $article['embeds']);
        }

        return $article;
    }

    public function getPopularTags()
    {
        $popularTags = [];

        $data = $this->makeRequest('GET', "/v3/sample/popular-tags");
        $tags = $data['response']['tags'] ?? [];

        $popularTags = array_map(function($tag) {
            return [
                'slug' => $tag['slug'],
                'name' => $tag['name']
            ];
        }, $tags);

        if (!empty($popularTags)) {
            return $popularTags;
        }
        
        return [
            ['slug' => 'aras25', 'name' => 'aras25'],
            ['slug' => 'dail-eireann', 'name' => 'Dáil Éireann'],
            ['slug' => 'donald-trump', 'name' => 'Donald Trump'],
            ['slug' => 'palestine-action', 'name' => 'Palestine Action'],
        ];
    }

    /**
     * Replaces [embed] placeholders in content with actual HTML from the embeds object: ads, video-ads, iframes...
     *
     * @param string $content The article content with placeholders.
     * @param array $embeds The associative array of embed data.
     * @return string The processed content with HTML embeds.
     */
    private function processEmbeds(string $content, array $embeds): string
    {
        if (empty($embeds)) {
            return $content;
        }

        return preg_replace_callback(
            '/\[embed id="([^"]+)"\]/i',
            function ($matches) use ($embeds) {
                $embedId = $matches[1];
                if (!isset($embeds[$embedId])) {
                    return '<!-- Embed ' . htmlspecialchars($embedId) . ' not found -->';
                }

                $embedData = $embeds[$embedId];
                switch ($embedData['type']) {
                    case 'contributions_prompt':
                    case 'video':
                        return $embedData['iframe'] ?? '<!-- Invalid iframe embed -->';
                    
                    case 'ad':
                        return '<div class="ad-placeholder border p-5 my-4 text-center text-muted bg-light rounded">Advertisement Placeholder</div>';

                    case 'quiz':
                        return '<div class="quiz-placeholder border p-5 my-4 text-center text-muted bg-light rounded">Interactive Quiz Placeholder</div>';
                    
                    default:
                        // Generic fallback for any other embed type that has an iframe
                        if (!empty($embedData['iframe'])) {
                            return $embedData['iframe'];
                        }
                        return '<!-- Unknown embed type: ' . htmlspecialchars($embedData['type']) . ' -->';
                }
            },
            $content
        );
    }
}

