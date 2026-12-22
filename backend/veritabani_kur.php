<?php
try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. KULLANICI Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS KULLANICI (
        kullanici_id INTEGER PRIMARY KEY AUTOINCREMENT,
        ad TEXT NOT NULL,
        soyad TEXT NOT NULL,
        eposta TEXT UNIQUE NOT NULL,
        sifre_hash TEXT NOT NULL,
        kayit_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
        telefon TEXT
    )");

    // 2. KATEGORİ Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS KATEGORI (
        kategori_id INTEGER PRIMARY KEY AUTOINCREMENT,
        kategori_adi TEXT UNIQUE NOT NULL,
        kategori_tipi TEXT NOT NULL
    )");

    // 3. CÜZDAN Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS CUZDAN (
        cuzdan_id INTEGER PRIMARY KEY AUTOINCREMENT,
        kullanici_id INTEGER NOT NULL,
        cuzdan_adi TEXT NOT NULL,
        bakiye REAL DEFAULT 0.0,
        para_birimi TEXT DEFAULT 'TL',
        aylik_limit REAL DEFAULT 0.0,
        olusturulma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (kullanici_id) REFERENCES KULLANICI (kullanici_id)
    )");

    // 4. İŞLEM Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS ISLEM (
        islem_id INTEGER PRIMARY KEY AUTOINCREMENT,
        cuzdan_id INTEGER NOT NULL,
        kategori_id INTEGER NOT NULL,
        miktar REAL NOT NULL,
        islem_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
        islem_tipi TEXT NOT NULL,
        aciklama TEXT,
        FOREIGN KEY (cuzdan_id) REFERENCES CUZDAN (cuzdan_id),
        FOREIGN KEY (kategori_id) REFERENCES KATEGORI (kategori_id)
    )");

    // Varsayılan Kategoriler
    $kategoriler = [
        ['Maaş', 'Gelir'], ['Burs', 'Gelir'], ['Ek Gelir', 'Gelir'],
        ['Yatırım', 'Gelir'], ['Diğer Gelir', 'Gelir'],
        ['Kira', 'Gider'], ['Fatura', 'Gider'], ['Market', 'Gider'],
        ['Yeme-İçme', 'Gider'], ['Ulaşım', 'Gider'], ['Eğlence', 'Gider'],
        ['Sağlık', 'Gider'], ['Diğer Gider', 'Gider']
    ];
    $stmt = $db->prepare("INSERT OR IGNORE INTO KATEGORI (kategori_adi, kategori_tipi) VALUES (?, ?)");
    foreach ($kategoriler as $kat) {
        $stmt->execute($kat);
    }

    echo "<h1>Harika! 4 Tablolu Veritabanı Başarıyla Oluşturuldu.</h1>";
    echo "<p>Artık <a href='../frontend/kayit.php'>Kayıt Sayfasına</a> gidebilirsiniz.</p>";

} catch (Exception $e) {
    echo "Hata oluştu: " . $e->getMessage();
}
?>