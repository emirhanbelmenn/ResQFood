<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';
$sayfaBaslik = $sayfaBaslik ?? 'ResQFood - Sıfır Atık Gıda Kurtarma Platformu';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= temizle($sayfaBaslik) ?></title>
    <script>
    if (localStorage.getItem('resqfood_tema') === 'dark') {
        document.documentElement.setAttribute('data-bs-theme', 'dark');
    }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-resq sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-leaf-fill text-success"></i>
            <span>Res<span class="logo-q">Q</span>Food</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#anaMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="anaMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link fw-medium" href="index.php">Keşfet</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium" href="iletisim.php">İletişim</a>
                </li>
                <?php if (kullaniciRolu() === 'satici'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-success" href="satici_panel.php">
                            <i class="bi bi-shop me-1"></i>İşletme Paneli
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (kullaniciRolu() === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-danger" href="admin_panel.php">
                            <i class="bi bi-shield-check me-1"></i>Admin Paneli
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (girisYapmisMi()): ?>
                    <?php if (kullaniciRolu() === 'alici'): ?>
                        <a href="sepet.php" class="btn btn-outline-yesil position-relative">
                            <i class="bi bi-bag-heart"></i> Sepet
                            <?php if (sepetAdet() > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?= sepetAdet() ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="favorilerim.php" class="btn btn-light border" title="Favorilerim">
                            <i class="bi bi-heart-fill text-danger me-1"></i>Favoriler
                        </a>
                        <a href="siparislerim.php" class="btn btn-light border">
                            <i class="bi bi-receipt me-1"></i>Siparişlerim
                        </a>
                    <?php endif; ?>
                    <a href="profil.php" class="btn btn-light border btn-sm d-inline-flex align-items-center gap-1 ms-1" title="Profilim ve Şifre Değiştir">
                        <i class="bi bi-person-circle text-success"></i>
                        <span class="d-none d-md-inline"><?= temizle($_SESSION['kullanici']['ad_soyad']) ?></span>
                    </a>
                    <a href="cikis.php" class="btn btn-outline-secondary btn-sm">Çıkış</a>
                <?php else: ?>
                    <a href="giris.php" class="btn btn-outline-yesil">Giriş Yap</a>
                    <a href="kayit.php" class="btn btn-yesil">Kayıt Ol</a>
                <?php endif; ?>

                <button type="button" id="temaBtn" class="tema-switch ms-1" onclick="temaDegistir()" title="Aydınlık / Karanlık Mod" aria-label="Tema Değiştir">
                    <i class="bi bi-sun-fill tema-ikon-gunes"></i>
                    <i class="bi bi-moon-stars-fill tema-ikon-ay"></i>
                    <span class="tema-topuz"></span>
                </button>
            </div>
        </div>
    </div>
</nav>
<main class="py-4">
<div class="container">
<?= mesajGoster() ?>