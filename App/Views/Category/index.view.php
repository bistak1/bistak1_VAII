<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Category[] $categories */
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1>Správa kategórií vozidiel</h1>
            <p>Prehľad, pridávanie a úprava kategórií priradených ku katalógu vozidiel</p>
        </div>

        <div class="filter-actions">
            <a href="<?= $link->url('category.create') ?>" class="btn-dark">
                + Pridať novú kategóriu
            </a>
            <a href="<?= $link->url('home.catalog') ?>" class="btn-text">
                Späť na katalóg vozidiel
            </a>
        </div>
    </div>
</section>

<section class="catalog-section">
    <div class="container">
        <div class="catalog-toolbar">
            <p class="results-count"><?= count($categories) ?> evidovaných kategórií</p>
        </div>

        <div class="car-grid">
            <?php foreach ($categories as $category) : ?>
                <?php $carsCount = count($category->getCars()); ?>
                <article class="car-card">
                    <div class="car-body">
                        <h2 class="car-title"><?= e($category->getName()) ?></h2>
                        <p class="car-category"><?= $carsCount ?> vozidiel v kategórii</p>
                        <p class="category-desc">
                            <?= $category->getDescription() !== null
                                ? e($category->getDescription())
                                : 'Bez popisu' ?>
                        </p>

                        <div class="card-actions">
                            <a href="<?= $link->url('category.edit', ['id' => $category->getId()]) ?>"
                               class="btn-card">
                                Upraviť
                            </a>
                            <a href="<?= $link->url('category.delete', ['id' => $category->getId()]) ?>"
                               class="btn-card btn-danger-card"
                               onclick="return confirm('Naozaj chcete vymazať túto kategóriu?');">
                                Vymazať
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
