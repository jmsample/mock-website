<h1><?= htmlspecialchars($pageTitle) ?></h1>

<div class="row">
    <div class="col-md-8">
        <div class="list-group">
            <?php if (!empty($pageData['articles'])): ?>
                <?php foreach ($pageData['articles'] as $article): ?>
                    <?php if ($article['type'] === 'post') include __DIR__ . '/partials/post_item.php'; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No articles found.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-4">
        <h2>Popular Tags</h2>
        <div class="list-group">
            <?php foreach ($apiClient->getPopularTags() as $tag): ?>
                <a href="/tag/<?= htmlspecialchars($tag['slug']) ?>" class="list-group-item list-group-item-action">
                    <?= htmlspecialchars($tag['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

