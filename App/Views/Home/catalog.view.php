<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\Car[] $cars */
/** @var \App\Models\Category[] $categories */
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1>Vyberte si svoje auto</h1>
            <p>Správa a ponuka vozidiel načítaná z databázy</p>
        </div>

        <div class="filter-grid">
            <div class="form-group">
                <label for="filter-search">Hľadať model alebo výbavu</label>
                <input type="text" id="filter-search" placeholder="napr. BMW, Audi, Quattro...">
            </div>

            <div class="form-group">
                <label for="filter-category">Kategória</label>
                <select id="filter-category">
                    <option value="">Všetky kategórie</option>
                    <?php foreach ($categories as $category) : ?>
                        <option value="<?= $category->getId() ?>">
                            <?= e($category->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="filter-transmission">Prevodovka</label>
                <select id="filter-transmission">
                    <option value="">Všetky prevodovky</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filter-max-price">Max. cena (€ / deň)</label>
                <input type="number" id="filter-max-price" min="0" step="5" placeholder="napr. 150">
            </div>

            <div class="form-group">
                <label for="filter-min-seats">Min. počet osôb</label>
                <select id="filter-min-seats">
                    <option value="0">Ľubovoľný</option>
                    <option value="2">Aspoň 2 osoby</option>
                    <option value="4">Aspoň 4 osoby</option>
                    <option value="5">Aspoň 5 osôb</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filter-reset">Reset filtrov</label>
                <button type="button" id="filter-reset" class="btn-card">
                    Vymazať filtre
                </button>
            </div>
        </div>

        <div class="filter-actions">
            <?php if ($user->isLoggedIn() && $user->isAdmin()) : ?>
                <a href="<?= $link->url('home.create') ?>" class="btn-dark">
                    + Pridať nové vozidlo
                </a>
            <?php endif; ?>
            <?php if ($user->isLoggedIn()) : ?>
                <a href="<?= $link->url('reservation.index') ?>" class="btn-text">
                    Prejsť na rezervácie vozidiel &rarr;
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="catalog-section">
    <div class="container">
        <div class="catalog-toolbar">
            <p class="results-count" id="catalog-results-count">
                <?= count($cars) ?> vozidiel v ponuke
            </p>
            <div class="sort-wrapper">
                <label for="catalog-sort">Zoradiť podľa:</label>
                <select id="catalog-sort">
                    <option value="default">Predvolené poradie</option>
                    <option value="price-asc">Cena: od najnižšej</option>
                    <option value="price-desc">Cena: od najvyššej</option>
                    <option value="mileage-asc">Najazdené km: od najmenej</option>
                    <option value="title-asc">Názov vozidla (A – Z)</option>
                </select>
            </div>
        </div>

        <div class="car-grid" id="catalog-car-grid"
             data-filter-url="<?= e($link->url('home.filter')) ?>">
            <?php foreach ($cars as $car) : ?>
                <?php
                $category = $car->getCategory();
                $categoryName = $category !== null ? $category->getName() : 'Osobné auto';
                ?>
                <article class="car-card"
                         data-title="<?= e($car->getTitle()) ?>"
                         data-category="<?= e($categoryName) ?>"
                         data-price="<?= $car->getPrice() ?>"
                         data-mileage="<?= $car->getMileage() ?>"
                         data-transmission="<?= e($car->getTransmission()) ?>"
                         data-seats="<?= $car->getSeats() ?>"
                         data-feature="<?= e($car->getFeature()) ?>">
                    <div class="car-image-wrapper">
                        <img src="<?= e($car->getImage()) ?>"
                             alt="<?= e($car->getTitle()) ?>"
                             class="car-image">
                    </div>
                    <div class="car-body">
                        <h2 class="car-title"><?= e($car->getTitle()) ?></h2>
                        <p class="car-category"><?= e($categoryName) ?></p>
                        <p class="car-price">
                            <?= number_format($car->getPrice(), 2, ',', ' ') ?> €<span>/ deň</span>
                        </p>
                        <ul class="car-specs">
                            <li>
                                <span>⏱</span>
                                <?= number_format($car->getMileage(), 0, ',', ' ') ?> km
                            </li>
                            <li><span>⚙</span> <?= e($car->getTransmission()) ?></li>
                            <li><span>👥</span> <?= $car->getSeats() ?> osôb</li>
                            <li><span>🏁</span> <?= e($car->getFeature()) ?></li>
                        </ul>
                        <div class="card-actions">
                            <?php if ($user->isLoggedIn()) : ?>
                                <a href="<?= $link->url('reservation.create', ['car' => $car->getId()]) ?>"
                                   class="btn-card btn-card-active">
                                    Rezervovať
                                </a>
                            <?php else : ?>
                                <a href="<?= $link->url('auth.login') ?>"
                                   class="btn-card btn-card-active">
                                    Prihlásiť sa a rezervovať
                                </a>
                            <?php endif; ?>

                            <?php if ($user->isLoggedIn() && $user->isAdmin()) : ?>
                                <a href="<?= $link->url('home.edit', ['id' => $car->getId()]) ?>"
                                   class="btn-card">
                                    Upraviť
                                </a>
                                <a href="<?= $link->url('home.delete', ['id' => $car->getId()]) ?>"
                                   class="btn-card btn-danger-card"
                                   onclick="return confirm('Naozaj chcete vymazať toto vozidlo?');">
                                    Vymazať
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
