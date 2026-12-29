<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

girisZorunlu(['alici']);

$kullaniciId = (int) $_SESSION['kullanici']['id'];
$ilanId = (int) ($_POST['ilan_id'] ?? 0);
$hamDonus = trim($_POST['donus'] ?? 'index.php');

$donus = 'index.php';
if ($hamDonus === 'favorilerim.php') {
    $donus = 'favorilerim.php';
} elseif (preg_match('/^ilan_detay\.php\?id=(\d+)$/', $hamDonus, $eslesme)) {
    $donus = 'ilan_detay.php?id=' . (int) $eslesme[1];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ilanId > 0) {
    $kontrol = $db->prepare('SELECT id FROM favoriler WHERE kullanici_id = ? AND ilan_id = ?');
    $kontrol->execute([$kullaniciId, $ilanId]);
    $mevcutFavId = $kontrol->fetchColumn();

    if ($mevcutFavId) {
        $db->prepare('DELETE FROM favoriler WHERE id = ?')->execute([$mevcutFavId]);
        mesajEkle('info', 'İlan favorilerinizden çıkarıldı.');
    } else {
        $ilanKontrol = $db->prepare('SELECT id FROM ilanlar WHERE id = ?');
        $ilanKontrol->execute([$ilanId]);
        if ($ilanKontrol->fetchColumn()) {
            $db->prepare('INSERT INTO favoriler (kullanici_id, ilan_id) VALUES (?, ?)')->execute([$kullaniciId, $ilanId]);
            mesajEkle('success', 'İlan favorilerinize eklendi!');
        }
    }
}

header('Location: ' . $donus);
exit;
