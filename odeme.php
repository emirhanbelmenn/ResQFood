<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['alici']);

if (empty($_SESSION['sepet'])) {
    mesajEkle('warning', 'Ödeme yapmak için sepetinizde ürün olmalıdır.');
    header('Location: sepet.php');
    exit;
}

$idler = array_keys($_SESSION['sepet']);
$yerTutucular = implode(',', array_fill(0, count($idler), '?'));
$sorgu = $db->prepare("SELECT i.*, u.isletme_adi, u.adres, u.ilce, u.sehir
                       FROM ilanlar i
                       JOIN kullanicilar u ON u.id = i.satici_id
                       WHERE i.id IN ($yerTutucular) AND i.durum = 'aktif' AND i.stok > 0 AND i.bitis_zamani > NOW()");
$sorgu->execute($idler);
$urunler = $sorgu->fetchAll();

if (empty($urunler)) {
    unset($_SESSION['sepet']);
    mesajEkle('warning', 'Sepetinizdeki ürünlerin süresi dolmuş veya stoğu tükenmiş.');
    header('Location: sepet.php');
    exit;
}

$gruplar = [];
$genelToplam = 0;
$genelTasarruf = 0;
$genelKg = 0;

foreach ($urunler as $ilan) {
    $adet = min((int) $_SESSION['sepet'][$ilan['id']], (int) $ilan['stok']);
    $fiyatBilgi = dinamikFiyatHesapla($ilan);
    $araToplam = $fiyatBilgi['fiyat'] * $adet;
    $tasarruf = max(0, ((float) $ilan['normal_fiyat'] - $fiyatBilgi['fiyat']) * $adet);
    $kg = (float) $ilan['agirlik_kg'] * $adet;

    $saticiId = (int) $ilan['satici_id'];
    if (!isset($gruplar[$saticiId])) {
        $gruplar[$saticiId] = [
            'isletme_adi' => $ilan['isletme_adi'],
            'adres' => $ilan['adres'] . ' (' . $ilan['ilce'] . '/' . $ilan['sehir'] . ')',
            'toplam' => 0,
            'tasarruf' => 0,
            'kg' => 0,
            'kalemler' => []
        ];
    }

    $gruplar[$saticiId]['toplam'] += $araToplam;
    $gruplar[$saticiId]['tasarruf'] += $tasarruf;
    $gruplar[$saticiId]['kg'] += $kg;
    $gruplar[$saticiId]['kalemler'][] = [
        'ilan_id' => (int) $ilan['id'],
        'baslik' => $ilan['baslik'],
        'adet' => $adet,
        'birim_fiyat' => $fiyatBilgi['fiyat'],
        'ara_toplam' => $araToplam
    ];

    $genelToplam += $araToplam;
    $genelTasarruf += $tasarruf;
    $genelKg += $kg;
}

$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $odemeYontemi = ($_POST['odeme_yontemi'] ?? 'kart') === 'nakit' ? 'nakit' : 'kart';
    $kartSahibi = trim($_POST['kart_sahibi'] ?? '');
    $kartNo = preg_replace('/\D/', '', $_POST['kart_no'] ?? '');
    $kartSkt = trim($_POST['kart_skt'] ?? '');
    $kartCvv = trim($_POST['kart_cvv'] ?? '');

    if ($odemeYontemi === 'kart' && ($kartSahibi === '' || strlen($kartNo) < 16 || $kartSkt === '' || strlen($kartCvv) < 3)) {
        $hata = 'Lütfen kart simülasyon alanlarını eksiksiz doldurun (16 haneli kart no, SKT ve CVV).';
    } else {
        try {
            $db->beginTransaction();

            foreach ($gruplar as $saticiId => $grup) {
                $teslimKodu = 'RQ' . random_int(1000, 9999);

                $siparisEkle = $db->prepare("INSERT INTO siparisler (alici_id, satici_id, teslim_kodu, odeme_yontemi, toplam_tutar, tasarruf_tutari, kurtarilan_kg, durum)
                                             VALUES (?, ?, ?, ?, ?, ?, ?, 'bekliyor')");
                $siparisEkle->execute([
                    $_SESSION['kullanici']['id'],
                    $saticiId,
                    $teslimKodu,
                    $odemeYontemi,
                    round($grup['toplam'], 2),
                    round($grup['tasarruf'], 2),
                    round($grup['kg'], 2)
                ]);
                $siparisId = (int) $db->lastInsertId();

                foreach ($grup['kalemler'] as $kalem) {
                    $stokDus = $db->prepare("UPDATE ilanlar SET stok = stok - ? WHERE id = ? AND stok >= ?");
                    $stokDus->execute([$kalem['adet'], $kalem['ilan_id'], $kalem['adet']]);

                    if ($stokDus->rowCount() === 0) {
                        throw new Exception($kalem['baslik'] . ' için yeterli stok kalmadı.');
                    }

                    $detayEkle = $db->prepare("INSERT INTO siparis_detay (siparis_id, ilan_id, adet, birim_fiyat) VALUES (?, ?, ?, ?)");
                    $detayEkle->execute([
                        $siparisId,
                        $kalem['ilan_id'],
                        $kalem['adet'],
                        $kalem['birim_fiyat']
                    ]);
                }
            }

            $db->commit();
            unset($_SESSION['sepet']);
            mesajEkle('success', 'Siparişiniz başarıyla oluşturuldu! Mağazadan teslim alırken aşağıdaki Gel-Al kodunuzu gösterebilirsiniz.');
            header('Location: siparislerim.php');
            exit;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $hata = 'Sipariş oluşturulamadı: ' . $e->getMessage();
        }
    }
}

$sayfaBaslik = 'Ödeme ve Sipariş Onayı - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="bi bi-credit-card-2-front text-success me-2"></i>Ödeme ve Onay</h3>
    <a href="sepet.php" class="btn btn-outline-secondary btn-sm">Sepete Dön</a>
</div>

<?php if ($hata !== ''): ?>
    <div class="alert alert-danger"><?= temizle($hata) ?></div>
<?php endif; ?>

<form method="POST">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold mb-3">Ödeme Yöntemi Seçin</h5>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="border rounded-4 p-3 d-block h-100" style="cursor: pointer;">
                            <input type="radio" name="odeme_yontemi" value="kart" class="form-check-input me-2" checked onchange="odemeDegistir()">
                            <strong>Online Kart (Simülasyon)</strong>
                            <div class="small text-muted mt-1">Anında onaylanır, mağazada beklemeden teslim alırsın.</div>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="border rounded-4 p-3 d-block h-100" style="cursor: pointer;">
                            <input type="radio" name="odeme_yontemi" value="nakit" class="form-check-input me-2" onchange="odemeDegistir()">
                            <strong>Mağazada Nakit</strong>
                            <div class="small text-muted mt-1">Ürünü işletmeden teslim alırken nakit ödersin.</div>
                        </label>
                    </div>
                </div>

                <div id="kartAlan">
                    <div class="alert alert-success small py-2 mb-3">
                        <i class="bi bi-shield-lock me-1"></i>Bu ekran ödeme simülasyonudur; test için örnek bilgiler girebilirsiniz.
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">Kart Üzerindeki Ad Soyad</label>
                            <input type="text" name="kart_sahibi" class="form-control" placeholder="EMİRHAN BELMEN" value="<?= temizle($_POST['kart_sahibi'] ?? $_SESSION['kullanici']['ad_soyad']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Kart Numarası (16 Hane)</label>
                            <input type="text" name="kart_no" class="form-control" placeholder="4543 1234 5678 9010" maxlength="19" value="<?= temizle($_POST['kart_no'] ?? '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium">Son Kullanma (AA/YY)</label>
                            <input type="text" name="kart_skt" class="form-control" placeholder="12/28" maxlength="5" value="<?= temizle($_POST['kart_skt'] ?? '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium">CVV</label>
                            <input type="text" name="kart_cvv" class="form-control" placeholder="123" maxlength="4" value="<?= temizle($_POST['kart_cvv'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-geo-alt-fill me-1"></i>Gel-Al Teslim Noktaları</h6>
                <?php foreach ($gruplar as $grup): ?>
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="fw-bold"><?= temizle($grup['isletme_adi']) ?></div>
                        <div class="small text-muted"><?= temizle($grup['adres']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-3">Sipariş Özeti</h5>
                <?php foreach ($gruplar as $grup): ?>
                    <div class="mb-3 pb-2 border-bottom">
                        <div class="small fw-bold text-success mb-1">
                            <i class="bi bi-shop me-1"></i><?= temizle($grup['isletme_adi']) ?>
                        </div>
                        <?php foreach ($grup['kalemler'] as $kalem): ?>
                            <div class="d-flex justify-content-between small py-1">
                                <span><?= temizle($kalem['baslik']) ?> <strong>x<?= $kalem['adet'] ?></strong></span>
                                <span><?= paraFormat($kalem['ara_toplam']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex justify-content-between small text-success mb-1">
                    <span>Toplam Tasarruf</span>
                    <strong><?= paraFormat($genelTasarruf) ?></strong>
                </div>
                <div class="d-flex justify-content-between small text-success mb-3">
                    <span>Kurtarılacak Gıda</span>
                    <strong><?= number_format($genelKg, 2, ',', '.') ?> kg</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4 pt-2 border-top">
                    <span class="fw-bold fs-5">Toplam</span>
                    <span class="guncel-fiyat fs-3"><?= paraFormat($genelToplam) ?></span>
                </div>

                <button type="submit" class="btn btn-yesil w-100 py-3 fs-6">
                    <i class="bi bi-check-circle me-2"></i>Siparişi Onayla ve Gel-Al Kodu Al
                </button>
            </div>
        </div>
    </div>
</form>

<script>
function odemeDegistir() {
    const secili = document.querySelector('input[name="odeme_yontemi"]:checked').value;
    document.getElementById('kartAlan').style.display = secili === 'kart' ? 'block' : 'none';
}
</script>

<?php require_once 'alt.php'; ?>