<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var string[] $errors */
/** @var string $name */
/** @var string $email */
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1>Registrácia zákazníka</h1>
            <p>Vytvorte si účet pre online rezerváciu vozidiel</p>
        </div>

        <?php if (!empty($errors)) : ?>
            <ul class="auth-alert">
                <?php foreach ($errors as $error) : ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form class="filter-form" action="<?= $link->url('auth.register') ?>" method="post">
            <div class="filter-grid">
                <div class="form-group">
                    <label for="name">Meno a priezvisko</label>
                    <input type="text" id="name" name="name" required
                           value="<?= e($name ?? '') ?>"
                           placeholder="napr. Ján Novák">
                </div>

                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required
                           value="<?= e($email ?? '') ?>"
                           placeholder="napr. jan.novak@example.com">
                </div>

                <div class="form-group">
                    <label for="password">Heslo (min. 6 znakov)</label>
                    <input type="password" id="password" name="password" minlength="6" required
                           placeholder="Zadajte heslo">
                </div>

                <div class="form-group">
                    <label for="password_confirm">Potvrdenie hesla</label>
                    <input type="password" id="password_confirm" name="password_confirm"
                           minlength="6" required
                           placeholder="Zopakujte heslo">
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-dark">Vytvoriť účet</button>
                <a href="<?= $link->url('auth.login') ?>" class="btn-text">
                    Už máte účet? Prihláste sa
                </a>
            </div>
        </form>
    </div>
</section>
