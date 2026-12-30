<?php
function renderBlog(Array $data)
    {
        global $lang;
?>
<?php if( isset($_GET["id"])) : ?>
<section data-anchor="<?=  $data["anchor"] ? slugify($data["anchor"]) : ""; ?>" class="single <?= $data['class'] ?? '' ?>">
<?php $data = array_filter( $data['items'], fn($item) => $item['id'] == htmlspecialchars($_GET["id"]) ) ?? null; ?>
<?php foreach ($data as $post) : ?>
<article class="single-container">
    <?php if ( $post['image'] ) : ?>
    <figure class="single-image">
        <img 
        lazy="loading" 
        src="<?= $post['image'] ?>" 
        alt="<?= $post['title'] ?>"
        title="<?= $post['title'] ?>">
    </figure>
    <?php endif; ?>
    <div class="single-content">
        <date class="single-date">
            <?= $post['date'] ?? ""; ?>
        </date>
        <h1 class="single-title">
            <?= $post['title'] ?? ""; ?>
        </h1>
        <div class="single-text">
            <?= $post['content'] ?? ""; ?>
        </div>
    </div>
</article>
<?php endforeach; ?>
</section>
<?php else : ?>
<section data-anchor="<?=  $data["anchor"] ? slugify($data["anchor"]) : ""; ?>" class="blog <?= $data['class'] ?? '' ?>">
    <div class="blog-container">
        <div class="blog-grid">
            <?php foreach ($data['items'] as $item): ?>
            <article class="blog-card">
                <?php if ( $item['image'] ) : ?>
                <a
                class="blog-image"
                href="<?= htmlspecialchars($lang . '/' . ($_GET['page'] ?? '') . '/' . $item['id'] . '/' . slugify($item['title'])) ?>"
                >
                    <img
                    loading="lazy"
                    src="<?= $item['image'] ?>"
                    alt="<?= $item['title'] ?>"
                    title="<?= $item['title'] ?>"
                    >
                </a>
                <?php endif; ?>
                <div class="blog-content">
                    <div class="blog-date">
                        <?= $item['date'] ?? ""; ?>
                    </div>
                    <h3 class="blog-card-title">
                        <a href="<?= htmlspecialchars($lang . '/' . ($_GET['page'] ?? '') . '/' . $item['id'] . '/' . slugify($item['title'])) ?>" >
                            <?= $item['title'] ?? ""; ?>
                        </a>
                    </h3>
                    <div class="blog-description">
                        <?= $item['description'] ?? ""; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php
    }