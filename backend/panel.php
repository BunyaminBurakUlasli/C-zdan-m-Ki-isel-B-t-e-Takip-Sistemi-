<?php
session_start();

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login.php");
    exit;
}

try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. CUZDAN tablosunda aylik_limit sütunu yoksa ekle
    $sutunlar = $db->query("PRAGMA table_info(CUZDAN)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('aylik_limit', $sutunlar, true)) {
        $db->exec("ALTER TABLE CUZDAN ADD COLUMN aylik_limit REAL DEFAULT 0.0");
    }

    // 2. Tekrarlı kategorileri temizle (if bloğunun DIŞINDA olduğu için kesin çalışır)
    $tekrarSayisi = $db->query("SELECT COUNT(*) - COUNT(DISTINCT TRIM(kategori_adi)) FROM KATEGORI")->fetchColumn();
    if ($tekrarSayisi > 0) {
        $db->exec("
            UPDATE ISLEM
            SET kategori_id = (
                SELECT MIN(k2.kategori_id)
                FROM KATEGORI k2
                WHERE TRIM(k2.kategori_adi) = (
                    SELECT TRIM(k1.kategori_adi) FROM KATEGORI k1 WHERE k1.kategori_id = ISLEM.kategori_id
                )
            )
            WHERE kategori_id IN (SELECT kategori_id FROM KATEGORI)
        ");
        $db->exec("
            DELETE FROM KATEGORI
            WHERE kategori_id NOT IN (
                SELECT MIN(kategori_id)
                FROM KATEGORI
                GROUP BY TRIM(kategori_adi)
            )
        ");
        $db->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_kategori_adi_unique ON KATEGORI (kategori_adi)");
    }
} catch (Exception $e) {
    die("Veritabanı hatası: " . $e->getMessage());
}

$cuzdan_id = $_SESSION['cuzdan_id'];
$ayIsimleri = [
    '01' => 'Oca', '02' => 'Şub', '03' => 'Mar', '04' => 'Nis',
    '05' => 'May', '06' => 'Haz', '07' => 'Tem', '08' => 'Ağu',
    '09' => 'Eyl', '10' => 'Eki', '11' => 'Kas', '12' => 'Ara'
];

// Cüzdan bilgilerini çek
$stmtCuzdan = $db->prepare("SELECT cuzdan_adi, aylik_limit FROM CUZDAN WHERE cuzdan_id = ?");
$stmtCuzdan->execute([$cuzdan_id]);
$cuzdanBilgi = $stmtCuzdan->fetch(PDO::FETCH_ASSOC);
$cuzdan_adi  = $cuzdanBilgi['cuzdan_adi'] ?? 'Ana Cüzdan';
$aylik_limit = floatval($cuzdanBilgi['aylik_limit'] ?? 0);

// İşlemleri çek
$sorgu = $db->prepare("
    SELECT I.*, K.kategori_adi
    FROM ISLEM I
    JOIN KATEGORI K ON I.kategori_id = K.kategori_id
    WHERE I.cuzdan_id = ?
    ORDER BY I.islem_tarihi DESC, I.islem_id DESC
");
$sorgu->execute([$cuzdan_id]);
$islemler = $sorgu->fetchAll(PDO::FETCH_ASSOC);

// Genel ve aylık KPI hesaplamaları
$bu_ay = date('Y-m');
$toplam_gelir = 0;
$toplam_gider = 0;
$bu_ay_gelir  = 0;
$bu_ay_gider  = 0;

foreach ($islemler as $islem) {
    $tutar = floatval($islem['miktar']);
    $islemAyi = substr($islem['islem_tarihi'], 0, 7);
    if ($islem['islem_tipi'] === 'Gelir') {
        $toplam_gelir += $tutar;
        if ($islemAyi === $bu_ay) $bu_ay_gelir += $tutar;
    } else {
        $toplam_gider += $tutar;
        if ($islemAyi === $bu_ay) $bu_ay_gider += $tutar;
    }
}

$toplam_bakiye  = $toplam_gelir - $toplam_gider;
$islem_sayisi   = count($islemler);
$tasarruf_orani = ($toplam_gelir > 0) ? round((($toplam_gelir - $toplam_gider) / $toplam_gelir) * 100, 1) : 0;

// Aylık bütçe limiti hesapları
$limit_gercek_yuzde = ($aylik_limit > 0) ? round(($bu_ay_gider / $aylik_limit) * 100) : 0;
$limit_bar_genislik = min(100, $limit_gercek_yuzde);
$limit_asildi       = ($aylik_limit > 0 && $bu_ay_gider > $aylik_limit);
$limit_yaklasti     = ($aylik_limit > 0 && !$limit_asildi && $limit_gercek_yuzde >= 80);
$limit_asim_tutari  = $limit_asildi ? ($bu_ay_gider - $aylik_limit) : 0;

// Son 6 ay Nakit Akışı (Gelir vs Gider)
$son6AyAnahtar = [];
$ayEtiketleri  = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -$i month");
    $son6AyAnahtar[] = date('Y-m', $ts);
    $ayEtiketleri[]  = $ayIsimleri[date('m', $ts)] . ' ' . date('y', $ts);
}

$stmtAylik = $db->prepare("
    SELECT strftime('%Y-%m', islem_tarihi) AS ay, islem_tipi, SUM(miktar) AS toplam
    FROM ISLEM
    WHERE cuzdan_id = ?
    GROUP BY ay, islem_tipi
");
$stmtAylik->execute([$cuzdan_id]);
$gelirMap = [];
$giderMap = [];
foreach ($stmtAylik->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if ($r['islem_tipi'] === 'Gelir') {
        $gelirMap[$r['ay']] = floatval($r['toplam']);
    } else {
        $giderMap[$r['ay']] = floatval($r['toplam']);
    }
}

$ayGelirleri = [];
$ayGiderleri = [];
foreach ($son6AyAnahtar as $anahtar) {
    $ayGelirleri[] = $gelirMap[$anahtar] ?? 0;
    $ayGiderleri[] = $giderMap[$anahtar] ?? 0;
}

// Kategori bazlı gider dağılımı (Grafik verisi)
$stmtGrafik = $db->prepare("
    SELECT k.kategori_adi, SUM(i.miktar) AS toplam
    FROM ISLEM i
    INNER JOIN KATEGORI k ON i.kategori_id = k.kategori_id
    WHERE i.cuzdan_id = ? AND i.islem_tipi = 'Gider'
    GROUP BY k.kategori_id, k.kategori_adi
    ORDER BY toplam DESC
");
$stmtGrafik->execute([$cuzdan_id]);
$grafikVerileri = $stmtGrafik->fetchAll(PDO::FETCH_ASSOC);

$grafikEtiketler   = array_column($grafikVerileri, 'kategori_adi');
$grafikTutarlar    = array_map('floatval', array_column($grafikVerileri, 'toplam'));
$grafikToplamGider = array_sum($grafikTutarlar);
$grafikRenkler     = ['#3b82f6', '#f43f5e', '#f59e0b', '#10b981', '#8b5cf6', '#06b6d4', '#ec4899', '#64748b'];

// Yeni kategoriler veritabanında yoksa mevcut verileri bozmadan otomatik ekle
$varsayilanKategoriler = [
    ['Maaş', 'Gelir'], ['Burs', 'Gelir'], ['Ek Gelir', 'Gelir'],
    ['Yatırım', 'Gelir'], ['Diğer Gelir', 'Gelir'],
    ['Kira', 'Gider'], ['Fatura', 'Gider'], ['Market', 'Gider'],
    ['Yeme-İçme', 'Gider'], ['Ulaşım', 'Gider'], ['Eğlence', 'Gider'],
    ['Sağlık', 'Gider'], ['Diğer Gider', 'Gider']
];
$katKontrol = $db->prepare("SELECT COUNT(*) FROM KATEGORI WHERE kategori_adi = ?");
$katEkle    = $db->prepare("INSERT INTO KATEGORI (kategori_adi, kategori_tipi) VALUES (?, ?)");
foreach ($varsayilanKategoriler as $vk) {
    $katKontrol->execute([$vk[0]]);
    if ($katKontrol->fetchColumn() == 0) {
        $katEkle->execute($vk);
    }
}

// Kategorileri eklenme sırasına göre çek ("Diğer" her zaman en altta kalır)
$kat_sorgu = $db->query("
    SELECT MIN(kategori_id) AS kategori_id, TRIM(kategori_adi) AS kategori_adi, kategori_tipi
    FROM KATEGORI
    GROUP BY TRIM(kategori_adi), kategori_tipi
    ORDER BY MIN(kategori_id) ASC
");
$kategoriler = $kat_sorgu->fetchAll(PDO::FETCH_ASSOC);

// Kullanıcı avatar baş harfleri
$adSoyad = trim($_SESSION['ad_soyad'] ?? 'Kullanıcı');
$parcalar = preg_split('/\s+/', $adSoyad);
$basHarfler = '';
foreach (array_slice($parcalar, 0, 2) as $p) {
    $basHarfler .= function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8')
        : strtoupper(substr($p, 0, 1));
}

function paraFormat($tutar) {
    return number_format($tutar, 2, ',', '.') . ' ₺';
}

function turkceTarih($tarihStr, $ayIsimleri) {
    $p = explode('-', substr($tarihStr, 0, 10));
    if (count($p) === 3) {
        return intval($p[2]) . ' ' . ($ayIsimleri[$p[1]] ?? $p[1]) . ' ' . $p[0];
    }
    return substr($tarihStr, 0, 10);
}

function kategoriIkon($ad, $tip) {
    $k = function_exists('mb_strtolower') ? mb_strtolower($ad, 'UTF-8') : strtolower($ad);
    if (strpos($k, 'kira') !== false) return 'bi-house-door-fill';
    if (strpos($k, 'market') !== false) return 'bi-cart3';
    if (strpos($k, 'fatura') !== false) return 'bi-lightning-charge-fill';
    if (strpos($k, 'yeme') !== false) return 'bi-cup-hot-fill';
    if (strpos($k, 'ulaşım') !== false || strpos($k, 'ulasim') !== false) return 'bi-bus-front-fill';
    if (strpos($k, 'eğlence') !== false || strpos($k, 'eglence') !== false) return 'bi-controller';
    if (strpos($k, 'sağlık') !== false || strpos($k, 'saglik') !== false) return 'bi-heart-pulse-fill';
    if (strpos($k, 'burs') !== false) return 'bi-mortarboard-fill';
    if (strpos($k, 'maaş') !== false || strpos($k, 'maas') !== false) return 'bi-cash-stack';
    if (strpos($k, 'ek gelir') !== false) return 'bi-briefcase-fill';
    if (strpos($k, 'yatırım') !== false || strpos($k, 'yatirim') !== false) return 'bi-graph-up-arrow';
    return ($tip === 'Gelir') ? 'bi-arrow-down-left-circle-fill' : 'bi-bag-fill';
}
?>
