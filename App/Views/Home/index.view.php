<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\Car[] $featuredCars */
/** @var int $carsCount */
/** @var int $categoriesCount */
?>
<section class="home-hero">
    <div class="container">
        <p class="hero-eyebrow">Autopožičovňa CARENT</p>
        <h1>Prenajmite si vozidlo rýchlo a bez starostí</h1>
        <p class="hero-lead">
            Moderný vozový park od praktických kombi až po športové modely.
            Vyberte si auto online a rezervujte si termín za pár sekúnd.
        </p>

        <div class="hero-actions">
            <a href="<?= $link->url('home.catalog') ?>" class="btn-primary">
                Prezrieť katalóg vozidiel &rarr;
            </a>
            <?php if ($user->isLoggedIn()) : ?>
                <a href="<?= $link->url('reservation.index') ?>" class="btn-outline-light">
                    <?= $user->isAdmin() ? 'Všetky rezervácie' : 'Moje rezervácie' ?>
                </a>
            <?php else : ?>
                <a href="<?= $link->url('auth.login') ?>" class="btn-outline-light">
                    Prihlásiť sa
                </a>
            <?php endif; ?>
        </div>

        <div class="hero-stats">
            <div class="hero-stat">
                <strong><?= $carsCount ?></strong>
                <span>vozidiel v ponuke</span>
            </div>
            <div class="hero-stat">
                <strong><?= $categoriesCount ?></strong>
                <span>kategórií vozidiel</span>
            </div>
            <div class="hero-stat">
                <strong>24/7</strong>
                <span>online rezervácia</span>
            </div>
        </div>
    </div>
</section>

<section class="home-featured">
    <div class="container">
        <div class="catalog-toolbar">
            <div>
                <h2 class="home-section-title">Najnovšie vozidlá v ponuke</h2>
                <p class="home-section-subtitle">Výber aktuálne dostupných áut z nášho katalógu</p>
            </div>
            <a href="<?= $link->url('home.catalog') ?>" class="btn-text">
                Zobraziť celý katalóg &rarr;
            </a>
        </div>

        <div class="car-grid">
            <?php foreach ($featuredCars as $car) : ?>
                <?php
                $category = $car->getCategory();
                $categoryName = $category !== null ? $category->getName() : 'Osobné auto';
                ?>
                <article class="car-card">
                    <div class="car-image-wrapper">
                        <img src="<?= e($car->getImage()) ?>"
                             alt="<?= e($car->getTitle()) ?>"
                             class="car-image">
                    </div>
                    <div class="car-body">
                        <h3 class="car-title"><?= e($car->getTitle()) ?></h3>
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
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="o-nas" class="home-info">
    <div class="container">
        <div class="home-info-grid">
            <article class="info-card">
                <h2>O nás</h2>
                <p>
                    CARENT poskytuje krátkodobý aj dlhodobý prenájom spoľahlivých a pravidelne
                    servisovaných vozidiel s jasnými cenami bez skrytých poplatkov.
                </p>
            </article>

            <article id="kontakt" class="info-card">
                <h2>Kontakt a prevádzka</h2>
                <ul class="contact-list">
                    <li><strong>Adresa:</strong> Vysokoškolákov 12, 010 08 Žilina</li>
                    <li><strong>Telefón:</strong> +421 900 123 456</li>
                    <li><strong>E-mail:</strong> info@carent.sk</li>
                    <li><strong>Otváracie hodiny:</strong> Po – Ne, 08:00 – 20:00</li>
                </ul>
            </article>
        </div>
    </div>
</section>
