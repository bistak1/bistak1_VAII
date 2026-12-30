<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Category $category */
/** @var string[] $errors */

$isEdit = $category->getId() !== null;
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1><?= $isEdit ? 'Upraviť kategóriu' : 'Pridať novú kategóriu' ?></h1>
            <p>Zadajte názov a voliteľný popis kategórie vozidiel</p>
        </div>

        <?php if (!empty($errors)) : ?>
            <ul class="auth-alert">
                <?php foreach ($errors as $error) : ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="filter-form" action="<?= $link->url('category.save') ?>" method="post">
            <input type="hidden" name="id" value="<?= $category->getId() ?>">

            <div class="filter-grid">
                <div class="form-group">
                    <label for="name">Názov kategórie</label>
                    <input type="text" id="name" name="name" minlength="2" maxlength="100" required
                           value="<?= e($category->getName()) ?>"
                           placeholder="napr. Elektromobil">
                </div>

                <div class="form-group form-group-full">
                    <label for="description">Popis kategórie (voliteľný)</label>
                    <input type="text" id="description" name="description" maxlength="255"
                           value="<?= e($category->getDescription() ?? '') ?>"
                           placeholder="napr. Tiché bezemisné vozidlá na mestské aj diaľničné trasy">
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-dark">
                    <?= $isEdit ? 'Uložiť zmeny' : 'Pridať kategóriu' ?>
                </button>
                <a href="<?= $link->url('category.index') ?>" class="btn-text">Zrušiť</a>
            </div>
        </form>
    </div>
</section>
