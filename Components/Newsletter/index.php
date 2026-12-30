<?php
function renderNewsletter(array $data) {
?>
<section data-anchor="<?=  $data["anchor"] ? slugify($data["anchor"]) : ""; ?>" class="newsletter <?= $data['class'] ?? '' ?>">
    <div class="newsletter-container">
        <h3>
            <?= $data['title'] ?? "" ?>
        </h3>
        <form class="newsletter-form" action="<?= $data['action'] ?? '#' ?>">
            <input type="text" name="website" style="display:none;">
            <label for="email"><?= $data['placeholder'] ?? "@"; ?></label>
            <input
                id="email"
                type="email"
                name="email"
                placeholder="<?= $data['placeholder'] ?? "@" ?>"
                required
                autocomplete="email"
            >
            <button type="submit">
                <?= $data['button'] ?? '=>' ?>
            </button>
        </form>
    </div>
</section>
<?php
}