<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

$arama = trim($_GET['arama'] ?? '');
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$konum = trim($_GET['konum'] ?? '');
$sirala = $_GET['sirala'] ?? 'sure';

$kategoriler = $db->query('SELECT * FROM kategoriler ORDER BY ad ASC')->fetchAll();

$sql = "SELECT i.*, k.ad AS kategori_adi, u.isletme_adi, u.sehir, u.ilce,
               (SELECT ROUND(AVG(d.puan), 1) FROM degerlendirmeler d WHERE d.satici_id = i.satici_id) AS ortalama_puan,
               (SELECT COUNT(*) FROM degerlendirmeler d WHERE d.satici_id = i.satici_id) AS yorum_sayisi
        FROM ilanlar i
        JOIN kategoriler k ON k.id = i.kategori_id
        JOIN kullanicilar u ON u.id = i.satici_id
        WHERE i.durum = 'aktif'
          AND i.stok > 0
          AND i.bitis_zamani > NOW()
          AND u.onayli_mi = 1";

$params = [];

if ($arama !== '') {
    $sql .= " AND (i.baslik LIKE ? OR i.aciklama LIKE ? OR u.isletme_adi LIKE ?)";
    $aranan = '%' . $arama . '%';
    $params[] = $aranan;
    $params[] = $aranan;
    $params[] = $aranan;
}

if ($kategoriId > 0) {
    $sql .= " AND i.kategori_id = ?";
    $params[] = $kategoriId;
}

if ($konum !== '') {
    $sql .= " AND (u.sehir LIKE ? OR u.ilce LIKE ?)";
    $konumAra = '%' . $konum . '%';
    $params[] = $konumAra;
    $params[] = $konumAra;
}

$sql .= " ORDER BY i.bitis_zamani ASC";

$sorgu = $db->prepare($sql);
$sorgu->execute($params);
$ilanlar = $sorgu->fetchAll();

foreach ($ilanlar as &$ilan) {
    $ilan['fiyat_bilgi'] = dinamikFiyatHesapla($ilan);
}
unset($ilan);

if ($sirala === 'fiyat_artan') {
    usort($ilanlar, function ($a, $b) {
        return $a['fiyat_bilgi']['fiyat'] <=> $b['fiyat_bilgi']['fiyat'];
    });
} elseif ($sirala === 'indirim') {
    usort($ilanlar, function ($a, $b) {
        return $b['fiyat_bilgi']['indirim_orani'] <=> $a['fiyat_bilgi']['indirim_orani'];
    });
} elseif ($sirala === 'puan') {
    usort($ilanlar, function ($a, $b) {
        return (float) ($b['ortalama_puan'] ?? 0) <=> (float) ($a['ortalama_puan'] ?? 0);
    });
}

$favoriIdler = [];
if (girisYapmisMi() && kullaniciRolu() === 'alici') {
    $favSorgu = $db->prepare('SELECT ilan_id FROM favoriler WHERE kullanici_id = ?');
    $favSorgu->execute([(int) $_SESSION['kullanici']['id']]);
    $favoriIdler = array_map('intval', $favSorgu->fetchAll(PDO::FETCH_COLUMN));
}

$aktifIlanSayisi = (int) $db->query("SELECT COUNT(*) FROM ilanlar WHERE durum = 'aktif' AND stok > 0 AND bitis_zamani > NOW()")->fetchColumn();
$isletmeSayisi = (int) $db->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'satici' AND onayli_mi = 1")->fetchColumn();
$kurtarilanKg = (float) $db->query("SELECT COALESCE(SUM(kurtarilan_kg), 0) FROM siparisler WHERE durum != 'iptal'")->fetchColumn();

$sayfaBaslik = 'ResQFood - Gıdayı Kurtar, İsrafı Önle';
require_once 'ust.php';
?>

<div class="hero-alan mb-4">
    <div class="row align-items-center gy-4">
        <div class="col-lg-7">
            <span class="badge hero-rozet px-3 py-2 rounded-pill mb-3">
                <i class="bi bi-recycle me-1"></i>Sıfır Atık Akıllı Gıda Platformu
            </span>
            <h1 class="fw-bold display-6 mb-3">Taze Gıdayı Kurtar, Bütçeni ve Doğayı Koru</h1>
            <p class="mb-4 opacity-75">
                Yerel fırın, manav ve marketlerin gün sonunda kalan taze ürünlerini saat yaklaştıkça düşen dinamik fiyatlarla keşfet ve mağazadan teslim al.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="#ilanlar" class="btn btn-turuncu px-4 py-2">
                    <i class="bi bi-search me-1"></i>İlanları Keşfet
                </a>
                <?php if (!girisYapmisMi()): ?>
                    <a href="kayit.php?tip=satici" class="btn btn-outline-light fw-semibold px-4 py-2 rounded-3">
                        <i class="bi bi-shop me-1"></i>İşletme Olarak Katıl
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="row g-3 text-dark">
                <div class="col-4">
                    <div class="bg-white rounded-4 p-3 text-center h-100 border-bottom border-4 border-success">
                        <div class="fs-4 fw-bold text-success"><?= $aktifIlanSayisi ?></div>
                        <div class="small text-muted">Aktif İlan</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="bg-white rounded-4 p-3 text-center h-100 border-bottom border-4 border-warning">
                        <div class="fs-4 fw-bold text-turuncu"><?= $isletmeSayisi ?></div>
                        <div class="small text-muted">İşletme</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="bg-white rounded-4 p-3 text-center h-100 border-bottom border-4 border-info">
                        <div class="fs-4 fw-bold text-teal"><?= number_format($kurtarilanKg, 1, ',', '.') ?></div>
                        <div class="small text-muted">Kg Kurtarıldı</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card istatistik-kart p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-success-subtle text-success rounded-3 p-2 fs-4">
                    <i class="bi bi-search-heart"></i>
                </div>
                <div>
                    <div class="fw-bold small">1. Fırsatı Keşfet</div>
                    <div class="small text-muted">Yakınındaki işletmelerin taze gün sonu paketlerini gör.</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card istatistik-kart p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning-subtle text-turuncu rounded-3 p-2 fs-4">
                    <i class="bi bi-graph-down-arrow"></i>
                </div>
                <div>
                    <div class="fw-bold small">2. Dinamik Fiyatla Kurtar</div>
                    <div class="small text-muted">Süre azaldıkça düşen fiyatlarla anında sipariş ver.</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card istatistik-kart p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-info-subtle text-teal rounded-3 p-2 fs-4">
                    <i class="bi bi-qr-code-scan"></i>
                </div>
                <div>
                    <div class="fw-bold small">3. Gel-Al Koduyla Teslim Al</div>
                    <div class="small text-muted">6 haneli kodunu mağazada gösterip gıdanı teslim al.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-3 mb-4" id="ilanlar">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="arama" class="form-control border-start-0" placeholder="Ürün veya işletme..." value="<?= temizle($arama) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <select name="kategori" class="form-select">
                <option value="0">Tüm Kategoriler</option>
                <?php foreach ($kategoriler as $kat): ?>
                    <option value="<?= $kat['id'] ?>" <?= $kategoriId === (int) $kat['id'] ? 'selected' : '' ?>>
                        <?= temizle($kat['ad']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-geo-alt text-muted"></i></span>
                <input type="text" name="konum" class="form-control border-start-0" placeholder="Şehir / ilçe" value="<?= temizle($konum) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="sirala" class="form-select">
                <option value="sure" <?= $sirala === 'sure' ? 'selected' : '' ?>>Sırala: Süresi En Az Kalan</option>
                <option value="fiyat_artan" <?= $sirala === 'fiyat_artan' ? 'selected' : '' ?>>Sırala: En Düşük Fiyat</option>
                <option value="indirim" <?= $sirala === 'indirim' ? 'selected' : '' ?>>Sırala: En Yüksek İndirim</option>
                <option value="puan" <?= $sirala === 'puan' ? 'selected' : '' ?>>Sırala: En Yüksek Puan</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-yesil w-100">Filtrele</button>
            <?php if ($arama !== '' || $kategoriId > 0 || $konum !== '' || $sirala !== 'sure'): ?>
                <a href="index.php" class="btn btn-outline-secondary" title="Filtreyi Temizle">
                    <i class="bi bi-x-lg"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Günün Kurtarma Fırsatları</h4>
    <span class="text-muted small"><?= count($ilanlar) ?> aktif ilan listeleniyor</span>
</div>

<?php if (empty($ilanlar)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-basket2 display-4 text-success mb-3"></i>
        <h5 class="fw-bold">Şu an kriterlere uygun aktif ilan bulunamadı</h5>
        <p class="text-muted small mb-0">Filtreleri temizleyebilir veya biraz sonra tekrar kontrol edebilirsin.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($ilanlar as $ilan): ?>
            <?php
            $fiyatBilgi = $ilan['fiyat_bilgi'];
            $favoriMi = in_array((int) $ilan['id'], $favoriIdler, true);
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card ilan-kart h-100">
                    <div class="position-relative">
                        <?php if (!empty($ilan['resim']) && file_exists('uploads/' . $ilan['resim'])): ?>
                            <img src="uploads/<?= temizle($ilan['resim']) ?>" class="ilan-gorsel" alt="<?= temizle($ilan['baslik']) ?>">
                        <?php else: ?>
                            <div class="gorsel-yok">
                                <i class="bi bi-basket2-fill"></i>
                            </div>
                        <?php endif; ?>
                        <span class="indirim-rozet">%<?= $fiyatBilgi['indirim_orani'] ?> İndirim</span>
                        <span class="sure-rozet">
                            <i class="bi bi-clock me-1"></i>
                            <span data-bitis="<?= strtotime($ilan['bitis_zamani']) ?>"><?= kalanSureYaz($ilan['bitis_zamani']) ?></span>
                        </span>
                        <?php if (girisYapmisMi() && kullaniciRolu() === 'alici'): ?>
                            <form method="POST" action="favori_islem.php">
                                <input type="hidden" name="ilan_id" value="<?= $ilan['id'] ?>">
                                <input type="hidden" name="donus" value="index.php">
                                <button type="submit" class="fav-btn <?= $favoriMi ? 'aktif' : '' ?>" title="<?= $favoriMi ? 'Favorilerden Çıkar' : 'Favorilere Ekle' ?>" aria-label="Favori">
                                    <i class="bi bi-<?= $favoriMi ? 'heart-fill' : 'heart' ?>"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success"><?= temizle($ilan['kategori_adi']) ?></span>
                            <span class="badge bg-<?= $fiyatBilgi['renk'] ?>-subtle text-<?= $fiyatBilgi['renk'] === 'warning' ? 'dark' : $fiyatBilgi['renk'] ?>">
                                <?= $fiyatBilgi['kademe'] ?>
                            </span>
                        </div>

                        <h5 class="fw-bold mb-1"><?= temizle($ilan['baslik']) ?></h5>
                        <div class="small text-muted mb-1">
                            <i class="bi bi-shop me-1"></i><?= temizle($ilan['isletme_adi']) ?>
                            <span class="mx-1">•</span>
                            <i class="bi bi-geo-alt me-1"></i><?= temizle($ilan['ilce']) ?>, <?= temizle($ilan['sehir']) ?>
                        </div>
                        <div class="small mb-2">
                            <?php if ((int) $ilan['yorum_sayisi'] > 0): ?>
                                <?= yildizGoster($ilan['ortalama_puan']) ?>
                                <strong class="ms-1"><?= number_format((float) $ilan['ortalama_puan'], 1, ',', '.') ?></strong>
                                <span class="text-muted">(<?= (int) $ilan['yorum_sayisi'] ?>)</span>
                            <?php else: ?>
                                <span class="text-muted"><i class="bi bi-star me-1"></i>Henüz değerlendirilmedi</span>
                            <?php endif; ?>
                        </div>

                        <p class="small text-secondary mb-3 flex-grow-1">
                            <?= temizle(mb_strimwidth($ilan['aciklama'], 0, 95, '...')) ?>
                        </p>

                        <div class="d-flex justify-content-between align-items-end pt-2 border-top">
                            <div>
                                <div class="eski-fiyat"><?= paraFormat($ilan['normal_fiyat']) ?></div>
                                <div class="guncel-fiyat"><?= paraFormat($fiyatBilgi['fiyat']) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted mb-1">Kalan: <strong><?= (int) $ilan['stok'] ?></strong></div>
                                <a href="ilan_detay.php?id=<?= $ilan['id'] ?>" class="btn btn-yesil btn-sm px-3">
                                    İncele <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'alt.php'; ?>
