<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\TheJournalApiService;

final class SampleController extends AbstractController
{
    public const POPULAR_TAGS_LIVE = false;

    public function __construct(private TheJournalApiService $api)
    {
    }

    #[Route('/', name: 'web_home', methods: ['GET'])]
    public function home(): Response
    {
        $posts = $this->api->getRiver('thejournal');
        $error = $posts === null;
        $posts = $posts ?? [];

        $tags = $this->api->getPopularTags(self::POPULAR_TAGS_LIVE);

        return $this->render('sample/home.html.twig', [
            'posts' => $posts,
            'tags' => $tags,
            'error' => $error,
        ]);
    }

    #[Route('/sample/tag/{tag}', name: 'web_tag', methods: ['GET'])]
    public function tag(string $tag): Response
    {
        $posts = $this->api->getTag($tag);
        $error = $posts === null;
        $posts = $posts ?? [];

        $tagTitle = $tag;
        if (!empty($posts[0]['tags'])) {
            foreach ($posts[0]['tags'] as $t) {
                if (($t['slug'] ?? null) === $tag) {
                    $tagTitle = $t['name'] ?? $tagTitle;
                }
            }
        }

        $tags = $this->api->getPopularTags(self::POPULAR_TAGS_LIVE);

        return $this->render('sample/tag.html.twig', [
            'posts' => $posts,
            'tags' => $tags,
            'tagTitle' => $tagTitle,
            'error' => $error,
        ]);
    }

    #[Route('/sample/{id}', name: 'web_article', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function article(int $id): Response
    {
        $post = $this->api->getArticle($id);

        $tags = $this->api->getPopularTags(self::POPULAR_TAGS_LIVE);

        return $this->render('sample/article.html.twig', [
            'post' => $post,
            'tags' => $tags,
            'error' => $post === null,
        ]);
    }

}
