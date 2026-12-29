<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['alici']);

$aliciId = (int) $_SESSION['kullanici']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['iptal_id'])) {
    $iptalId = (int) $_POST['iptal_id'];
    $kontrol = $db->prepare("SELECT * FROM siparisler WHERE id = ? AND alici_id = ? AND durum = 'bekliyor'");
    $kontrol->execute([$iptalId, $aliciId]);
    $siparis = $kontrol->fetch();

    if ($siparis) {
        try {
            $db->beginTransaction();

            $db->prepare("UPDATE siparisler SET durum = 'iptal' WHERE id = ?")->execute([$iptalId]);

            $kalemler = $db->prepare("SELECT ilan_id, adet FROM siparis_detay WHERE siparis_id = ?");
            $kalemler->execute([$iptalId]);
            foreach ($kalemler->fetchAll() as $k) {
                $db->prepare("UPDATE ilanlar SET stok = stok + ? WHERE id = ?")->execute([$k['adet'], $k['ilan_id']]);
            }

            $db->commit();
            mesajEkle('info', 'Siparişiniz iptal edildi ve ürün stoğu geri yüklendi.');
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            mesajEkle('danger', 'İptal sırasında bir hata oluştu.');
        }
    }
    header('Location: siparislerim.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['degerlendir'])) {
    $siparisId = (int) ($_POST['siparis_id'] ?? 0);
    $puan = (int) ($_POST['puan'] ?? 0);
    $yorum = trim($_POST['yorum'] ?? '');

    if ($puan < 1 || $puan > 5) {
        mesajEkle('danger', 'Lütfen 1 ile 5 arasında bir puan seçin.');
        header('Location: siparislerim.php');
        exit;
    }

    $sipKontrol = $db->prepare("SELECT id, satici_id FROM siparisler WHERE id = ? AND alici_id = ? AND durum = 'teslim_edildi'");
    $sipKontrol->execute([$siparisId, $aliciId]);
    $siparis = $sipKontrol->fetch();

    if (!$siparis) {
        mesajEkle('warning', 'Sadece teslim alınmış siparişler değerlendirilebilir.');
        header('Location: siparislerim.php');
        exit;
    }

    $varMi = $db->prepare('SELECT id FROM degerlendirmeler WHERE siparis_id = ?');
    $varMi->execute([$siparisId]);
    if ($varMi->fetch()) {
        mesajEkle('info', 'Bu sipariş için zaten değerlendirme yaptınız.');
        header('Location: siparislerim.php');
        exit;
    }

    $ekle = $db->prepare('INSERT INTO degerlendirmeler (siparis_id, alici_id, satici_id, puan, yorum) VALUES (?, ?, ?, ?, ?)');
    $ekle->execute([
        $siparisId,
        $aliciId,
        $siparis['satici_id'],
        $puan,
        $yorum !== '' ? $yorum : null
    ]);

    mesajEkle('success', 'Değerlendirmeniz kaydedildi, teşekkür ederiz!');
    header('Location: siparislerim.php');
    exit;
}

$sorgu = $db->prepare("SELECT s.*, u.isletme_adi, u.adres, u.ilce, u.sehir, u.telefon,
                              d.puan AS verilen_puan, d.yorum AS verilen_yorum
                       FROM siparisler s
                       JOIN kullanicilar u ON u.id = s.satici_id
                       LEFT JOIN degerlendirmeler d ON d.siparis_id = s.id
                       WHERE s.alici_id = ?
                       ORDER BY s.olusturma_tarihi DESC");
$sorgu->execute([$aliciId]);
$siparisler = $sorgu->fetchAll();

$toplamTasarruf = 0;
$toplamKg = 0;
$gecerliSiparis = 0;

foreach ($siparisler as $s) {
    if ($s['durum'] !== 'iptal') {
        $toplamTasarruf += (float) $s['tasarruf_tutari'];
        $toplamKg += (float) $s['kurtarilan_kg'];
        $gecerliSiparis++;
    }
}

$sayfaBaslik = 'Siparişlerim - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0"><i class="bi bi-receipt text-success me-2"></i>Siparişlerim</h3>
    <a href="index.php" class="btn btn-outline-yesil btn-sm">Yeni İlan Keşfet</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card istatistik-kart p-3 border-start border-4 border-success">
            <div class="small text-muted">Toplam Sipariş</div>
            <div class="fs-3 fw-bold text-success"><?= $gecerliSiparis ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card istatistik-kart p-3 border-start border-4 border-warning">
            <div class="small text-muted">Toplam Tasarrufun</div>
            <div class="fs-3 fw-bold text-turuncu"><?= paraFormat($toplamTasarruf) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card istatistik-kart p-3 border-start border-4 border-info">
            <div class="small text-muted">Kurtardığın Gıda</div>
            <div class="fs-3 fw-bold text-teal"><?= number_format($toplamKg, 2, ',', '.') ?> kg</div>
        </div>
    </div>
</div>

<?php if (empty($siparisler)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-bag-check display-4 text-muted mb-3"></i>
        <h5 class="fw-bold">Henüz bir siparişin yok</h5>
        <p class="text-muted small mb-4">İlk gıda kurtarma siparişini oluşturarak hem tasarruf et hem doğaya destek ol.</p>
        <div>
            <a href="index.php" class="btn btn-yesil px-4">İlanlara Göz At</a>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($siparisler as $siparis): ?>
        <?php
        $detaySorgu = $db->prepare("SELECT sd.*, i.baslik
                                    FROM siparis_detay sd
                                    JOIN ilanlar i ON i.id = sd.ilan_id
                                    WHERE sd.siparis_id = ?");
        $detaySorgu->execute([$siparis['id']]);
        $kalemler = $detaySorgu->fetchAll();

        $durumMetin = 'Teslim Bekleniyor';
        $durumRenk = 'warning text-dark';
        if ($siparis['durum'] === 'teslim_edildi') {
            $durumMetin = 'Teslim Edildi';
            $durumRenk = 'success';
        } elseif ($siparis['durum'] === 'iptal') {
            $durumMetin = 'İptal Edildi';
            $durumRenk = 'secondary';
        }
        ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-3">
            <div class="row align-items-center gy-3">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="fw-bold">Sipariş #<?= $siparis['id'] ?></span>
                        <span class="badge bg-<?= $durumRenk ?>"><?= $durumMetin ?></span>
                        <span class="badge bg-light text-dark border">
                            <?= $siparis['odeme_yontemi'] === 'kart' ? 'Online Kart (Ödendi)' : 'Mağazada Nakit' ?>
                        </span>
                        <span class="small text-muted ms-auto">
                            <?= date('d.m.Y H:i', strtotime($siparis['olusturma_tarihi'])) ?>
                        </span>
                    </div>

                    <div class="fw-semibold text-success mb-1">
                        <i class="bi bi-shop me-1"></i><?= temizle($siparis['isletme_adi']) ?>
                    </div>
                    <div class="small text-muted mb-3">
                        <i class="bi bi-geo-alt me-1"></i><?= temizle($siparis['adres']) ?> (<?= temizle($siparis['ilce']) ?>/<?= temizle($siparis['sehir']) ?>)
                        <?php if (!empty($siparis['telefon'])): ?>
                            • <i class="bi bi-telephone ms-1 me-1"></i><?= temizle($siparis['telefon']) ?>
                        <?php endif; ?>
                    </div>

                    <div class="bg-light rounded-3 p-3 small">
                        <?php foreach ($kalemler as $k): ?>
                            <div class="d-flex justify-content-between py-1">
                                <span><?= temizle($k['baslik']) ?> <strong>x<?= (int) $k['adet'] ?></strong></span>
                                <span><?= paraFormat($k['birim_fiyat'] * $k['adet']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div class="d-flex justify-content-between pt-2 mt-1 border-top fw-bold">
                            <span>Toplam (Tasarruf: <?= paraFormat($siparis['tasarruf_tutari']) ?>)</span>
                            <span class="text-success"><?= paraFormat($siparis['toplam_tutar']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 text-lg-center">
                    <div class="small text-muted mb-1">Gel-Al Teslim Kodu</div>
                    <div class="teslim-kodu-kutu mb-2"><?= temizle($siparis['teslim_kodu']) ?></div>
                    <div class="small text-muted mb-3">Mağazada ürünü teslim alırken bu kodu gösterin.</div>

                    <?php if ($siparis['durum'] === 'bekliyor'): ?>
                        <form method="POST" onsubmit="return confirm('Bu siparişi iptal etmek istediğinize emin misiniz?');">
                            <button type="submit" name="iptal_id" value="<?= $siparis['id'] ?>" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-x-circle me-1"></i>Siparişi İptal Et
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($siparis['durum'] === 'teslim_edildi'): ?>
                <div class="border-top mt-3 pt-3">
                    <?php if (!empty($siparis['verilen_puan'])): ?>
                        <div class="d-flex flex-wrap align-items-center gap-2 small">
                            <span class="fw-semibold text-success">Değerlendirmeniz:</span>
                            <?= yildizGoster($siparis['verilen_puan']) ?>
                            <strong>(<?= (int) $siparis['verilen_puan'] ?>/5)</strong>
                            <?php if (!empty($siparis['verilen_yorum'])): ?>
                                <span class="text-muted">— "<?= temizle($siparis['verilen_yorum']) ?>"</span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form method="POST" class="row g-2 align-items-end">
                            <input type="hidden" name="siparis_id" value="<?= $siparis['id'] ?>">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">İşletmeye Puan Ver *</label>
                                <select name="puan" class="form-select form-select-sm" required>
                                    <option value="">Puan Seç (1-5)</option>
                                    <option value="5">5 - Harika</option>
                                    <option value="4">4 - Çok İyi</option>
                                    <option value="3">3 - Orta</option>
                                    <option value="2">2 - Zayıf</option>
                                    <option value="1">1 - Kötü</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Yorumun (İsteğe Bağlı)</label>
                                <input type="text" name="yorum" class="form-control form-control-sm" placeholder="Ürün tazeliği ve işletme hakkında deneyimini yaz...">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" name="degerlendir" class="btn btn-turuncu btn-sm w-100">
                                    <i class="bi bi-star-fill me-1"></i>Değerlendir
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once 'alt.php'; ?>