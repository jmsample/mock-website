<?php $article = $pageData['article']; ?>

<h1><?= htmlspecialchars($article['title']) ?></h1>
<div class="row">
    <div class="col-md-8">
        <?php if (!empty($article['primary_image'])): ?>
        <img src="https://img2.thejournal.ie/<?= $article['primary_image']['object_type'] ?>/<?= $article['primary_image']['object_id'] ?>/river?version=<?= $article['primary_image']['version'] ?>&width=600" class='img-fluid mx-auto d-block' style='padding-bottom: 2rem;' alt="">
        <?php endif; ?>
        <div><?= $article['content'] ?></div>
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