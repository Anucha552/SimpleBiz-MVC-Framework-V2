<?php

use App\Helpers\FormHelper;
use App\Helpers\SeoHelper;
use App\Helpers\UrlHelper;

if (SeoHelper::canonical() === null) {
    SeoHelper::setCanonical(UrlHelper::current(false));
}

?>

<!DOCTYPE html>
<html lang="en-th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <?= FormHelper::csrfMeta() ?>
    <link rel="icon" type="image/png" href="<?= UrlHelper::assetVersioned('assets/img/logo/logo.png'); ?>">
    <link rel="stylesheet" href="<?= UrlHelper::assetVersioned('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= UrlHelper::assetVersioned('assets/css/spa/spa.css') ?>">
    <?= SeoHelper::renderMetaTags($this->yield('title', 'SimpleBiz Application')) ?>
    <?= SeoHelper::renderJsonLd() ?>
</head>
<body class="d-flex flex-column min-vh-100">
    <header>
        <nav class="navbar navbar-expand-sm navbar-dark bg-dark">
            <div class="container-fluid">
                <a class="navbar-brand" href="<?= UrlHelper::to('/') ?>" data-spa data-spa-scroll="top">SimpleBiz</a>
            </div>
        </nav>
    </header>

    <main class="flex-fill my-4">
        <div class="container">
            <!-- REQUIRED: SPA root -->
            <div id="app-content">
                <?= $this->yield('content') ?>
            </div>
        </div>
    </main>

    <script src="<?= UrlHelper::assetVersioned('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/ui.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/core.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/loader.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/router.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/forms.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/api.js') ?>"></script>
    <script src="<?= UrlHelper::assetVersioned('assets/js/spa/index.js') ?>"></script>
</body>
</html>
