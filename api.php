<?php
header('Content-Type: application/json; charset=utf-8');

function cevap($veri, $kod = 200) {
    http_response_code($kod);
    echo json_encode($veri, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $ayar = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
    $d = $ayar['db'];
    $db = new PDO("mysql:host={$d['host']};port={$d['port']};charset=utf8mb4",
        $d['user'], $d['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

    $var = $db->query("SELECT COUNT(*) FROM information_schema.tables
        WHERE table_schema = 'erp_stok' AND table_name = 'urunler'")->fetchColumn();
    if (!$var) {
        $s = $db->query(file_get_contents(__DIR__ . '/veritabani.sql'));
        while ($s->nextRowset()) {}
        $s->closeCursor();
    }
    $db->exec('USE erp_stok');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $urunler = $db->query('SELECT * FROM urunler ORDER BY ad')->fetchAll();
        foreach ($urunler as &$u) {
            $u['id'] = (int)$u['id'];
            $u['stok'] = (int)$u['stok'];
            $u['parametreler'] = json_decode($u['parametreler'], true);
        }
        $gun = max(1, (int)$ayar['grafik']['gunSayisi']);
        $hareket = $db->query("SELECT DATE(tarih) gun, tur, SUM(miktar) toplam FROM hareketler
            WHERE tarih >= CURDATE() - INTERVAL $gun DAY GROUP BY gun, tur ORDER BY gun")->fetchAll();
        cevap(['urunler' => $urunler, 'hareketler' => $hareket, 'grafik' => $ayar['grafik']]);
    }

    if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) cevap(['hata' => 'JSON gönderin'], 415);
    $v = json_decode(file_get_contents('php://input'), true) ?: [];
    $sayi = fn($x) => filter_var($x, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    switch ($v['islem'] ?? '') {
        case 'ekle':
            $ad = trim($v['ad'] ?? '');
            $kat = trim($v['kategori'] ?? '');
            $stok = $sayi($v['stok'] ?? null);
            $kritik = $sayi($v['kritikStok'] ?? null);
            if ($ad === '' || $kat === '' || $stok === false || $kritik === false) cevap(['hata' => 'Tüm alanları doğru doldurun'], 400);
            $p = json_encode(['kritikStok' => $kritik, 'birim' => trim($v['birim'] ?? '') ?: 'adet'], JSON_UNESCAPED_UNICODE);
            $db->prepare('INSERT INTO urunler (ad,kategori,stok,parametreler) VALUES (?,?,?,?)')->execute([$ad, $kat, $stok, $p]);
            break;
        case 'hareket':
            $id = $sayi($v['id'] ?? null);
            $m = $sayi($v['miktar'] ?? null);
            $tur = $v['tur'] ?? '';
            if (!$id || !$m || !in_array($tur, ['giris', 'cikis'], true)) cevap(['hata' => 'Geçerli bir miktar girin'], 400);
            $fark = $tur === 'giris' ? $m : -$m;
            $db->beginTransaction();
            $s = $db->prepare('UPDATE urunler SET stok = stok + ? WHERE id = ? AND stok + ? >= 0');
            $s->execute([$fark, $id, $fark]);
            if (!$s->rowCount()) { $db->rollBack(); cevap(['hata' => 'Stok yetersiz veya ürün yok'], 400); }
            $db->prepare('INSERT INTO hareketler (urun_id,tur,miktar) VALUES (?,?,?)')->execute([$id, $tur, $m]);
            $db->commit();
            break;
        case 'sil':
            $db->prepare('DELETE FROM urunler WHERE id = ?')->execute([(int)($v['id'] ?? 0)]);
            break;
        default:
            cevap(['hata' => 'Bilinmeyen işlem'], 400);
    }
    cevap(['tamam' => true]);
} catch (Exception $e) {
    cevap(['hata' => 'Veritabanı hatası. MySQL açık mı, config.json bilgileri doğru mu?'], 500);
}
