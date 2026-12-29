<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu();

$kullaniciId = (int) $_SESSION['kullanici']['id'];

$sorgu = $db->prepare('SELECT * FROM kullanicilar WHERE id = ?');
$sorgu->execute([$kullaniciId]);
$kullanici = $sorgu->fetch();

if (!$kullanici) {
    header('Location: cikis.php');
    exit;
}

$bilgiHata = '';
$sifreHata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['bilgi_guncelle'])) {
        $adSoyad = trim($_POST['ad_soyad'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $sehir = trim($_POST['sehir'] ?? '');
        $ilce = trim($_POST['ilce'] ?? '');

        if ($adSoyad === '' || $sehir === '' || $ilce === '') {
            $bilgiHata = 'Ad soyad, şehir ve ilçe alanları boş bırakılamaz.';
        } else {
            $guncelle = $db->prepare('UPDATE kullanicilar SET ad_soyad = ?, telefon = ?, sehir = ?, ilce = ? WHERE id = ?');
            $guncelle->execute([$adSoyad, $telefon, $sehir, $ilce, $kullaniciId]);
            $_SESSION['kullanici']['ad_soyad'] = $adSoyad;
            mesajEkle('success', 'Profil bilgileriniz başarıyla güncellendi.');
            header('Location: profil.php');
            exit;
        }
    }

    if (isset($_POST['sifre_guncelle'])) {
        $mevcutSifre = $_POST['mevcut_sifre'] ?? '';
        $yeniSifre = $_POST['yeni_sifre'] ?? '';
        $yeniSifreTekrar = $_POST['yeni_sifre_tekrar'] ?? '';

        if ($mevcutSifre === '' || $yeniSifre === '' || $yeniSifreTekrar === '') {
            $sifreHata = 'Lütfen tüm şifre alanlarını doldurun.';
        } elseif (!password_verify($mevcutSifre, $kullanici['sifre'])) {
            $sifreHata = 'Mevcut şifreniz hatalı.';
        } elseif (strlen($yeniSifre) < 6) {
            $sifreHata = 'Yeni şifre en az 6 karakter olmalıdır.';
        } elseif ($yeniSifre !== $yeniSifreTekrar) {
            $sifreHata = 'Yeni şifreler birbiriyle eşleşmiyor.';
        } else {
            $yeniHash = password_hash($yeniSifre, PASSWORD_DEFAULT);
            $db->prepare('UPDATE kullanicilar SET sifre = ? WHERE id = ?')->execute([$yeniHash, $kullaniciId]);
            mesajEkle('success', 'Şifreniz başarıyla değiştirildi.');
            header('Location: profil.php');
            exit;
        }
    }
}

$rolEtiket = 'Tüketici (Alıcı)';
$rolRenk = 'success';
if ($kullanici['rol'] === 'satici') {
    $rolEtiket = 'İşletme (Satıcı)';
    $rolRenk = 'warning text-dark';
} elseif ($kullanici['rol'] === 'admin') {
    $rolEtiket = 'Yönetici (Admin)';
    $rolRenk = 'danger';
}

$sayfaBaslik = 'Profilim - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-0"><i class="bi bi-person-circle text-success me-2"></i>Profilim ve Hesap Ayarları</h3>
        <div class="small text-muted">Kişisel bilgilerini ve hesap şifreni buradan güncelleyebilirsin</div>
    </div>
    <?php if ($kullanici['rol'] === 'satici'): ?>
        <a href="satici_panel.php" class="btn btn-outline-yesil btn-sm">
            <i class="bi bi-shop me-1"></i>İşletme Bilgilerini Yönet
        </a>
    <?php elseif ($kullanici['rol'] === 'alici'): ?>
        <a href="siparislerim.php" class="btn btn-outline-yesil btn-sm">
            <i class="bi bi-receipt me-1"></i>Siparişlerim
        </a>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-person-lines-fill text-success me-2"></i>Kişisel Bilgiler</h5>
                <span class="badge bg-<?= $rolRenk ?>"><?= $rolEtiket ?></span>
            </div>

            <?php if ($bilgiHata !== ''): ?>
                <div class="alert alert-danger"><?= temizle($bilgiHata) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Ad Soyad *</label>
                        <input type="text" name="ad_soyad" class="form-control" value="<?= temizle($_POST['ad_soyad'] ?? $kullanici['ad_soyad']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Telefon</label>
                        <input type="text" name="telefon" class="form-control" placeholder="05xx xxx xx xx" value="<?= temizle($_POST['telefon'] ?? $kullanici['telefon'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">E-posta</label>
                        <input type="email" class="form-control" value="<?= temizle($kullanici['email']) ?>" disabled readonly>
                        <div class="form-text">E-posta adresi hesap kimliği olarak kullanıldığı için değiştirilemez.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Şehir *</label>
                        <input type="text" name="sehir" class="form-control" value="<?= temizle($_POST['sehir'] ?? $kullanici['sehir'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">İlçe *</label>
                        <input type="text" name="ilce" class="form-control" value="<?= temizle($_POST['ilce'] ?? $kullanici['ilce'] ?? '') ?>" required>
                    </div>
                </div>
                <button type="submit" name="bilgi_guncelle" class="btn btn-yesil px-4 mt-4">
                    <i class="bi bi-check-lg me-1"></i>Bilgileri Kaydet
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-shield-lock text-turuncu me-2"></i>Şifre Değiştir</h5>

            <?php if ($sifreHata !== ''): ?>
                <div class="alert alert-danger"><?= temizle($sifreHata) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-medium">Mevcut Şifre *</label>
                    <input type="password" name="mevcut_sifre" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Yeni Şifre (En az 6 karakter) *</label>
                    <input type="password" name="yeni_sifre" class="form-control" minlength="6" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-medium">Yeni Şifre (Tekrar) *</label>
                    <input type="password" name="yeni_sifre_tekrar" class="form-control" minlength="6" required>
                </div>
                <button type="submit" name="sifre_guncelle" class="btn btn-turuncu w-100 py-2">
                    <i class="bi bi-key me-1"></i>Şifreyi Güncelle
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'alt.php'; ?>
