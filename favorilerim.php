<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['alici']);

$kullaniciId = (int) $_SESSION['kullanici']['id'];

$sorgu = $db->prepare("SELECT i.*, k.ad AS kategori_adi, u.isletme_adi, u.sehir, u.ilce,
                              (SELECT ROUND(AVG(d.puan), 1) FROM degerlendirmeler d WHERE d.satici_id = i.satici_id) AS ortalama_puan,
                              (SELECT COUNT(*) FROM degerlendirmeler d WHERE d.satici_id = i.satici_id) AS yorum_sayisi
                       FROM favoriler f
                       JOIN ilanlar i ON i.id = f.ilan_id
                       JOIN kategoriler k ON k.id = i.kategori_id
                       JOIN kullanicilar u ON u.id = i.satici_id
                       WHERE f.kullanici_id = ?
                       ORDER BY f.olusturma_tarihi DESC");
$sorgu->execute([$kullaniciId]);
$ilanlar = $sorgu->fetchAll();

$sayfaBaslik = 'Favorilerim - ResQFood';
require_once 'ust.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0"><i class="bi bi-heart-fill text-danger me-2"></i>Favorilerim</h3>
        <div class="small text-muted"><?= count($ilanlar) ?> favori ilan</div>
    </div>
    <a href="index.php" class="btn btn-outline-yesil btn-sm">Keşfetmeye Devam Et</a>
</div>

<?php if (empty($ilanlar)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-heart display-4 text-muted mb-3"></i>
        <h5 class="fw-bold">Henüz favori ilanın yok</h5>
        <p class="text-muted small mb-4">Beğendiğin gıda fırsatlarının üzerindeki kalp ikonuna tıklayarak buraya kaydedebilirsin.</p>
        <div>
            <a href="index.php" class="btn btn-yesil px-4">İlanları Keşfet</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($ilanlar as $ilan): ?>
            <?php
            $fiyatBilgi = dinamikFiyatHesapla($ilan);
            $satistaMi = $ilan['durum'] === 'aktif' && (int) $ilan['stok'] > 0 && !$fiyatBilgi['suresi_doldu'];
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
                        <form method="POST" action="favori_islem.php">
                            <input type="hidden" name="ilan_id" value="<?= $ilan['id'] ?>">
                            <input type="hidden" name="donus" value="favorilerim.php">
                            <button type="submit" class="fav-btn aktif" title="Favorilerden Çıkar" aria-label="Favorilerden Çıkar">
                                <i class="bi bi-heart-fill"></i>
                            </button>
                        </form>
                    </div>

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success"><?= temizle($ilan['kategori_adi']) ?></span>
                            <?php if ($ilan['durum'] !== 'aktif'): ?>
                                <span class="badge bg-secondary">Yayında Değil</span>
                            <?php elseif ($fiyatBilgi['suresi_doldu']): ?>
                                <span class="badge bg-danger">Süresi Doldu</span>
                            <?php elseif ((int) $ilan['stok'] <= 0): ?>
                                <span class="badge bg-dark">Tükendi</span>
                            <?php else: ?>
                                <span class="badge bg-<?= $fiyatBilgi['renk'] ?>-subtle text-<?= $fiyatBilgi['renk'] === 'warning' ? 'dark' : $fiyatBilgi['renk'] ?>">
                                    <?= $fiyatBilgi['kademe'] ?>
                                </span>
                            <?php endif; ?>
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
                                <?php if ($satistaMi): ?>
                                    <a href="ilan_detay.php?id=<?= $ilan['id'] ?>" class="btn btn-yesil btn-sm px-3">
                                        İncele <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="btn btn-secondary btn-sm disabled px-3">Satışta Değil</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'alt.php'; ?>
