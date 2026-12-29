<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['satici']);

$saticiId = (int) $_SESSION['kullanici']['id'];

$sekme = ($_GET['sekme'] ?? 'ilanlar') === 'siparisler' ? 'siparisler' : 'ilanlar';
$izinliDonemler = ['tumu', 'bugun', '7gun', '30gun'];
$donem = $_GET['donem'] ?? 'tumu';
if (!in_array($donem, $izinliDonemler, true)) {
    $donem = 'tumu';
}

$saticiSorgu = $db->prepare('SELECT * FROM kullanicilar WHERE id = ?');
$saticiSorgu->execute([$saticiId]);
$satici = $saticiSorgu->fetch();
$_SESSION['kullanici']['onayli_mi'] = $satici['onayli_mi'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['kod_onayla'])) {
        $girilenKod = strtoupper(trim($_POST['teslim_kodu'] ?? ''));
        $bul = $db->prepare("SELECT id FROM siparisler WHERE satici_id = ? AND teslim_kodu = ? AND durum = 'bekliyor'");
        $bul->execute([$saticiId, $girilenKod]);
        $siparisId = $bul->fetchColumn();

        if ($siparisId) {
            $db->prepare("UPDATE siparisler SET durum = 'teslim_edildi' WHERE id = ?")->execute([$siparisId]);
            mesajEkle('success', $girilenKod . ' kodlu sipariş başarıyla teslim edildi!');
        } else {
            mesajEkle('danger', 'Bu koda ait bekleyen bir sipariş bulunamadı.');
        }
        header('Location: satici_panel.php?sekme=siparisler');
        exit;
    }

    if (isset($_POST['stok_guncelle'])) {
        $ilanId = (int) $_POST['ilan_id'];
        $yeniStok = max(0, (int) $_POST['stok']);
        $db->prepare('UPDATE ilanlar SET stok = ? WHERE id = ? AND satici_id = ?')->execute([$yeniStok, $ilanId, $saticiId]);
        mesajEkle('success', 'Stok güncellendi.');
        header('Location: satici_panel.php?sekme=ilanlar');
        exit;
    }

    if (isset($_POST['durum_degistir'])) {
        $ilanId = (int) $_POST['ilan_id'];
        $yeniDurum = $_POST['yeni_durum'] === 'aktif' ? 'aktif' : 'pasif';
        $db->prepare('UPDATE ilanlar SET durum = ? WHERE id = ? AND satici_id = ?')->execute([$yeniDurum, $ilanId, $saticiId]);
        mesajEkle('info', 'İlan durumu güncellendi.');
        header('Location: satici_panel.php?sekme=ilanlar');
        exit;
    }

    if (isset($_POST['ilan_sil'])) {
        $ilanId = (int) $_POST['ilan_id'];
        $siparisVarMi = $db->prepare('SELECT COUNT(*) FROM siparis_detay WHERE ilan_id = ?');
        $siparisVarMi->execute([$ilanId]);

        if ((int) $siparisVarMi->fetchColumn() > 0) {
            $db->prepare("UPDATE ilanlar SET durum = 'pasif' WHERE id = ? AND satici_id = ?")->execute([$ilanId, $saticiId]);
            mesajEkle('warning', 'Bu ilana ait geçmiş sipariş bulunduğu için tamamen silinemedi, yayından kaldırıldı (pasif yapıldı).');
        } else {
            $db->prepare('DELETE FROM ilanlar WHERE id = ? AND satici_id = ?')->execute([$ilanId, $saticiId]);
            mesajEkle('info', 'İlan kalıcı olarak silindi.');
        }
        header('Location: satici_panel.php?sekme=ilanlar');
        exit;
    }

    if (isset($_POST['profil_guncelle'])) {
        $isletmeAdi = trim($_POST['isletme_adi'] ?? '');
        $isletmeTuru = trim($_POST['isletme_turu'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $sehir = trim($_POST['sehir'] ?? '');
        $ilce = trim($_POST['ilce'] ?? '');
        $adres = trim($_POST['adres'] ?? '');

        if ($isletmeAdi !== '' && $sehir !== '' && $ilce !== '' && $adres !== '') {
            $db->prepare('UPDATE kullanicilar SET isletme_adi = ?, isletme_turu = ?, telefon = ?, sehir = ?, ilce = ?, adres = ? WHERE id = ?')
               ->execute([$isletmeAdi, $isletmeTuru, $telefon, $sehir, $ilce, $adres, $saticiId]);
            $_SESSION['kullanici']['isletme_adi'] = $isletmeAdi;
            mesajEkle('success', 'İşletme profil bilgileriniz güncellendi.');
        } else {
            mesajEkle('danger', 'İşletme adı, şehir, ilçe ve adres boş bırakılamaz.');
        }
        header('Location: satici_panel.php?sekme=' . $sekme);
        exit;
    }
}

$aktifIlanSorgu = $db->prepare("SELECT COUNT(*) FROM ilanlar WHERE satici_id = ? AND durum = 'aktif' AND stok > 0 AND bitis_zamani > NOW()");
$aktifIlanSorgu->execute([$saticiId]);
$aktifIlanSayisi = (int) $aktifIlanSorgu->fetchColumn();

$ozetSorgu = $db->prepare("SELECT
    SUM(CASE WHEN durum = 'bekliyor' THEN 1 ELSE 0 END) AS bekleyen,
    COALESCE(SUM(CASE WHEN durum != 'iptal' THEN toplam_tutar ELSE 0 END), 0) AS gelir,
    COALESCE(SUM(CASE WHEN durum != 'iptal' THEN kurtarilan_kg ELSE 0 END), 0) AS kg
    FROM siparisler WHERE satici_id = ?");
$ozetSorgu->execute([$saticiId]);
$ozet = $ozetSorgu->fetch();

$bekleyenSiparis = (int) ($ozet['bekleyen'] ?? 0);
$toplamGelir = (float) ($ozet['gelir'] ?? 0);
$kurtarilanKg = (float) ($ozet['kg'] ?? 0);
$puanSorgu = $db->prepare('SELECT ROUND(AVG(puan), 1) AS ortalama, COUNT(*) AS adet FROM degerlendirmeler WHERE satici_id = ?');
$puanSorgu->execute([$saticiId]);
$puanBilgi = $puanSorgu->fetch();

$sayfaBaslik = 'İşletme Paneli - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
        <h3 class="fw-bold mb-0"><i class="bi bi-shop text-success me-2"></i><?= temizle($satici['isletme_adi'] ?: $satici['ad_soyad']) ?></h3>
        <div class="small text-muted"><?= temizle($satici['isletme_turu']) ?> • <?= temizle($satici['ilce']) ?>, <?= temizle($satici['sehir']) ?></div>
        <div class="small mt-1">
            <?php if ((int) $puanBilgi['adet'] > 0): ?>
                <?= yildizGoster($puanBilgi['ortalama']) ?>
                <strong class="ms-1"><?= number_format((float) $puanBilgi['ortalama'], 1, ',', '.') ?> / 5</strong>
                <span class="text-muted">(<?= (int) $puanBilgi['adet'] ?> değerlendirme)</span>
            <?php else: ?>
                <span class="text-muted">Henüz müşteri değerlendirmesi yok</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#profilModal">
            <i class="bi bi-gear me-1"></i>İşletme Profili
        </button>
        <?php if ((int) $satici['onayli_mi'] === 1): ?>
            <a href="ilan_ekle.php" class="btn btn-yesil">
                <i class="bi bi-plus-circle me-1"></i>Yeni İlan Ekle
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ((int) $satici['onayli_mi'] === 0): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2 rounded-4">
        <i class="bi bi-hourglass-split fs-4"></i>
        <div>
            <strong>Onay Bekleniyor:</strong> İşletme hesabınız henüz yönetici tarafından onaylanmadı. Onaylandıktan sonra yeni gıda ilanı yayınlayabileceksiniz.
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-success">
            <div class="small text-muted">Aktif İlan</div>
            <div class="fs-3 fw-bold text-success"><?= $aktifIlanSayisi ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-warning">
            <div class="small text-muted">Bekleyen Gel-Al</div>
            <div class="fs-3 fw-bold text-turuncu"><?= $bekleyenSiparis ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-primary">
            <div class="small text-muted">Toplam Gelir</div>
            <div class="fs-3 fw-bold text-success"><?= paraFormat($toplamGelir) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-info">
            <div class="small text-muted">Kurtarılan Gıda</div>
            <div class="fs-3 fw-bold text-teal"><?= number_format($kurtarilanKg, 2, ',', '.') ?> kg</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-success-subtle">
    <form method="POST" class="row g-2 align-items-center">
        <div class="col-lg-5">
            <h5 class="fw-bold text-success mb-1"><i class="bi bi-qr-code-scan me-2"></i>Gel-Al Teslim Kodu Doğrula</h5>
            <div class="small text-muted">Müşterinin gösterdiği 6 haneli kodu girerek siparişi tamamlayın.</div>
        </div>
        <div class="col-md-7 col-lg-4">
            <input type="text" name="teslim_kodu" class="form-control form-control-lg text-uppercase fw-bold" placeholder="Örn: RQ4829" required>
        </div>
        <div class="col-md-5 col-lg-3">
            <button type="submit" name="kod_onayla" class="btn btn-turuncu btn-lg w-100">
                <i class="bi bi-check2-circle me-1"></i>Teslimatı Onayla
            </button>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 p-2 mb-4">
    <ul class="nav nav-pills nav-fill gap-2">
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $sekme === 'ilanlar' ? 'active bg-success' : 'text-dark' ?>" href="satici_panel.php?sekme=ilanlar">
                <i class="bi bi-box-seam me-1"></i>İlanlarım ve Stok Yönetimi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $sekme === 'siparisler' ? 'active bg-success' : 'text-dark' ?>" href="satici_panel.php?sekme=siparisler">
                <i class="bi bi-receipt me-1"></i>Sipariş Geçmişi
                <?php if ($bekleyenSiparis > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $bekleyenSiparis ?> Bekliyor</span>
                <?php endif; ?>
            </a>
        </li>
    </ul>
</div>

<?php if ($sekme === 'ilanlar'): ?>
    <?php
    $ilanSorgu = $db->prepare("SELECT i.*, k.ad AS kategori_adi
                               FROM ilanlar i
                               JOIN kategoriler k ON k.id = i.kategori_id
                               WHERE i.satici_id = ?
                               ORDER BY i.olusturma_tarihi DESC");
    $ilanSorgu->execute([$saticiId]);
    $ilanlar = $ilanSorgu->fetchAll();
    ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">İlanlarım ve Stok Yönetimi</h5>
            <span class="small text-muted"><?= count($ilanlar) ?> ilan</span>
        </div>
        <?php if (empty($ilanlar)): ?>
            <div class="p-4 text-center text-muted">Henüz hiç ilan eklemediniz.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">İlan</th>
                            <th>Fiyat (Güncel / Taban)</th>
                            <th style="width: 170px;">Stok</th>
                            <th>Bitiş</th>
                            <th>Durum</th>
                            <th class="text-end pe-4">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ilanlar as $ilan): ?>
                            <?php $fiyatBilgi = dinamikFiyatHesapla($ilan); ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold"><?= temizle($ilan['baslik']) ?></div>
                                    <div class="small text-muted"><?= temizle($ilan['kategori_adi']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-bold text-success"><?= paraFormat($fiyatBilgi['fiyat']) ?></div>
                                    <div class="small text-muted">Taban: <?= paraFormat($ilan['en_dusuk_fiyat']) ?></div>
                                </td>
                                <td>
                                    <form method="POST" class="d-flex gap-1">
                                        <input type="hidden" name="ilan_id" value="<?= $ilan['id'] ?>">
                                        <input type="number" name="stok" value="<?= (int) $ilan['stok'] ?>" min="0" class="form-control form-control-sm" style="width: 70px;">
                                        <button type="submit" name="stok_guncelle" class="btn btn-outline-yesil btn-sm" title="Stoğu Kaydet">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="small">
                                    <?= date('d.m H:i', strtotime($ilan['bitis_zamani'])) ?>
                                    <div class="text-muted"><?= kalanSureYaz($ilan['bitis_zamani']) ?></div>
                                </td>
                                <td>
                                    <?php if ($ilan['durum'] === 'pasif'): ?>
                                        <span class="badge bg-secondary">Pasif</span>
                                    <?php elseif ($fiyatBilgi['suresi_doldu']): ?>
                                        <span class="badge bg-danger">Süresi Doldu</span>
                                    <?php elseif ((int) $ilan['stok'] <= 0): ?>
                                        <span class="badge bg-dark">Tükendi</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Yayında</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="ilan_ekle.php?id=<?= $ilan['id'] ?>" class="btn btn-outline-primary btn-sm" title="Düzenle">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST">
                                            <input type="hidden" name="ilan_id" value="<?= $ilan['id'] ?>">
                                            <input type="hidden" name="yeni_durum" value="<?= $ilan['durum'] === 'aktif' ? 'pasif' : 'aktif' ?>">
                                            <button type="submit" name="durum_degistir" class="btn btn-outline-secondary btn-sm" title="<?= $ilan['durum'] === 'aktif' ? 'Pasife Al' : 'Aktif Et' ?>">
                                                <i class="bi bi-<?= $ilan['durum'] === 'aktif' ? 'pause' : 'play' ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('Bu ilanı silmek istediğinize emin misiniz?');">
                                            <input type="hidden" name="ilan_id" value="<?= $ilan['id'] ?>">
                                            <button type="submit" name="ilan_sil" class="btn btn-outline-danger btn-sm" title="Sil">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <?php
    $tarihKosul = '1=1';
    if ($donem === 'bugun') {
        $tarihKosul = 'DATE(s.olusturma_tarihi) = CURDATE()';
    } elseif ($donem === '7gun') {
        $tarihKosul = 's.olusturma_tarihi >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
    } elseif ($donem === '30gun') {
        $tarihKosul = 's.olusturma_tarihi >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    }

    $siparisSorgu = $db->prepare("SELECT s.*, u.ad_soyad AS alici_adi, u.telefon AS alici_telefon
                                  FROM siparisler s
                                  JOIN kullanicilar u ON u.id = s.alici_id
                                  WHERE s.satici_id = ? AND $tarihKosul
                                  ORDER BY s.olusturma_tarihi DESC");
    $siparisSorgu->execute([$saticiId]);
    $siparisler = $siparisSorgu->fetchAll();

    $donemSecenekleri = [
        'tumu' => 'Tümü',
        'bugun' => 'Bugün',
        '7gun' => 'Son 7 Gün',
        '30gun' => 'Son 30 Gün'
    ];
    ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0">Sipariş Geçmişi</h5>
                <span class="small text-muted"><?= count($siparisler) ?> sipariş listeleniyor</span>
            </div>
            <div class="donem-filtre">
                <?php foreach ($donemSecenekleri as $kod => $etiket): ?>
                    <a href="satici_panel.php?sekme=siparisler&donem=<?= $kod ?>" class="donem-btn <?= $donem === $kod ? 'aktif' : '' ?>">
                        <?= $etiket ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if (empty($siparisler)): ?>
            <div class="p-4 text-center text-muted">Seçili zaman aralığında sipariş bulunmuyor.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Sipariş</th>
                            <th>Müşteri</th>
                            <th>Ürünler</th>
                            <th>Ödeme</th>
                            <th>Tutar</th>
                            <th class="pe-4">Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siparisler as $s): ?>
                            <?php
                            $kalemSorgu = $db->prepare("SELECT sd.adet, i.baslik FROM siparis_detay sd JOIN ilanlar i ON i.id = sd.ilan_id WHERE sd.siparis_id = ?");
                            $kalemSorgu->execute([$s['id']]);
                            $kalemler = $kalemSorgu->fetchAll();
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">#<?= $s['id'] ?></div>
                                    <div class="small text-muted"><?= date('d.m.Y H:i', strtotime($s['olusturma_tarihi'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= temizle($s['alici_adi']) ?></div>
                                    <div class="small text-muted"><?= temizle($s['alici_telefon']) ?></div>
                                </td>
                                <td class="small">
                                    <?php foreach ($kalemler as $k): ?>
                                        <div><?= temizle($k['baslik']) ?> <strong>x<?= (int) $k['adet'] ?></strong></div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="small">
                                    <?= $s['odeme_yontemi'] === 'kart' ? 'Online Kart' : 'Mağazada Nakit' ?>
                                </td>
                                <td class="fw-bold text-success"><?= paraFormat($s['toplam_tutar']) ?></td>
                                <td class="pe-4">
                                    <?php if ($s['durum'] === 'bekliyor'): ?>
                                        <span class="badge bg-warning text-dark">Teslim Bekliyor</span>
                                    <?php elseif ($s['durum'] === 'teslim_edildi'): ?>
                                        <span class="badge bg-success">Teslim Edildi</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">İptal</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="modal fade" id="profilModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">İşletme Profilini Güncelle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">İşletme Adı</label>
                        <input type="text" name="isletme_adi" class="form-control" value="<?= temizle($satici['isletme_adi']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">İşletme Türü</label>
                        <input type="text" name="isletme_turu" class="form-control" value="<?= temizle($satici['isletme_turu']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon</label>
                        <input type="text" name="telefon" class="form-control" value="<?= temizle($satici['telefon']) ?>">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Şehir</label>
                            <input type="text" name="sehir" class="form-control" value="<?= temizle($satici['sehir']) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">İlçe</label>
                            <input type="text" name="ilce" class="form-control" value="<?= temizle($satici['ilce']) ?>" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Açık Adres</label>
                        <textarea name="adres" class="form-control" rows="2" required><?= temizle($satici['adres']) ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="submit" name="profil_guncelle" class="btn btn-yesil">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'alt.php'; ?>