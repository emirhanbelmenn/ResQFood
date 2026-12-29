<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

if (girisYapmisMi()) {
    header('Location: index.php');
    exit;
}

$seciliTip = ($_GET['tip'] ?? 'alici') === 'satici' ? 'satici' : 'alici';
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = $_POST['sifre'] ?? '';

    if ($email === '' || $sifre === '') {
        $hata = 'E-posta ve şifre alanları boş bırakılamaz.';
    } else {
        $sorgu = $db->prepare('SELECT * FROM kullanicilar WHERE email = ?');
        $sorgu->execute([$email]);
        $kullanici = $sorgu->fetch();

        if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
            $_SESSION['kullanici'] = [
                'id' => $kullanici['id'],
                'ad_soyad' => $kullanici['ad_soyad'],
                'email' => $kullanici['email'],
                'rol' => $kullanici['rol'],
                'isletme_adi' => $kullanici['isletme_adi'],
                'onayli_mi' => $kullanici['onayli_mi']
            ];

            mesajEkle('success', 'Hoş geldin, ' . $kullanici['ad_soyad'] . '!');
            if ($kullanici['rol'] === 'admin') {
                header('Location: admin_panel.php');
            } elseif ($kullanici['rol'] === 'satici') {
                header('Location: satici_panel.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $hata = 'E-posta veya şifre hatalı.';
        }
    }
}

$sayfaBaslik = 'Giriş Yap - ResQFood';
require_once 'ust.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="text-center mb-4">
                <h3 class="fw-bold mb-1">Tekrar Hoş Geldin</h3>
                <p class="text-muted small mb-0">ResQFood hesabına giriş yap</p>
            </div>

            <div class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4">
                <a class="nav-link <?= $seciliTip === 'alici' ? 'active bg-success' : 'text-dark' ?>" href="giris.php?tip=alici">
                    <i class="bi bi-person me-1"></i>Tüketici Girişi
                </a>
                <a class="nav-link <?= $seciliTip === 'satici' ? 'active bg-success' : 'text-dark' ?>" href="giris.php?tip=satici">
                    <i class="bi bi-shop me-1"></i>İşletme Girişi
                </a>
            </div>

            <?php if ($hata !== ''): ?>
                <div class="alert alert-danger"><?= temizle($hata) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-medium">E-posta</label>
                    <input type="email" name="email" class="form-control" value="<?= temizle($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Şifre</label>
                    <input type="password" name="sifre" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-yesil w-100 py-2">Giriş Yap</button>
            </form>

            <div class="text-center mt-3 small">
                Hesabın yok mu? <a href="kayit.php?tip=<?= $seciliTip ?>" class="text-success fw-semibold text-decoration-none">Hemen Kayıt Ol</a>
            </div>

            <div class="bg-light rounded-3 p-3 mt-4 small text-muted">
                <div class="fw-semibold text-dark mb-1">Test Hesapları (Şifre: 123456)</div>
                <div>Alıcı: <code>alici@resqfood.com</code></div>
                <div>Satıcı: <code>firin@resqfood.com</code></div>
                <div>Admin: <code>admin@resqfood.com</code></div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'alt.php'; ?>