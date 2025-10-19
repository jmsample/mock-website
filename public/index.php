<?php

require_once __DIR__ . "/../vendor/autoload.php";

define('POPULAR_TAGS_LIVE', false);

function renderPost(array $post): void
{
    ?>

    <a href="/sample/<?=$post['id']?>" class="list-group-item list-group-item-action">
        <img src="https://img2.thejournal.ie/<?=$post['primary_image']['object_type']?>/<?=$post['primary_image']['object_id']?>/square?version=<?=$post['primary_image']['version']?>&width=160" class="rounded float-start" style="margin-right: 2rem;">
        <h5><?=$post['title']?></h5>
        <p><?=$post['excerpt']?></p>
        <p><small>Published <?=date("H:i, d M Y", strtotime($post['date']))?></small></p>
    </a>
    <?php
}

function renderAlert(): void
{
    echo <<<HTML
        <div class="alert alert-danger fade show" role="alert">
            An error occurred while fetching data from the API. Please try again later.
        </div>
HTML;
}

function httpRequest($guzzle, string $method, string $uri, array $options = [])
{
    try {
        return $guzzle->request($method, $uri, $options);
    } catch (\Throwable $e) {
        error_log(sprintf('%s %s failed: %s', strtoupper($method), $uri, $e->getMessage()));

        renderAlert();

        return null;
    }
}

function fetchPopularTags(): array
{
    if (POPULAR_TAGS_LIVE) {
        return fetchLivePopularTags();
    } else {
        return fetchHardcodedPopularTags();
    }
}

function fetchLivePopularTags(): array
{
    $guzzle = getGuzzle();

    $response = httpRequest($guzzle, 'GET', "/v3/sample/popular-tags", [
        'auth' => getApiAuth(),
    ]);

    if ($response === null) {
        return fetchHardcodedPopularTags();
    }

    return json_decode($response->getBody()->getContents(), true)['response']['tags'];
}

function getGuzzle(): \GuzzleHttp\Client
{
    $stack = \GuzzleHttp\HandlerStack::create();

    $stack->push(\GuzzleHttp\Middleware::retry(function ($retries, $request, $response = null, $exception = null) {
        if ($retries >= 1) {
            return false; // only retry once
        }

        $logMessage = sprintf('[Retry %d] 429 received for %s %s; retrying after 5s',
            $retries + 1,
            $request->getMethod(),
            (string) $request->getUri()
        );

        if ($response && $response->getStatusCode() === 429) {
            error_log($logMessage);

            return true;
        }

        if ($exception instanceof \GuzzleHttp\Exception\RequestException) {
            $resp = $exception->getResponse();
            if ($resp && $resp->getStatusCode() === 429) {
                error_log($logMessage);

                return true;
            }
        }

        return false;
    }, function ($retries, $response = null) {
        return 5000; // 5 seconds
    }));

    return new \GuzzleHttp\Client([
        'base_uri' => "https://api.thejournal.ie",
        'handler'  => $stack,
    ]);
}

function getApiAuth(): array
{
    return ["sample", "eferw5wr335£65"];
}

function fetchHardcodedPopularTags(): array
{
    $tagsConfig = [
        'aras25' => "aras25",
        'dail-eireann' => "Dáil Éireann",
        'donald-trump' => "Donald Trump",
        'palestine-action' => "Palestine Action",
    ];

    $tags = [];

    foreach ($tagsConfig as $tagSlug => $tagName) {
        $tags[] = [
            'name' => $tagName,
            'slug' => $tagSlug,
            'description' => "",
            'count' => "0",
        ];
    }

    return $tags;
}

function renderPopularTags(array $tags): void
{
    echo "<h2>Popular Tags</h2>";

    echo "<div class=\"list-group\">";

    foreach ($tags as $tag) {

        ?>

        <a href="/sample/tag/<?=$tag['slug']?>" class="list-group-item list-group-item-action"><?=$tag['name']?></a>

        <?php
    }

    echo "</div>";

}

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Journal Media Sample</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body>
<div class="container" style="padding: 1rem 0 3rem;">

    <?php

    $guzzle = getGuzzle();

    $user = getApiAuth()[0];
    $pass = getApiAuth()[1];

    if (!empty($_GET['tag'])) {

        $response = httpRequest($guzzle, 'GET', "/v3/sample/tag/{$_GET['tag']}", [
            'auth' => [$user, $pass],
        ]);

        if ($response) {
            $posts = json_decode($response->getBody()->getContents(), true)['response']['articles'];

            foreach ($posts[0]['tags'] as $tag) {
                if ($tag['slug'] === $_GET['tag']) {
                    $tagTitle = $tag['name'];
                }
            }

            echo "<h1>{$tagTitle}</h1>";

            echo "<div class=\"row\">";

            echo "<div class='col-8'><div class=\"list-group\">";

            foreach ($posts as $post) {
                if ($post['type'] !== "post") {
                    continue;
                }

                renderPost($post);
            }

            echo "</div></div>";

            echo "<div class='col-4'>";

            $tags = fetchPopularTags();

            renderPopularTags($tags);

            echo "</div></div>";
        }

    } elseif (!empty($_GET['id'])) {


        $response = httpRequest($guzzle, 'GET', "/v3/article/{$_GET['id']}", [
            'auth' => [$user, $pass],
        ]);

        if ($response) {
            echo "<h1>" . json_decode($response->getBody()->getContents(), true)['response']['page_items'][0]['title'] . "</h1>";

            echo "<div class=\"row\">";
        }

    } else {

        echo "<h1>Journal Media Sample Website</h1>";

        $response = httpRequest($guzzle, 'GET', "/v3/sample/river/thejournal", [
            'auth' => [$user, $pass],
        ]);

        if ($response) {
            echo "<div class=\"row\">";

            echo "<div class='col-8'><div class=\"list-group\">";

            foreach (json_decode($response->getBody()->getContents(), true)['response']['articles'] as $post) {
                if ($post['type'] !== "post") {
                    continue;
                }

                renderPost($post);
            }

            echo "</div></div>";

            echo "<div class='col-4'>";

            $tags = fetchPopularTags();

            renderPopularTags($tags);

            echo "</div></div>";
        }
    }

    if (!empty($_GET['id']) && !empty($response)) {

        echo "<div class=\"row\">";

        echo "<div class='col-8'>";

        $response->getBody()->rewind();

        $post = json_decode($response->getBody()->getContents(), true)['response']['page_items'][0];

        echo "<img src=\"https://img2.thejournal.ie/{$post['primary_image']['object_type']}/{$post['primary_image']['object_id']}/river?version={$post['primary_image']['version']}&width=600\" class='mx-auto d-block' style='padding-bottom: 2rem;'>";

        echo $post['content'];

        echo "</div>";
        echo "<div class='col-4'>";

        $tags = fetchPopularTags();

        renderPopularTags($tags);

        echo "</div></div>";

    }

    ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
