<?php
function renderError404($data)
    {
?>
<section data-anchor="<?=  $data["anchor"] ? slugify($data["anchor"]) : ""; ?>" class="error404 <?= $data['class'] ?? '' ?>">
    <div class="error404-container">
        <h1 class="error404-code">
            <?= $data['code'] ?? '404' ?>
        </h1>
        <h2 class="error404-title">
            <?= $data['title'] ?? 'Page no found' ?>
        </h2>
        <p class="error404-text">
            <?= $data['text'] ?? 'Oups !' ?>
        </p>
        <a
            href="<?= $data['button']['link'] ?? '' ?>"
            class="error404-button"
        >
            <?= $data['button']['label'] ?? 'Go back' ?>
        </a>
    </div>
</section>
<?php
    }