<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use Mockery;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use App\ApiClient;

class ApiClientTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    private function createApiClientWithMockedHandler(array $responses)
    {
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);
        $mockedClient = new Client(['handler' => $handlerStack, 'base_uri' => 'https://api.thejournal.ie']);

        // Use Reflection to set the private client property on ApiClient
        $apiClient = new ApiClient();
        $reflection = new \ReflectionClass($apiClient);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);
        $property->setValue($apiClient, $mockedClient);

        return $apiClient;
    }

    /**
     * @covers ApiClient::getArticleById     
     */
    public function testGetArticleByIdSuccessfully()
    {
        $articleId = 12345;
        $mockApiResponse = [
            'response' => [
                'articles' => [
                    [
                        'id' => $articleId,
                        'title' => 'Test Article Title',
                        'content' => 'This is the main content. [embed id="ad_1"] It has an embed.',
                        'embeds' => [
                            'ad_1' => [
                                'type' => 'ad',
                                'size' => 'mpu',
                                'id' => 'ad_1'
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $apiClient = $this->createApiClientWithMockedHandler([
            new Response(200, [], json_encode($mockApiResponse))
        ]);

        $article = $apiClient->getArticleById($articleId);

        $this->assertEquals($articleId, $article['id']);
        $this->assertEquals('Test Article Title', $article['title']);
        $this->assertContains('<div class="ad-placeholder', $article['content']);
        $this->assertNotContains('[embed id="ad_1"]', $article['content']);
    }

    /**
     * @covers ApiClient::getArticleById     
     */
    public function testGetArticleByIdThrowsNotFoundException()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The requested resource could not be found.');

        $apiClient = $this->createApiClientWithMockedHandler([
            new Response(404)
        ]);

        $apiClient->getArticleById(99999);
    }

    /**
     * @covers ApiClient::getArticleById     
     */
    public function testGetArticleByIdThrowsRateLimitException()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Rate limit exceeded. Please wait a few seconds before trying again.');

        $apiClient = $this->createApiClientWithMockedHandler([
            new Response(429)
        ]);

        $apiClient->getArticleById(12345);
    }
    
    /**
     * @covers ApiClient::getPopularTags     
     */
    public function testGetPopularTagsReturnsHardcodedData()
    {
        $apiClient = new ApiClient(); // No HTTP call is made
        $tags = $apiClient->getPopularTags();

        $this->assertInternalType('array', $tags);
        $this->assertCount(4, $tags);
        $this->assertEquals('aras25', $tags[0]['slug']);
        $this->assertEquals('Dáil Éireann', $tags[1]['name']);
    }
}

