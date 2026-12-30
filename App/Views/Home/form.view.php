<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Car $car */
/** @var \App\Models\Category[] $categories */
/** @var string[] $errors */

$isEdit = $car->getId() !== null;
$currentImage = $car->getImage();
$isExternalUrl = preg_match('/^https?:\/\//i', $currentImage) === 1;
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1><?= $isEdit ? 'Upraviť vozidlo' : 'Pridať nové vozidlo' ?></h1>
            <p>Vyplňte údaje o vozidle pre uloženie do databázy</p>
        </div>

        <?php if (!empty($errors)) : ?>
            <ul class="auth-alert">
                <?php foreach ($errors as $error) : ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="filter-form"
              action="<?= $link->url('home.save') ?>"
              method="post"
              enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $car->getId() ?>">

            <div class="filter-grid">
                <div class="form-group">
                    <label for="title">Názov vozidla</label>
                    <input type="text" id="title" name="title" minlength="2" maxlength="100" required
                           value="<?= e($car->getTitle()) ?>"
                           placeholder="napr. Audi RS6 Avant 2022">
                </div>

                <div class="form-group">
                    <label for="category_id">Kategória vozidla</label>
                    <select id="category_id" name="category_id" required>
                        <?php foreach ($categories as $category) : ?>
                            <option value="<?= $category->getId() ?>"
                                    <?= $car->getCategoryId() === $category->getId() ? 'selected' : '' ?>>
                                <?= e($category->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="price">Cena za deň (€)</label>
                    <input type="number" step="0.01" min="1" max="10000" id="price" name="price" required
                           value="<?= $car->getPrice() > 0 ? $car->getPrice() : '' ?>"
                           placeholder="napr. 145.00">
                </div>

                <div class="form-group">
                    <label for="mileage">Nájazd (km)</label>
                    <input type="number" min="0" max="1000000" id="mileage" name="mileage" required
                           value="<?= $car->getMileage() ?>">
                </div>

                <div class="form-group">
                    <label for="transmission">Prevodovka</label>
                    <select id="transmission" name="transmission" required>
                        <option value="Automat"
                                <?= $car->getTransmission() === 'Automat' ? 'selected' : '' ?>>
                            Automatická
                        </option>
                        <option value="Manuál"
                                <?= $car->getTransmission() === 'Manuál' ? 'selected' : '' ?>>
                            Manuálna
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="seats">Počet miest</label>
                    <input type="number" id="seats" name="seats" min="1" max="9" required
                           value="<?= $car->getSeats() ?>">
                </div>

                <div class="form-group">
                    <label for="feature">Špecifikácia / Výbava</label>
                    <input type="text" id="feature" name="feature" minlength="2" maxlength="100" required
                           value="<?= e($car->getFeature()) ?>"
                           placeholder="napr. Quattro 4x4">
                </div>

                <div class="form-group form-group-full">
                    <label for="image_file">Nahrať obrázok vozidla (JPG, PNG, WebP – max. 5 MB)</label>
                    <input type="file" id="image_file" name="image_file"
                           accept="image/jpeg,image/png,image/webp">
                </div>

                <div class="form-group form-group-full">
                    <label for="image">Alebo URL adresa obrázka (voliteľné, ak nahrávate súbor)</label>
                    <input type="url" id="image" name="image" maxlength="500"
                           value="<?= $isExternalUrl ? e($currentImage) : '' ?>"
                           placeholder="https://images.unsplash.com/...">
                    <?php if ($isEdit && $currentImage !== '') : ?>
                        <div class="current-image-preview">
                            <span>Aktuálny obrázok (nechajte obe polia prázdne pre zachovanie):</span>
                            <img src="<?= e($currentImage) ?>" alt="<?= e($car->getTitle()) ?>">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-dark">
                    <?= $isEdit ? 'Uložiť zmeny' : 'Pridať vozidlo' ?>
                </button>
                <a href="<?= $link->url('home.catalog') ?>" class="btn-text">Zrušiť</a>
            </div>
        </form>
    </div>
</section>
