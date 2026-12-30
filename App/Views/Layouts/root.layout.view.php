<?php

/** @var string $contentHTML */
/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Http\Request $request */

$currentController = strtolower((string)($_GET['c'] ?? 'home'));
$currentAction = strtolower((string)($_GET['a'] ?? 'index'));
$isHomeIndex = $currentController === 'home' && $currentAction === 'index';
?>
<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CARENT - Autopožičovňa</title>
    <link rel="stylesheet" href="<?= $link->asset('css/style.css') ?>">
    <link rel="icon" type="image/png" href="<?= $link->asset('favicons/carent-logo.png') ?>">
    <script src="<?= $link->asset('js/carent.js') ?>" defer></script>
</head>
<body class="<?= $isHomeIndex ? 'dark-theme' : '' ?>">

<header class="site-header">
    <div class="container header-inner">
        <input type="checkbox" id="menu-toggle" class="menu-checkbox">
        <label for="menu-toggle" class="menu-btn" aria-label="Otvoriť menu">
            <span class="hamburger-icon"></span>
        </label>

        <a href="<?= $link->url('home.index') ?>" class="brand-logo">CARENT</a>

        <div class="header-actions">
            <?php if ($user->isLoggedIn()) : ?>
                <span class="user-badge">
                    <?= e($user->getName()) ?>
                    <?= $user->isAdmin() ? '(Admin)' : '' ?>
                </span>
                <a href="<?= $link->url('auth.logout') ?>" class="btn-outline-light">
                    Odhlásiť sa
                </a>
            <?php else : ?>
                <a href="<?= $link->url('auth.login') ?>" class="btn-outline-light">
                    Prihlásenie
                </a>
                <a href="<?= $link->url('auth.register') ?>" class="btn-outline-light">
                    Registrácia
                </a>
            <?php endif; ?>
        </div>

        <nav class="main-nav">
            <ul class="nav-list">
                <li>
                    <a href="<?= $link->url('home.index') ?>"
                       class="<?= $isHomeIndex ? 'active' : '' ?>">
                        Domov
                    </a>
                </li>
                <li>
                    <a href="<?= $link->url('home.catalog') ?>"
                       class="<?= $currentController === 'home' && $currentAction !== 'index' ? 'active' : '' ?>">
                        Prenájom (Katalóg áut)
                    </a>
                </li>
                <?php if ($user->isLoggedIn()) : ?>
                    <li>
                        <a href="<?= $link->url('reservation.index') ?>"
                           class="<?= $currentController === 'reservation' ? 'active' : '' ?>">
                            <?= $user->isAdmin() ? 'Všetky rezervácie' : 'Moje rezervácie' ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($user->isLoggedIn() && $user->isAdmin()) : ?>
                    <li>
                        <a href="<?= $link->url('category.index') ?>"
                           class="<?= $currentController === 'category' ? 'active' : '' ?>">
                            Správa kategórií
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a href="<?= $link->url('home.index') ?>#o-nas">O nás</a>
                </li>
                <li>
                    <a href="<?= $link->url('home.index') ?>#kontakt">Kontakt</a>
                </li>
                <li class="nav-divider"></li>
                <?php if ($user->isLoggedIn()) : ?>
                    <li>
                        <a href="<?= $link->url('reservation.create') ?>">Nová rezervácia</a>
                    </li>
                    <li>
                        <a href="<?= $link->url('auth.logout') ?>">Odhlásiť sa</a>
                    </li>
                <?php else : ?>
                    <li>
                        <a href="<?= $link->url('auth.login') ?>">Prihlásenie</a>
                    </li>
                    <li>
                        <a href="<?= $link->url('auth.register') ?>">Registrácia</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="main-content">
    <?= $contentHTML ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <a href="<?= $link->url('home.index') ?>" class="brand-logo">CARENT</a>

        <ul class="footer-links">
            <li><a href="<?= $link->url('home.catalog') ?>">Prenájom</a></li>
            <?php if ($user->isLoggedIn()) : ?>
                <li><a href="<?= $link->url('reservation.index') ?>">Rezervácie</a></li>
            <?php endif; ?>
            <li><a href="<?= $link->url('home.index') ?>#o-nas">O nás</a></li>
            <li><a href="<?= $link->url('home.index') ?>#kontakt">Kontakt</a></li>
        </ul>

        <p class="footer-copy">&copy; <?= date('Y') ?> CARENT</p>
    </div>
</footer>

</body>
</html>
