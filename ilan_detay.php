<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

$id = (int) ($_GET['id'] ?? 0);

$sorgu = $db->prepare("SELECT i.*, k.ad AS kategori_adi, u.isletme_adi, u.isletme_turu, u.sehir, u.ilce, u.adres, u.telefon,
                              (SELECT ROUND(AVG(d.puan), 1) FROM degerlendirmeler d WHERE d.satici_id = i.satici_id) AS ortalama_puan,
                              (SELECT COUNT(*) FROM degerlendirmeler d WHERE d.satici_id = i.satici_id) AS yorum_sayisi
                       FROM ilanlar i
                       JOIN kategoriler k ON k.id = i.kategori_id
                       JOIN kullanicilar u ON u.id = i.satici_id
                       WHERE i.id = ? AND i.durum = 'aktif'");
$sorgu->execute([$id]);
$ilan = $sorgu->fetch();

if (!$ilan) {
    mesajEkle('warning', 'Aradığınız ilan bulunamadı veya yayından kaldırılmış.');
    header('Location: index.php');
    exit;
}

$fiyatBilgi = dinamikFiyatHesapla($ilan);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sepete_ekle'])) {
    if (!girisYapmisMi() || kullaniciRolu() !== 'alici') {
        mesajEkle('warning', 'Sepete ürün eklemek için tüketici hesabıyla giriş yapmalısınız.');
        header('Location: giris.php');
        exit;
    }

    if ($fiyatBilgi['suresi_doldu'] || (int) $ilan['stok'] <= 0) {
        mesajEkle('danger', 'Bu ilanın süresi dolmuş veya stoğu tükenmiştir.');
        header('Location: ilan_detay.php?id=' . $ilan['id']);
        exit;
    }

    $adet = max(1, (int) ($_POST['adet'] ?? 1));
    $mevcutAdet = $_SESSION['sepet'][$ilan['id']] ?? 0;
    $yeniToplam = $mevcutAdet + $adet;

    if ($yeniToplam > (int) $ilan['stok']) {
        $yeniToplam = (int) $ilan['stok'];
        mesajEkle('warning', 'Stok sınırına ulaşıldı; sepetinizdeki adet mevcut stok kadar (' . $yeniToplam . ') ayarlandı.');
    } else {
        mesajEkle('success', 'Ürün sepetinize eklendi!');
    }

    $_SESSION['sepet'][$ilan['id']] = $yeniToplam;
    header('Location: ilan_detay.php?id=' . $ilan['id']);
    exit;
}

$favoriMi = false;
if (girisYapmisMi() && kullaniciRolu() === 'alici') {
    $favKontrol = $db->prepare('SELECT id FROM favoriler WHERE kullanici_id = ? AND ilan_id = ?');
    $favKontrol->execute([(int) $_SESSION['kullanici']['id'], (int) $ilan['id']]);
    $favoriMi = (bool) $favKontrol->fetchColumn();
}

$yorumSorgu = $db->prepare("SELECT d.*, u.ad_soyad
                            FROM degerlendirmeler d
                            JOIN kullanicilar u ON u.id = d.alici_id
                            WHERE d.satici_id = ?
                            ORDER BY d.olusturma_tarihi DESC");
$yorumSorgu->execute([$ilan['satici_id']]);
$yorumlar = $yorumSorgu->fetchAll();

$sayfaBaslik = $ilan['baslik'] . ' - ResQFood';
require_once 'ust.php';
?>

<nav class="mb-3 small">
    <a href="index.php" class="text-success text-decoration-none">
        <i class="bi bi-arrow-left me-1"></i>Tüm İlanlara Dön
    </a>
</nav>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="position-relative">
                <?php if (!empty($ilan['resim']) && file_exists('uploads/' . $ilan['resim'])): ?>
                    <img src="uploads/<?= temizle($ilan['resim']) ?>" class="w-100" style="height: 360px; object-fit: cover;" alt="<?= temizle($ilan['baslik']) ?>">
                <?php else: ?>
                    <div class="gorsel-yok" style="height: 360px; font-size: 5rem;">
                        <i class="bi bi-basket2-fill"></i>
                    </div>
                <?php endif; ?>
                <span class="indirim-rozet fs-6 px-3 py-2">%<?= $fiyatBilgi['indirim_orani'] ?> İndirim</span>
                <?php if (girisYapmisMi() && kullaniciRolu() === 'alici'): ?>
                    <form method="POST" action="favori_islem.php">
                        <input type="hidden" name="ilan_id" value="<?= $ilan['id'] ?>">
                        <input type="hidden" name="donus" value="ilan_detay.php?id=<?= $ilan['id'] ?>">
                        <button type="submit" class="fav-btn <?= $favoriMi ? 'aktif' : '' ?>" title="<?= $favoriMi ? 'Favorilerden Çıkar' : 'Favorilere Ekle' ?>" aria-label="Favori">
                            <i class="bi bi-<?= $favoriMi ? 'heart-fill' : 'heart' ?>"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold text-success mb-3">
                <i class="bi bi-shop me-2"></i>Gel-Al İşletme Bilgileri
            </h6>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                <div class="fw-bold fs-5"><?= temizle($ilan['isletme_adi']) ?></div>
                <div>
                    <?php if ((int) $ilan['yorum_sayisi'] > 0): ?>
                        <?= yildizGoster($ilan['ortalama_puan']) ?>
                        <strong class="ms-1"><?= number_format((float) $ilan['ortalama_puan'], 1, ',', '.') ?> / 5</strong>
                        <span class="small text-muted">(<?= (int) $ilan['yorum_sayisi'] ?>)</span>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border">Henüz puan yok</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="small text-muted mb-2"><?= temizle($ilan['isletme_turu']) ?> • <?= temizle($ilan['ilce']) ?>, <?= temizle($ilan['sehir']) ?></div>
            <div class="small mb-2">
                <i class="bi bi-geo-alt-fill text-success me-1"></i><?= temizle($ilan['adres']) ?>
            </div>
            <?php if (!empty($ilan['telefon'])): ?>
                <div class="small">
                    <i class="bi bi-telephone-fill text-success me-1"></i><?= temizle($ilan['telefon']) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge bg-success-subtle text-success px-3 py-2"><?= temizle($ilan['kategori_adi']) ?></span>
                <span class="badge bg-<?= $fiyatBilgi['renk'] ?>-subtle text-<?= $fiyatBilgi['renk'] === 'warning' ? 'dark' : $fiyatBilgi['renk'] ?> px-3 py-2">
                    <i class="bi bi-graph-down-arrow me-1"></i><?= $fiyatBilgi['kademe'] ?>
                </span>
            </div>

            <h2 class="fw-bold mb-2"><?= temizle($ilan['baslik']) ?></h2>
            <p class="text-secondary mb-4"><?= nl2br(temizle($ilan['aciklama'])) ?></p>

            <div class="bg-light rounded-4 p-3 mb-4">
                <div class="row align-items-center">
                    <div class="col-6">
                        <div class="small text-muted">Normal Fiyat</div>
                        <div class="eski-fiyat fs-6"><?= paraFormat($ilan['normal_fiyat']) ?></div>
                        <div class="guncel-fiyat fs-2"><?= paraFormat($fiyatBilgi['fiyat']) ?></div>
                    </div>
                    <div class="col-6 text-end">
                        <div class="small text-muted mb-1">Son Teslim Süresi</div>
                        <div class="badge bg-dark fs-6 px-3 py-2">
                            <i class="bi bi-clock me-1"></i>
                            <span data-bitis="<?= strtotime($ilan['bitis_zamani']) ?>"><?= kalanSureYaz($ilan['bitis_zamani']) ?></span>
                        </div>
                        <div class="small text-muted mt-1">Bitiş: <?= date('d.m.Y H:i', strtotime($ilan['bitis_zamani'])) ?></div>
                    </div>
                </div>
            </div>

            <div class="border rounded-4 p-3 mb-4 small">
                <div class="fw-bold mb-2 text-success">
                    <i class="bi bi-lightning-charge me-1"></i>Dinamik Fiyatlandırma Özeti
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Başlangıç İndirimli Fiyatı (4+ saat)</span>
                    <strong><?= paraFormat($ilan['baslangic_fiyat']) ?></strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Şu Anki Dinamik Fiyat</span>
                    <strong class="text-success"><?= paraFormat($fiyatBilgi['fiyat']) ?></strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">En Düşük Taban Fiyat (Son 1 saat)</span>
                    <strong><?= paraFormat($ilan['en_dusuk_fiyat']) ?></strong>
                </div>
                <div class="d-flex justify-content-between pt-2">
                    <span class="text-muted">Kurtarılacak Tahmini Gıda</span>
                    <strong class="text-success"><?= number_format((float) $ilan['agirlik_kg'], 2, ',', '.') ?> kg / adet</strong>
                </div>
            </div>

            <?php if ($fiyatBilgi['suresi_doldu'] || (int) $ilan['stok'] <= 0): ?>
                <div class="alert alert-secondary mb-0 text-center">
                    Bu ilanın süresi dolmuş veya stoğu tükenmiştir.
                </div>
            <?php elseif (!girisYapmisMi()): ?>
                <a href="giris.php" class="btn btn-yesil w-100 py-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Satın Almak İçin Giriş Yap
                </a>
            <?php elseif (kullaniciRolu() !== 'alici'): ?>
                <div class="alert alert-info mb-0 small">
                    Sipariş oluşturma işlemi sadece tüketici (alıcı) hesaplarıyla yapılabilir.
                </div>
            <?php else: ?>
                <form method="POST" class="row g-2 align-items-center">
                    <div class="col-4">
                        <label class="form-label small text-muted mb-1">Adet (Stok: <?= (int) $ilan['stok'] ?>)</label>
                        <input type="number" name="adet" class="form-control form-control-lg text-center" value="1" min="1" max="<?= (int) $ilan['stok'] ?>" required>
                    </div>
                    <div class="col-8">
                        <label class="form-label small d-block mb-1">&nbsp;</label>
                        <button type="submit" name="sepete_ekle" class="btn btn-yesil btn-lg w-100">
                            <i class="bi bi-bag-plus me-2"></i>Sepete Ekle
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h5 class="fw-bold mb-0">
            <i class="bi bi-star-fill text-warning me-2"></i>İşletme Değerlendirmeleri
        </h5>
        <?php if ((int) $ilan['yorum_sayisi'] > 0): ?>
            <div class="small">
                Ortalama Puan: <?= yildizGoster($ilan['ortalama_puan']) ?>
                <strong><?= number_format((float) $ilan['ortalama_puan'], 1, ',', '.') ?> / 5</strong>
                <span class="text-muted">(<?= (int) $ilan['yorum_sayisi'] ?> değerlendirme)</span>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($yorumlar)): ?>
        <div class="text-muted small">Bu işletme için henüz değerlendirme yapılmamış.</div>
    <?php else: ?>
        <?php foreach ($yorumlar as $y): ?>
            <div class="border-top pt-3 mt-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div class="fw-semibold">
                        <i class="bi bi-person-circle text-success me-1"></i><?= temizle($y['ad_soyad']) ?>
                    </div>
                    <div class="small text-muted"><?= date('d.m.Y H:i', strtotime($y['olusturma_tarihi'])) ?></div>
                </div>
                <div class="mb-1">
                    <?= yildizGoster($y['puan']) ?>
                    <strong class="small ms-1"><?= (int) $y['puan'] ?>/5</strong>
                </div>
                <?php if (!empty($y['yorum'])): ?>
                    <p class="small text-secondary mb-0"><?= nl2br(temizle($y['yorum'])) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'alt.php'; ?>