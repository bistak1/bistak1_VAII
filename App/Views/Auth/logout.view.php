<?php

/** @var \Framework\Support\LinkGenerator $link */
?>
<section class="filter-section">
    <div class="container">
        <div class="section-heading">
            <h1>Boli ste úspešne odhlásený</h1>
            <p>Vaša relácia bola ukončená.</p>
        </div>

        <div class="filter-actions">
            <a href="<?= $link->url('auth.login') ?>" class="btn-dark">
                Znova sa prihlásiť
            </a>
            <a href="<?= $link->url('home.catalog') ?>" class="btn-text">
                Pokračovať do katalógu áut
            </a>
        </div>
    </div>
</section>
