<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['alici']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['temizle'])) {
        unset($_SESSION['sepet']);
        mesajEkle('info', 'Sepetiniz temizlendi.');
        header('Location: sepet.php');
        exit;
    }

    if (isset($_POST['sil'])) {
        $silId = (int) $_POST['sil'];
        unset($_SESSION['sepet'][$silId]);
        mesajEkle('info', 'Ürün sepetten çıkarıldı.');
        header('Location: sepet.php');
        exit;
    }

    if (isset($_POST['guncelle']) && isset($_POST['adetler']) && is_array($_POST['adetler'])) {
        foreach ($_POST['adetler'] as $ilanId => $yeniAdet) {
            $ilanId = (int) $ilanId;
            $yeniAdet = (int) $yeniAdet;
            if ($yeniAdet <= 0) {
                unset($_SESSION['sepet'][$ilanId]);
            } else {
                $stokSorgu = $db->prepare("SELECT stok FROM ilanlar WHERE id = ? AND durum = 'aktif' AND bitis_zamani > NOW()");
                $stokSorgu->execute([$ilanId]);
                $mevcutStok = (int) $stokSorgu->fetchColumn();
                if ($mevcutStok <= 0) {
                    unset($_SESSION['sepet'][$ilanId]);
                } else {
                    $_SESSION['sepet'][$ilanId] = min($yeniAdet, $mevcutStok);
                }
            }
        }
        mesajEkle('success', 'Sepetiniz güncellendi.');
        header('Location: sepet.php');
        exit;
    }
}

$sepetUrunleri = [];
$toplamTutar = 0;
$toplamNormal = 0;
$toplamKg = 0;

if (!empty($_SESSION['sepet'])) {
    $idler = array_keys($_SESSION['sepet']);
    $yerTutucular = implode(',', array_fill(0, count($idler), '?'));
    $sorgu = $db->prepare("SELECT i.*, u.isletme_adi, u.ilce, u.sehir
                           FROM ilanlar i
                           JOIN kullanicilar u ON u.id = i.satici_id
                           WHERE i.id IN ($yerTutucular) AND i.durum = 'aktif' AND i.stok > 0 AND i.bitis_zamani > NOW()");
    $sorgu->execute($idler);
    $bulunanlar = $sorgu->fetchAll();

    $gecerliIdler = [];
    foreach ($bulunanlar as $ilan) {
        $gecerliIdler[] = (int) $ilan['id'];
        $adet = min((int) $_SESSION['sepet'][$ilan['id']], (int) $ilan['stok']);
        $_SESSION['sepet'][$ilan['id']] = $adet;

        $fiyatBilgi = dinamikFiyatHesapla($ilan);
        $araToplam = $fiyatBilgi['fiyat'] * $adet;
        $normalToplam = (float) $ilan['normal_fiyat'] * $adet;

        $toplamTutar += $araToplam;
        $toplamNormal += $normalToplam;
        $toplamKg += (float) $ilan['agirlik_kg'] * $adet;

        $ilan['sepet_adet'] = $adet;
        $ilan['guncel_fiyat'] = $fiyatBilgi['fiyat'];
        $ilan['ara_toplam'] = $araToplam;
        $ilan['kademe'] = $fiyatBilgi['kademe'];
        $sepetUrunleri[] = $ilan;
    }

    foreach ($idler as $id) {
        if (!in_array((int) $id, $gecerliIdler, true)) {
            unset($_SESSION['sepet'][$id]);
        }
    }
}

$toplamTasarruf = max(0, $toplamNormal - $toplamTutar);

$sayfaBaslik = 'Sepetim - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="bi bi-bag-heart text-success me-2"></i>Sepetim</h3>
    <a href="index.php" class="btn btn-outline-yesil btn-sm">Alışverişe Devam Et</a>
</div>

<?php if (empty($sepetUrunleri)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-bag-x display-4 text-muted mb-3"></i>
        <h5 class="fw-bold">Sepetiniz şu an boş</h5>
        <p class="text-muted small mb-4">Günün indirimli gıda fırsatlarını keşfederek hemen kurtarmaya başlayabilirsin.</p>
        <div>
            <a href="index.php" class="btn btn-yesil px-4">İlanları İncele</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Ürün</th>
                                    <th>Güncel Fiyat</th>
                                    <th style="width: 120px;">Adet</th>
                                    <th>Ara Toplam</th>
                                    <th class="text-end pe-4">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sepetUrunleri as $urun): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <a href="ilan_detay.php?id=<?= $urun['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= temizle($urun['baslik']) ?>
                                            </a>
                                            <div class="small text-muted">
                                                <i class="bi bi-shop me-1"></i><?= temizle($urun['isletme_adi']) ?> • <?= temizle($urun['ilce']) ?>
                                            </div>
                                            <span class="badge bg-success-subtle text-success mt-1"><?= $urun['kademe'] ?></span>
                                        </td>
                                        <td>
                                            <div class="eski-fiyat"><?= paraFormat($urun['normal_fiyat']) ?></div>
                                            <div class="fw-bold text-success"><?= paraFormat($urun['guncel_fiyat']) ?></div>
                                        </td>
                                        <td>
                                            <input type="number" name="adetler[<?= $urun['id'] ?>]" value="<?= $urun['sepet_adet'] ?>" min="1" max="<?= (int) $urun['stok'] ?>" class="form-control form-control-sm text-center">
                                        </td>
                                        <td class="fw-bold"><?= paraFormat($urun['ara_toplam']) ?></td>
                                        <td class="text-end pe-4">
                                            <button type="submit" name="sil" value="<?= $urun['id'] ?>" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between py-3 px-4">
                        <button type="submit" name="temizle" value="1" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-x-circle me-1"></i>Sepeti Temizle
                        </button>
                        <button type="submit" name="guncelle" value="1" class="btn btn-outline-yesil btn-sm">
                            <i class="bi bi-arrow-repeat me-1"></i>Adetleri Güncelle
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-3">Sipariş Özeti</h5>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Normal Fiyat Toplamı</span>
                    <span class="eski-fiyat"><?= paraFormat($toplamNormal) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small text-success fw-semibold">
                    <span>Dinamik İndirim Tasarrufun</span>
                    <span>- <?= paraFormat($toplamTasarruf) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 small text-success">
                    <span><i class="bi bi-leaf-fill me-1"></i>Kurtarılacak Gıda</span>
                    <strong><?= number_format($toplamKg, 2, ',', '.') ?> kg</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-bold">Ödenecek Tutar</span>
                    <span class="guncel-fiyat fs-4"><?= paraFormat($toplamTutar) ?></span>
                </div>
                <a href="odeme.php" class="btn btn-yesil w-100 py-3">
                    Ödemeye Geç <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'alt.php'; ?>