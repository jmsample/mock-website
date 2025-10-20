<?php 

require_once __DIR__ . '/../vendor/autoload.php';

use App\ApiClient;

$apiClient = new ApiClient();
$error = null;
$pageTitle = 'Journal Media Sample';
$pageData = [];

// Simple routing URI based
$requestUri = strtok($_SERVER["REQUEST_URI"], '?');
$route = trim($requestUri, '/'); 

try {
    switch (true) {

        // Article

        case (preg_match('/^article\/(\d+)$/', $route, $matches)):
            $articleId = $matches[1];
            $pageData['article'] = $apiClient->getArticleById($articleId);
            $pageTitle = $pageData['article']['title'] ?? 'Article';
            $view = 'article.php';
            break;

        // Tag

        case (preg_match('/^tag\/([a-z0-9\-]+)$/', $route, $matches)):
            $tagSlug = $matches[1];
            $result = $apiClient->getArticlesByTag($tagSlug);
            $pageData['articles'] = $result['articles'];
            $pageTitle = $result['tagTitle'];
            $view = 'home.php';
            break;

        // Home

        case ($route === ''):
            $pageData['articles'] = $apiClient->getArticlesByPublication('thejournal');
            $view = 'home.php';
            break;

        // 404

        default:
            http_response_code(404);
            throw new Exception("Page not found.");
            break;
    }

} catch (Exception $e) {
    // Error handler
    $error = $e->getMessage();
    $view = 'partials/error.php';
}

// Cargar plantillas
require_once __DIR__ . '/../templates/partials/header.php';
require_once __DIR__ . '/../templates/' . $view;
require_once __DIR__ . '/../templates/partials/footer.php';

