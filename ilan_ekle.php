<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['satici']);

$saticiId = (int) $_SESSION['kullanici']['id'];
$onaySorgu = $db->prepare('SELECT onayli_mi FROM kullanicilar WHERE id = ?');
$onaySorgu->execute([$saticiId]);
if ((int) $onaySorgu->fetchColumn() !== 1) {
    mesajEkle('warning', 'İlan eklemek için işletmenizin yönetici tarafından onaylanması gerekir.');
    header('Location: satici_panel.php');
    exit;
}

$duzenleId = (int) ($_GET['id'] ?? 0);
$mevcut = null;

if ($duzenleId > 0) {
    $bul = $db->prepare('SELECT * FROM ilanlar WHERE id = ? AND satici_id = ?');
    $bul->execute([$duzenleId, $saticiId]);
    $mevcut = $bul->fetch();
    if (!$mevcut) {
        mesajEkle('danger', 'Düzenlenecek ilan bulunamadı.');
        header('Location: satici_panel.php');
        exit;
    }
}

$kategoriler = $db->query('SELECT * FROM kategoriler ORDER BY ad ASC')->fetchAll();
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik = trim($_POST['baslik'] ?? '');
    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
    $aciklama = trim($_POST['aciklama'] ?? '');
    $normalFiyat = (float) ($_POST['normal_fiyat'] ?? 0);
    $baslangicFiyat = (float) ($_POST['baslangic_fiyat'] ?? 0);
    $enDusukFiyat = (float) ($_POST['en_dusuk_fiyat'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? 1);
    $agirlikKg = (float) ($_POST['agirlik_kg'] ?? 0.5);
    $bitisInput = trim($_POST['bitis_zamani'] ?? '');
    $bitisZamani = $bitisInput !== '' ? date('Y-m-d H:i:s', strtotime($bitisInput)) : '';

    if ($baslik === '' || $kategoriId <= 0 || $aciklama === '' || $bitisZamani === '') {
        $hata = 'Lütfen tüm zorunlu alanları doldurun.';
    } elseif ($enDusukFiyat <= 0 || $baslangicFiyat < $enDusukFiyat || $normalFiyat < $baslangicFiyat) {
        $hata = 'Fiyat sıralaması şu şekilde olmalıdır: Normal Fiyat >= Başlangıç Fiyatı >= En Düşük Fiyat > 0';
    } elseif ($stok < 0) {
        $hata = 'Stok 0 veya daha büyük olmalıdır.';
    } else {
        $resimAdi = $mevcut['resim'] ?? null;

        if (!empty($_FILES['resim']['name'])) {
            $izinliler = ['jpg', 'jpeg', 'png', 'webp'];
            $uzanti = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
            if (!in_array($uzanti, $izinliler, true)) {
                $hata = 'Sadece JPG, PNG veya WEBP formatında fotoğraf yükleyebilirsiniz.';
            } elseif ($_FILES['resim']['size'] > 5 * 1024 * 1024) {
                $hata = 'Fotoğraf boyutu en fazla 5 MB olabilir.';
            } else {
                $yeniAd = uniqid('ilan_') . '.' . $uzanti;
                if (move_uploaded_file($_FILES['resim']['tmp_name'], 'uploads/' . $yeniAd)) {
                    $resimAdi = $yeniAd;
                } else {
                    $hata = 'Fotoğraf yüklenirken bir hata oluştu.';
                }
            }
        }

        if ($hata === '') {
            if ($mevcut) {
                $guncelle = $db->prepare('UPDATE ilanlar SET kategori_id = ?, baslik = ?, aciklama = ?, resim = ?, normal_fiyat = ?, baslangic_fiyat = ?, en_dusuk_fiyat = ?, stok = ?, agirlik_kg = ?, bitis_zamani = ? WHERE id = ? AND satici_id = ?');
                $guncelle->execute([
                    $kategoriId,
                    $baslik,
                    $aciklama,
                    $resimAdi,
                    $normalFiyat,
                    $baslangicFiyat,
                    $enDusukFiyat,
                    $stok,
                    $agirlikKg,
                    $bitisZamani,
                    $mevcut['id'],
                    $saticiId
                ]);
                mesajEkle('success', 'İlanınız başarıyla güncellendi!');
            } else {
                $ekle = $db->prepare('INSERT INTO ilanlar (satici_id, kategori_id, baslik, aciklama, resim, normal_fiyat, baslangic_fiyat, en_dusuk_fiyat, stok, agirlik_kg, bitis_zamani) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ekle->execute([
                    $saticiId,
                    $kategoriId,
                    $baslik,
                    $aciklama,
                    $resimAdi,
                    $normalFiyat,
                    $baslangicFiyat,
                    $enDusukFiyat,
                    $stok,
                    $agirlikKg,
                    $bitisZamani
                ]);
                mesajEkle('success', 'Yeni gıda ilanınız yayına alındı!');
            }
            header('Location: satici_panel.php');
            exit;
        }
    }
}

$varsayilanBitis = $mevcut
    ? date('Y-m-d\TH:i', strtotime($mevcut['bitis_zamani']))
    : date('Y-m-d\TH:i', strtotime('+4 hours'));

$sayfaBaslik = ($mevcut ? 'İlanı Düzenle' : 'Yeni İlan Ekle') . ' - ResQFood';
require_once 'ust.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="fw-bold mb-0">
                <i class="bi bi-<?= $mevcut ? 'pencil-square' : 'plus-circle' ?> text-success me-2"></i>
                <?= $mevcut ? 'İlanı Düzenle' : 'Yeni Gıda İlanı Ekle' ?>
            </h3>
            <a href="satici_panel.php" class="btn btn-outline-secondary btn-sm">Panele Dön</a>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <?php if ($hata !== ''): ?>
                <div class="alert alert-danger"><?= temizle($hata) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-medium">İlan Başlığı *</label>
                        <input type="text" name="baslik" class="form-control" placeholder="Örn: Gün Sonu Karışık Poğaça Paketi" value="<?= temizle($_POST['baslik'] ?? $mevcut['baslik'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Kategori *</label>
                        <select name="kategori_id" class="form-select" required>
                            <option value="">Seçiniz</option>
                            <?php $seciliKat = (int) ($_POST['kategori_id'] ?? $mevcut['kategori_id'] ?? 0); ?>
                            <?php foreach ($kategoriler as $kat): ?>
                                <option value="<?= $kat['id'] ?>" <?= $seciliKat === (int) $kat['id'] ? 'selected' : '' ?>>
                                    <?= temizle($kat['ad']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-medium">Ürün Açıklaması *</label>
                        <textarea name="aciklama" class="form-control" rows="3" placeholder="Paket içeriğini, tazelik ve saklama bilgilerini yazın..." required><?= temizle($_POST['aciklama'] ?? $mevcut['aciklama'] ?? '') ?></textarea>
                    </div>

                    <div class="col-12">
                        <div class="bg-success-subtle rounded-3 p-3 small text-success">
                            <i class="bi bi-graph-down-arrow me-1"></i>
                            <strong>Dinamik Fiyat Kuralı:</strong> Ürün başlangıç fiyatıyla yayına girer; son 4, 2 ve 1 saate girildikçe fiyat otomatik olarak <strong>En Düşük (Taban) Fiyata</strong> doğru düşer.
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Normal Fiyat (₺) *</label>
                        <input type="number" step="0.01" min="1" name="normal_fiyat" class="form-control" value="<?= temizle($_POST['normal_fiyat'] ?? $mevcut['normal_fiyat'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Başlangıç İndirimli (₺) *</label>
                        <input type="number" step="0.01" min="1" name="baslangic_fiyat" class="form-control" value="<?= temizle($_POST['baslangic_fiyat'] ?? $mevcut['baslangic_fiyat'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">En Düşük / Taban (₺) *</label>
                        <input type="number" step="0.01" min="1" name="en_dusuk_fiyat" class="form-control" value="<?= temizle($_POST['en_dusuk_fiyat'] ?? $mevcut['en_dusuk_fiyat'] ?? '') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-medium">Stok Adedi *</label>
                        <input type="number" min="0" name="stok" class="form-control" value="<?= temizle($_POST['stok'] ?? $mevcut['stok'] ?? '5') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Tahmini Ağırlık (kg) *</label>
                        <input type="number" step="0.1" min="0.1" name="agirlik_kg" class="form-control" value="<?= temizle($_POST['agirlik_kg'] ?? $mevcut['agirlik_kg'] ?? '0.5') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-medium">Son Teslim Zamanı *</label>
                        <input type="datetime-local" name="bitis_zamani" class="form-control" value="<?= temizle($_POST['bitis_zamani'] ?? $varsayilanBitis) ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-medium">Ürün Fotoğrafı (İsteğe Bağlı — JPG, PNG, WEBP)</label>
                        <input type="file" name="resim" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <?php if (!empty($mevcut['resim']) && file_exists('uploads/' . $mevcut['resim'])): ?>
                            <div class="mt-2">
                                <img src="uploads/<?= temizle($mevcut['resim']) ?>" style="height: 80px; border-radius: 8px;" alt="Mevcut görsel">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-yesil px-4 py-2">
                        <i class="bi bi-check-lg me-1"></i><?= $mevcut ? 'Değişiklikleri Kaydet' : 'İlanı Yayınla' ?>
                    </button>
                    <a href="satici_panel.php" class="btn btn-light border px-4 py-2">İptal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'alt.php'; ?>