<?php
require_once 'baglan.php';
require_once 'fonksiyonlar.php';

$_SESSION = [];
session_destroy();
session_start();
mesajEkle('info', 'Başarıyla çıkış yaptınız.');
header('Location: giris.php');
exit;