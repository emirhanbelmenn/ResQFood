<?php
function dinamikFiyatHesapla($ilan) {
    $kalanSaniye = strtotime($ilan['bitis_zamani']) - time();
    $kalanDakika = (int) floor($kalanSaniye / 60);

    $normal = (float) $ilan['normal_fiyat'];
    $baslangic = (float) $ilan['baslangic_fiyat'];
    $enDusuk = (float) $ilan['en_dusuk_fiyat'];
    $fark = max(0, $baslangic - $enDusuk);

    if ($kalanDakika > 240) {
        $guncelFiyat = $baslangic;
        $kademe = 'Başlangıç İndirimi';
        $renk = 'success';
    } elseif ($kalanDakika > 120) {
        $guncelFiyat = $baslangic - ($fark * 0.35);
        $kademe = 'Fırsat İndirimi';
        $renk = 'info';
    } elseif ($kalanDakika > 60) {
        $guncelFiyat = $baslangic - ($fark * 0.70);
        $kademe = 'Hızlı Kurtar';
        $renk = 'warning';
    } else {
        $guncelFiyat = $enDusuk;
        $kademe = 'Son Çağrı - Taban Fiyat';
        $renk = 'danger';
    }

    $guncelFiyat = round($guncelFiyat, 2);
    $indirimOrani = $normal > 0 ? (int) round((($normal - $guncelFiyat) / $normal) * 100) : 0;

    return [
        'fiyat' => $guncelFiyat,
        'indirim_orani' => $indirimOrani,
        'kademe' => $kademe,
        'renk' => $renk,
        'kalan_saniye' => max(0, $kalanSaniye),
        'suresi_doldu' => $kalanSaniye <= 0
    ];
}

function kalanSureYaz($bitisZamani) {
    $kalan = strtotime($bitisZamani) - time();
    if ($kalan <= 0) {
        return 'Süre doldu';
    }
    $saat = floor($kalan / 3600);
    $dakika = floor(($kalan % 3600) / 60);
    if ($saat > 0) {
        return $saat . ' sa ' . $dakika . ' dk';
    }
    return max(1, $dakika) . ' dk';
}

function paraFormat($tutar) {
    return number_format((float) $tutar, 2, ',', '.') . ' ₺';
}

function temizle($metin) {
    return htmlspecialchars((string) $metin, ENT_QUOTES, 'UTF-8');
}

function girisYapmisMi() {
    return isset($_SESSION['kullanici']);
}

function kullaniciRolu() {
    return $_SESSION['kullanici']['rol'] ?? null;
}

function girisZorunlu($roller = []) {
    if (!girisYapmisMi()) {
        mesajEkle('warning', 'Bu sayfayı görmek için giriş yapmalısınız.');
        header('Location: giris.php');
        exit;
    }
    if (!empty($roller) && !in_array(kullaniciRolu(), $roller)) {
        mesajEkle('danger', 'Bu sayfaya erişim yetkiniz yok.');
        header('Location: index.php');
        exit;
    }
}

function mesajEkle($tur, $metin) {
    $_SESSION['mesaj'] = ['tur' => $tur, 'metin' => $metin];
}

function mesajGoster() {
    if (!isset($_SESSION['mesaj'])) {
        return '';
    }
    $m = $_SESSION['mesaj'];
    unset($_SESSION['mesaj']);
    return '<div class="alert alert-' . $m['tur'] . ' alert-dismissible fade show" role="alert">'
        . temizle($m['metin'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function sepetAdet() {
    if (empty($_SESSION['sepet'])) {
        return 0;
    }
    return array_sum($_SESSION['sepet']);
}
function yildizGoster($puan) {
    $puan = (float) $puan;
    $html = '<span class="text-warning">';
    for ($i = 1; $i <= 5; $i++) {
        if ($puan >= $i) {
            $html .= '<i class="bi bi-star-fill"></i>';
        } elseif ($puan >= $i - 0.5) {
            $html .= '<i class="bi bi-star-half"></i>';
        } else {
            $html .= '<i class="bi bi-star"></i>';
        }
    }
    $html .= '</span>';
    return $html;
}