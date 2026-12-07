<article class="article">
    <h2><?php echo html_escape($news_item['title']); ?></h2>
    <div class="article-body">
        <?php echo nl2br(html_escape($news_item['text'])); ?>
    </div>
    <p><a href="<?php echo site_url('news'); ?>">&larr; Back to news</a></p>
</article>