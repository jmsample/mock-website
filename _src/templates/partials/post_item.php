<a href="/article/<?= htmlspecialchars($article['id']) ?>" class="list-group-item list-group-item-action">
    <?php if (!empty($article['primary_image'])): ?>
    <img src="https://img2.thejournal.ie/<?= $article['primary_image']['object_type'] ?>/<?= $article['primary_image']['object_id'] ?>/square?version=<?= $article['primary_image']['version'] ?>&width=160" class="rounded float-start" style="margin-right: 2rem;" alt="">
    <?php endif; ?>
    <h5><?= htmlspecialchars($article['title']) ?></h5>
    <p><?= htmlspecialchars($article['excerpt']) ?></p>
    <p><small>Published <?= date("H:i, d M Y", strtotime($article['date'])) ?></small></p>
</a>


