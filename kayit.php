<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

if (girisYapmisMi()) {
    header('Location: index.php');
    exit;
}

$seciliTip = ($_GET['tip'] ?? $_POST['rol'] ?? 'alici') === 'satici' ? 'satici' : 'alici';
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rol = ($_POST['rol'] ?? 'alici') === 'satici' ? 'satici' : 'alici';
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sehir = trim($_POST['sehir'] ?? '');
    $ilce = trim($_POST['ilce'] ?? '');
    $isletmeAdi = trim($_POST['isletme_adi'] ?? '');
    $isletmeTuru = trim($_POST['isletme_turu'] ?? '');
    $adres = trim($_POST['adres'] ?? '');

    if ($adSoyad === '' || $email === '' || $sifre === '' || $sehir === '' || $ilce === '') {
        $hata = 'Lütfen tüm zorunlu alanları doldurun.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi girin.';
    } elseif (strlen($sifre) < 6) {
        $hata = 'Şifre en az 6 karakter olmalıdır.';
    } elseif ($rol === 'satici' && ($isletmeAdi === '' || $isletmeTuru === '' || $adres === '')) {
        $hata = 'İşletme adı, türü ve açık adres alanları zorunludur.';
    } else {
        $kontrol = $db->prepare('SELECT id FROM kullanicilar WHERE email = ?');
        $kontrol->execute([$email]);
        if ($kontrol->fetch()) {
            $hata = 'Bu e-posta adresi ile zaten bir hesap kayıtlı.';
        } else {
            $hashliSifre = password_hash($sifre, PASSWORD_DEFAULT);
            $onayliMi = $rol === 'satici' ? 0 : 1;

            $ekle = $db->prepare('INSERT INTO kullanicilar (ad_soyad, email, sifre, telefon, rol, sehir, ilce, isletme_adi, isletme_turu, adres, onayli_mi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $ekle->execute([
                $adSoyad,
                $email,
                $hashliSifre,
                $telefon,
                $rol,
                $sehir,
                $ilce,
                $rol === 'satici' ? $isletmeAdi : null,
                $rol === 'satici' ? $isletmeTuru : null,
                $rol === 'satici' ? $adres : null,
                $onayliMi
            ]);

            if ($rol === 'satici') {
                mesajEkle('success', 'İşletme kaydınız alındı! Giriş yapabilirsiniz; yönetici onayından sonra ilan yayınlayabileceksiniz.');
            } else {
                mesajEkle('success', 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.');
            }
            header('Location: giris.php?tip=' . $rol);
            exit;
        }
    }
}

$sayfaBaslik = 'Kayıt Ol - ResQFood';
require_once 'ust.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-7 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="text-center mb-4">
                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-2">
                    <i class="bi bi-leaf-fill me-1"></i>Sıfır Atık Ailesine Katıl
                </span>
                <h3 class="fw-bold mb-1">Hesap Oluştur</h3>
                <p class="text-muted small mb-0">Hesap türünü seçerek saniyeler içinde kayıt ol</p>
            </div>

            <div class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4">
                <a class="nav-link <?= $seciliTip === 'alici' ? 'active bg-success' : 'text-dark' ?>" href="kayit.php?tip=alici">
                    <i class="bi bi-person me-1"></i>Tüketici (Alıcı)
                </a>
                <a class="nav-link <?= $seciliTip === 'satici' ? 'active bg-success' : 'text-dark' ?>" href="kayit.php?tip=satici">
                    <i class="bi bi-shop me-1"></i>İşletme (Satıcı)
                </a>
            </div>

            <?php if ($hata !== ''): ?>
                <div class="alert alert-danger"><?= temizle($hata) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="rol" value="<?= $seciliTip ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Ad Soyad *</label>
                        <input type="text" name="ad_soyad" class="form-control" value="<?= temizle($_POST['ad_soyad'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Telefon</label>
                        <input type="text" name="telefon" class="form-control" placeholder="05xx xxx xx xx" value="<?= temizle($_POST['telefon'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">E-posta *</label>
                        <input type="email" name="email" class="form-control" value="<?= temizle($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Şifre (En az 6 karakter) *</label>
                        <input type="password" name="sifre" class="form-control" minlength="6" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Şehir *</label>
                        <input type="text" name="sehir" class="form-control" placeholder="Örn: Amasya" value="<?= temizle($_POST['sehir'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">İlçe *</label>
                        <input type="text" name="ilce" class="form-control" placeholder="Örn: Merkez" value="<?= temizle($_POST['ilce'] ?? '') ?>" required>
                    </div>

                    <?php if ($seciliTip === 'satici'): ?>
                        <div class="col-12">
                            <hr class="my-1">
                            <div class="small fw-semibold text-success mb-2">
                                <i class="bi bi-building me-1"></i>İşletme Bilgileri
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-medium">İşletme Adı *</label>
                            <input type="text" name="isletme_adi" class="form-control" placeholder="Örn: Yıldız Taş Fırını" value="<?= temizle($_POST['isletme_adi'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-medium">İşletme Türü *</label>
                            <select name="isletme_turu" class="form-select" required>
                                <option value="">Seçiniz</option>
                                <option value="Fırın">Fırın</option>
                                <option value="Manav">Manav</option>
                                <option value="Market">Market</option>
                                <option value="Pastane">Pastane</option>
                                <option value="Kafe / Restoran">Kafe / Restoran</option>
                                <option value="Diğer">Diğer</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Açık Adres *</label>
                            <textarea name="adres" class="form-control" rows="2" placeholder="Mahalle, cadde, kapı no..." required><?= temizle($_POST['adres'] ?? '') ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-yesil w-100 py-2 mt-4">
                    <?= $seciliTip === 'satici' ? 'İşletme Hesabı Oluştur' : 'Tüketici Hesabı Oluştur' ?>
                </button>
            </form>

            <div class="text-center mt-3 small">
                Zaten hesabın var mı? <a href="giris.php?tip=<?= $seciliTip ?>" class="text-success fw-semibold text-decoration-none">Giriş Yap</a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'alt.php'; ?>