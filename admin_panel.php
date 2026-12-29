<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['admin']);

$izinliSekmeler = ['isletmeler', 'destek', 'kategoriler', 'siparisler'];
$sekme = $_GET['sekme'] ?? 'isletmeler';
if (!in_array($sekme, $izinliSekmeler, true)) {
    $sekme = 'isletmeler';
}

$izinliDonemler = ['tumu', 'bugun', '7gun', '30gun'];
$donem = $_GET['donem'] ?? 'tumu';
if (!in_array($donem, $izinliDonemler, true)) {
    $donem = 'tumu';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['onay_degistir'])) {
        $saticiId = (int) $_POST['satici_id'];
        $yeniOnay = (int) $_POST['yeni_onay'] === 1 ? 1 : 0;
        $db->prepare("UPDATE kullanicilar SET onayli_mi = ? WHERE id = ? AND rol = 'satici'")->execute([$yeniOnay, $saticiId]);
        mesajEkle('success', $yeniOnay === 1 ? 'İşletme onaylandı, artık ilan yayınlayabilir.' : 'İşletmenin onayı kaldırıldı.');
        header('Location: admin_panel.php?sekme=isletmeler&donem=' . $donem);
        exit;
    }

    if (isset($_POST['kategori_ekle'])) {
        $yeniKat = trim($_POST['kategori_adi'] ?? '');
        if ($yeniKat !== '') {
            $db->prepare('INSERT INTO kategoriler (ad) VALUES (?)')->execute([$yeniKat]);
            mesajEkle('success', '"' . $yeniKat . '" kategorisi eklendi.');
        } else {
            mesajEkle('danger', 'Kategori adı boş olamaz.');
        }
        header('Location: admin_panel.php?sekme=kategoriler');
        exit;
    }

    if (isset($_POST['kategori_sil'])) {
        $katId = (int) $_POST['kategori_id'];
        $kullanim = $db->prepare('SELECT COUNT(*) FROM ilanlar WHERE kategori_id = ?');
        $kullanim->execute([$katId]);
        if ((int) $kullanim->fetchColumn() > 0) {
            mesajEkle('warning', 'Bu kategoriye bağlı ilanlar bulunduğu için silinemez.');
        } else {
            $db->prepare('DELETE FROM kategoriler WHERE id = ?')->execute([$katId]);
            mesajEkle('info', 'Kategori silindi.');
        }
        header('Location: admin_panel.php?sekme=kategoriler');
        exit;
    }

    if (isset($_POST['mesaj_coz'])) {
        $mesajId = (int) $_POST['mesaj_id'];
        $db->prepare("UPDATE iletisim_mesajlari SET durum = 'cozuldu' WHERE id = ?")->execute([$mesajId]);
        mesajEkle('success', 'Destek talebi çözüldü olarak işaretlendi.');
        header('Location: admin_panel.php?sekme=destek&donem=' . $donem);
        exit;
    }

    if (isset($_POST['mesaj_sil'])) {
        $mesajId = (int) $_POST['mesaj_id'];
        $db->prepare('DELETE FROM iletisim_mesajlari WHERE id = ?')->execute([$mesajId]);
        mesajEkle('info', 'Destek talebi silindi.');
        header('Location: admin_panel.php?sekme=destek&donem=' . $donem);
        exit;
    }
}

function donemSql($donem, $sutun = 'olusturma_tarihi') {
    if ($donem === 'bugun') {
        return "DATE($sutun) = CURDATE()";
    }
    if ($donem === '7gun') {
        return "$sutun >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    }
    if ($donem === '30gun') {
        return "$sutun >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    }
    return '1=1';
}

function donemButonlari($sekme, $aktifDonem) {
    $secenekler = [
        'tumu' => 'Tümü',
        'bugun' => 'Bugün',
        '7gun' => 'Son 7 Gün',
        '30gun' => 'Son 30 Gün'
    ];
    $html = '<div class="donem-filtre">';
    foreach ($secenekler as $kod => $etiket) {
        $sinif = $aktifDonem === $kod ? 'donem-btn aktif' : 'donem-btn';
        $html .= '<a href="admin_panel.php?sekme=' . $sekme . '&donem=' . $kod . '" class="' . $sinif . '">' . $etiket . '</a>';
    }
    $html .= '</div>';
    return $html;
}

$kurtarilanKg = (float) $db->query("SELECT COALESCE(SUM(kurtarilan_kg), 0) FROM siparisler WHERE durum != 'iptal'")->fetchColumn();
$onlenenCo2 = $kurtarilanKg * 2.5;
$toplamTasarruf = (float) $db->query("SELECT COALESCE(SUM(tasarruf_tutari), 0) FROM siparisler WHERE durum != 'iptal'")->fetchColumn();
$toplamSiparis = (int) $db->query("SELECT COUNT(*) FROM siparisler WHERE durum != 'iptal'")->fetchColumn();
$toplamAlici = (int) $db->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'alici'")->fetchColumn();
$aktifIlan = (int) $db->query("SELECT COUNT(*) FROM ilanlar WHERE durum = 'aktif' AND stok > 0 AND bitis_zamani > NOW()")->fetchColumn();

$bekleyenSatici = (int) $db->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'satici' AND onayli_mi = 0")->fetchColumn();
$yeniMesajSayisi = (int) $db->query("SELECT COUNT(*) FROM iletisim_mesajlari WHERE durum = 'yeni'")->fetchColumn();

$sayfaBaslik = 'Admin Paneli - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0"><i class="bi bi-shield-check text-success me-2"></i>Yönetim Paneli</h3>
        <div class="small text-muted">Sıfır Atık platform istatistikleri ve yönetim sekmeleri</div>
    </div>
    <a href="index.php" class="btn btn-outline-yesil btn-sm">Siteyi Görüntüle</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-success">
            <div class="small text-muted">Kurtarılan Gıda</div>
            <div class="fs-3 fw-bold text-success"><?= number_format($kurtarilanKg, 2, ',', '.') ?> kg</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-info">
            <div class="small text-muted">Önlenen Tahmini CO₂</div>
            <div class="fs-3 fw-bold text-teal"><?= number_format($onlenenCo2, 2, ',', '.') ?> kg</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-warning">
            <div class="small text-muted">Tüketici Tasarrufu</div>
            <div class="fs-3 fw-bold text-turuncu"><?= paraFormat($toplamTasarruf) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card istatistik-kart p-3 border-start border-4 border-primary">
            <div class="small text-muted">Sipariş / Alıcı / İlan</div>
            <div class="fs-4 fw-bold text-primary"><?= $toplamSiparis ?> / <?= $toplamAlici ?> / <?= $aktifIlan ?></div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 p-2 mb-4">
    <ul class="nav nav-pills nav-fill gap-2">
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $sekme === 'isletmeler' ? 'active bg-success' : 'text-dark' ?>" href="admin_panel.php?sekme=isletmeler">
                <i class="bi bi-shop me-1"></i>İşletme Onayları
                <?php if ($bekleyenSatici > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $bekleyenSatici ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $sekme === 'destek' ? 'active bg-success' : 'text-dark' ?>" href="admin_panel.php?sekme=destek">
                <i class="bi bi-headset me-1"></i>Destek & Şikayetler
                <?php if ($yeniMesajSayisi > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $yeniMesajSayisi ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $sekme === 'kategoriler' ? 'active bg-success' : 'text-dark' ?>" href="admin_panel.php?sekme=kategoriler">
                <i class="bi bi-tags me-1"></i>Kategoriler
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $sekme === 'siparisler' ? 'active bg-success' : 'text-dark' ?>" href="admin_panel.php?sekme=siparisler">
                <i class="bi bi-receipt me-1"></i>Siparişler
            </a>
        </li>
    </ul>
</div>

<?php if ($sekme === 'isletmeler'): ?>
    <?php
    $kosul = donemSql($donem);
    $saticilar = $db->query("SELECT * FROM kullanicilar WHERE rol = 'satici' AND $kosul ORDER BY onayli_mi ASC, olusturma_tarihi DESC")->fetchAll();
    ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-shop me-2 text-success"></i>İşletme (Satıcı) Onayları</h5>
                <span class="small text-muted"><?= count($saticilar) ?> işletme listeleniyor</span>
            </div>
            <?= donemButonlari('isletmeler', $donem) ?>
        </div>
        <?php if (empty($saticilar)): ?>
            <div class="p-4 text-center text-muted">Seçili zaman aralığında kayıtlı işletme bulunmuyor.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">İşletme</th>
                            <th>Yetkili & İletişim</th>
                            <th>Konum & Adres</th>
                            <th>Durum</th>
                            <th class="text-end pe-4">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($saticilar as $sat): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold"><?= temizle($sat['isletme_adi']) ?></div>
                                    <div class="small text-muted"><?= temizle($sat['isletme_turu']) ?></div>
                                    <div class="small text-muted"><?= date('d.m.Y', strtotime($sat['olusturma_tarihi'])) ?></div>
                                </td>
                                <td class="small">
                                    <div class="fw-medium"><?= temizle($sat['ad_soyad']) ?></div>
                                    <div class="text-muted"><?= temizle($sat['email']) ?></div>
                                    <div class="text-muted"><?= temizle($sat['telefon']) ?></div>
                                </td>
                                <td class="small">
                                    <div class="fw-medium"><?= temizle($sat['ilce']) ?>, <?= temizle($sat['sehir']) ?></div>
                                    <div class="text-muted"><?= temizle($sat['adres']) ?></div>
                                </td>
                                <td>
                                    <?php if ((int) $sat['onayli_mi'] === 1): ?>
                                        <span class="badge bg-success">Onaylı</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Onay Bekliyor</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <form method="POST">
                                        <input type="hidden" name="satici_id" value="<?= $sat['id'] ?>">
                                        <input type="hidden" name="yeni_onay" value="<?= (int) $sat['onayli_mi'] === 1 ? 0 : 1 ?>">
                                        <?php if ((int) $sat['onayli_mi'] === 1): ?>
                                            <button type="submit" name="onay_degistir" class="btn btn-outline-secondary btn-sm">Onayı Kaldır</button>
                                        <?php else: ?>
                                            <button type="submit" name="onay_degistir" class="btn btn-yesil btn-sm">Onayla</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($sekme === 'destek'): ?>
    <?php
    $kosul = donemSql($donem);
    $mesajlar = $db->query("SELECT * FROM iletisim_mesajlari WHERE $kosul ORDER BY durum ASC, olusturma_tarihi DESC")->fetchAll();
    ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-headset me-2 text-turuncu"></i>Destek ve Şikayet Talepleri</h5>
                <span class="small text-muted"><?= count($mesajlar) ?> talep listeleniyor</span>
            </div>
            <?= donemButonlari('destek', $donem) ?>
        </div>
        <?php if (empty($mesajlar)): ?>
            <div class="p-4 text-center text-muted">Seçili zaman aralığında destek veya şikayet talebi yok.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Gönderen</th>
                            <th>Konu & Sipariş</th>
                            <th>Mesaj</th>
                            <th>Durum</th>
                            <th class="text-end pe-4">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mesajlar as $m): ?>
                            <tr>
                                <td class="ps-4 small">
                                    <div class="fw-bold"><?= temizle($m['ad_soyad']) ?></div>
                                    <div class="text-muted"><?= temizle($m['email']) ?></div>
                                    <div class="text-muted"><?= date('d.m.Y H:i', strtotime($m['olusturma_tarihi'])) ?></div>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold text-turuncu"><?= temizle($m['konu_turu']) ?></div>
                                    <?php if (!empty($m['siparis_no'])): ?>
                                        <span class="badge bg-light text-dark border mt-1">Sipariş: <?= temizle($m['siparis_no']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="small" style="max-width: 380px;"><?= nl2br(temizle($m['mesaj'])) ?></td>
                                <td>
                                    <?php if ($m['durum'] === 'cozuldu'): ?>
                                        <span class="badge bg-success">Çözüldü</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Yeni</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <?php if ($m['durum'] === 'yeni'): ?>
                                            <form method="POST">
                                                <input type="hidden" name="mesaj_id" value="<?= $m['id'] ?>">
                                                <button type="submit" name="mesaj_coz" class="btn btn-yesil btn-sm">
                                                    <i class="bi bi-check2"></i> Çözüldü
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" onsubmit="return confirm('Bu talebi silmek istediğinize emin misiniz?');">
                                            <input type="hidden" name="mesaj_id" value="<?= $m['id'] ?>">
                                            <button type="submit" name="mesaj_sil" class="btn btn-outline-danger btn-sm">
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

<?php elseif ($sekme === 'kategoriler'): ?>
    <?php $kategoriler = $db->query("SELECT k.*, (SELECT COUNT(*) FROM ilanlar i WHERE i.kategori_id = k.id) AS ilan_sayisi FROM kategoriler k ORDER BY k.ad ASC")->fetchAll(); ?>
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-tags me-2 text-success"></i>Kategori Yönetimi</h5>
                <form method="POST" class="d-flex gap-2 mb-4">
                    <input type="text" name="kategori_adi" class="form-control" placeholder="Yeni kategori adı..." required>
                    <button type="submit" name="kategori_ekle" class="btn btn-yesil px-4">Ekle</button>
                </form>
                <ul class="list-group list-group-flush">
                    <?php foreach ($kategoriler as $kat): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <span class="fw-medium"><?= temizle($kat['ad']) ?></span>
                                <span class="badge bg-light text-muted border ms-2"><?= (int) $kat['ilan_sayisi'] ?> ilan</span>
                            </div>
                            <form method="POST" onsubmit="return confirm('Bu kategoriyi silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="kategori_id" value="<?= $kat['id'] ?>">
                                <button type="submit" name="kategori_sil" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

<?php elseif ($sekme === 'siparisler'): ?>
    <?php
    $kosul = donemSql($donem, 's.olusturma_tarihi');
    $sonSiparisler = $db->query("SELECT s.*, a.ad_soyad AS alici_adi, sat.isletme_adi
                                 FROM siparisler s
                                 JOIN kullanicilar a ON a.id = s.alici_id
                                 JOIN kullanicilar sat ON sat.id = s.satici_id
                                 WHERE $kosul
                                 ORDER BY s.olusturma_tarihi DESC
                                 LIMIT 100")->fetchAll();
    ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-success"></i>Siparişler</h5>
                <span class="small text-muted"><?= count($sonSiparisler) ?> sipariş listeleniyor</span>
            </div>
            <?= donemButonlari('siparisler', $donem) ?>
        </div>
        <?php if (empty($sonSiparisler)): ?>
            <div class="p-4 text-center text-muted">Seçili zaman aralığında sipariş bulunmuyor.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Sipariş</th>
                            <th>Alıcı</th>
                            <th>İşletme</th>
                            <th>Ödeme</th>
                            <th>Kurtarılan</th>
                            <th>Tutar</th>
                            <th class="pe-4">Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sonSiparisler as $s): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">#<?= $s['id'] ?></div>
                                    <div class="small text-muted"><?= date('d.m.Y H:i', strtotime($s['olusturma_tarihi'])) ?></div>
                                </td>
                                <td><?= temizle($s['alici_adi']) ?></td>
                                <td><?= temizle($s['isletme_adi']) ?></td>
                                <td class="small"><?= $s['odeme_yontemi'] === 'kart' ? 'Online Kart' : 'Nakit' ?></td>
                                <td><?= number_format((float) $s['kurtarilan_kg'], 2, ',', '.') ?> kg</td>
                                <td class="fw-bold text-success"><?= paraFormat($s['toplam_tutar']) ?></td>
                                <td class="pe-4">
                                    <?php if ($s['durum'] === 'bekliyor'): ?>
                                        <span class="badge bg-warning text-dark">Bekliyor</span>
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

<?php require_once 'alt.php'; ?>