<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

$hata = '';
$kullanici = $_SESSION['kullanici'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $konuTuru = trim($_POST['konu_turu'] ?? '');
    $siparisNo = trim($_POST['siparis_no'] ?? '');
    $mesaj = trim($_POST['mesaj'] ?? '');

    if ($adSoyad === '' || $email === '' || $konuTuru === '' || $mesaj === '') {
        $hata = 'Lütfen zorunlu alanları eksiksiz doldurun.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi girin.';
    } elseif (strlen($mesaj) < 10) {
        $hata = 'Lütfen yaşadığınız durumu en az 10 karakter ile açıklayın.';
    } else {
        $ekle = $db->prepare('INSERT INTO iletisim_mesajlari (kullanici_id, ad_soyad, email, konu_turu, siparis_no, mesaj) VALUES (?, ?, ?, ?, ?, ?)');
        $ekle->execute([
            $kullanici['id'] ?? null,
            $adSoyad,
            $email,
            $konuTuru,
            $siparisNo !== '' ? $siparisNo : null,
            $mesaj
        ]);
        mesajEkle('success', 'Talebiniz site yönetimine iletildi. En kısa sürede incelenecektir.');
        header('Location: iletisim.php');
        exit;
    }
}

$taleplerim = [];
if ($kullanici) {
    $talepSorgu = $db->prepare('SELECT * FROM iletisim_mesajlari WHERE kullanici_id = ? ORDER BY olusturma_tarihi DESC');
    $talepSorgu->execute([$kullanici['id']]);
    $taleplerim = $talepSorgu->fetchAll();
}

$sayfaBaslik = 'İletişim ve Destek - ResQFood';
require_once 'ust.php';
?>

<div class="row g-4 my-2">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <span class="badge hero-rozet align-self-start px-3 py-2 rounded-pill mb-2">
                <i class="bi bi-headset me-1"></i>Destek ve Çözüm Merkezi
            </span>
            <h3 class="fw-bold mb-1">Site Yönetimi ile İletişime Geç</h3>
            <p class="text-muted small mb-4">
                Sipariş, teslimat, ürün tazeliği veya işletme kaynaklı tüm anlaşmazlık ve mağduriyet durumlarında bize yazabilirsiniz.
            </p>

            <?php if ($hata !== ''): ?>
                <div class="alert alert-danger"><?= temizle($hata) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Ad Soyad *</label>
                        <input type="text" name="ad_soyad" class="form-control" value="<?= temizle($_POST['ad_soyad'] ?? $kullanici['ad_soyad'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">E-posta *</label>
                        <input type="email" name="email" class="form-control" value="<?= temizle($_POST['email'] ?? $kullanici['email'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label fw-medium">Konu *</label>
                        <select name="konu_turu" class="form-select" required>
                            <option value="">Seçiniz</option>
                            <option value="Sipariş / Teslimat Anlaşmazlığı">Sipariş / Teslimat Anlaşmazlığı</option>
                            <option value="Ürün Tazeliği / Şikayet">Ürün Tazeliği / Şikayet</option>
                            <option value="Ödeme / İade Talebi">Ödeme / İade Talebi</option>
                            <option value="İşletme Desteği">İşletme Desteği</option>
                            <option value="Öneri / Genel">Öneri / Genel</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-medium">Sipariş No (Varsa)</label>
                        <input type="text" name="siparis_no" class="form-control" placeholder="Örn: #3" value="<?= temizle($_POST['siparis_no'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Mesajınız *</label>
                        <textarea name="mesaj" class="form-control" rows="4" placeholder="Yaşadığınız durumu ve işletme/ürün detaylarını yazınız..." required><?= temizle($_POST['mesaj'] ?? '') ?></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-turuncu w-100 py-2 mt-4">
                    <i class="bi bi-send me-1"></i>Destek Talebi Gönder
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <h5 class="fw-bold text-success mb-3"><i class="bi bi-info-circle me-2"></i>İletişim Bilgileri</h5>
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="bg-success-subtle text-success rounded-3 p-2 fs-5">
                    <i class="bi bi-envelope-fill"></i>
                </div>
                <div>
                    <div class="small text-muted">Destek E-postası</div>
                    <div class="fw-semibold">destek@resqfood.com</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="bg-warning-subtle text-turuncu rounded-3 p-2 fs-5">
                    <i class="bi bi-telephone-fill"></i>
                </div>
                <div>
                    <div class="small text-muted">Destek Hattı</div>
                    <div class="fw-semibold">0358 000 00 00</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="bg-info-subtle text-teal rounded-3 p-2 fs-5">
                    <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div>
                    <div class="small text-muted">Merkez</div>
                    <div class="fw-semibold">Amasya Üniversitesi, Merkez / Amasya</div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold text-turuncu mb-2"><i class="bi bi-shield-exclamation me-1"></i>Anlaşmazlık Durumunda</h6>
            <ul class="small text-muted mb-0 ps-3">
                <li class="mb-2">Sipariş numaranızı ve Gel-Al kodunuzu mesajınızda belirtmeniz incelemeyi hızlandırır.</li>
                <li class="mb-2">Teslim edilmeyen veya bozuk ürün bildirimi onaylandığında ilgili işletme uyarılır veya onayı askıya alınır.</li>
                <li>Gönderdiğiniz taleplerin durumunu giriş yaptığınızda hemen aşağıdan takip edebilirsiniz.</li>
            </ul>
        </div>
    </div>
</div>

<?php if (!empty($taleplerim)): ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mt-4">
        <div class="card-header bg-white py-3 px-4">
            <h5 class="fw-bold mb-0"><i class="bi bi-chat-left-text text-success me-2"></i>Gönderdiğim Destek Talepleri</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Tarih</th>
                        <th>Konu</th>
                        <th>Sipariş</th>
                        <th>Mesaj</th>
                        <th class="pe-4">Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($taleplerim as $t): ?>
                        <tr>
                            <td class="ps-4 small text-muted"><?= date('d.m.Y H:i', strtotime($t['olusturma_tarihi'])) ?></td>
                            <td class="fw-medium"><?= temizle($t['konu_turu']) ?></td>
                            <td class="small"><?= temizle($t['siparis_no'] ?: '-') ?></td>
                            <td class="small text-secondary"><?= temizle($t['mesaj']) ?></td>
                            <td class="pe-4">
                                <?php if ($t['durum'] === 'cozuldu'): ?>
                                    <span class="badge bg-success">Çözüldü</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">İnceleniyor</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'alt.php'; ?>