<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var string|null $message */
/** @var string $email */
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1>Prihlásenie do účtu</h1>
            <p>Prihláste sa pre správu rezervácií a vozidiel CARENT</p>
        </div>

        <?php if (!empty($message)) : ?>
            <p class="auth-alert"><?= e($message) ?></p>
        <?php endif; ?>

        <form class="filter-form" action="<?= $link->url('auth.login') ?>" method="post">
            <div class="filter-grid">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" required
                           value="<?= e($email ?? '') ?>"
                           placeholder="napr. user@carent.sk">
                </div>

                <div class="form-group">
                    <label for="password">Heslo</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Zadajte heslo">
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-dark">Prihlásiť sa</button>
                <a href="<?= $link->url('auth.register') ?>" class="btn-text">
                    Nemáte účet? Zaregistrujte sa
                </a>
            </div>
        </form>
    </div>
</section>
