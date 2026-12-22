<?php
try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Önce ISLEM tablosundaki kayıtları, aynı kategorinin en küçük (ilk) ID'sine yönlendir
    $db->exec("
        UPDATE ISLEM
        SET kategori_id = (
            SELECT MIN(k2.kategori_id)
            FROM KATEGORI k2
            WHERE k2.kategori_adi = (
                SELECT k1.kategori_adi FROM KATEGORI k1 WHERE k1.kategori_id = ISLEM.kategori_id
            )
        )
    ");

    // 2. KATEGORI tablosundaki tekrarlı satırları sil (her kategoriden sadece 1 tane bırak)
    $db->exec("
        DELETE FROM KATEGORI
        WHERE kategori_id NOT IN (
            SELECT MIN(kategori_id)
            FROM KATEGORI
            GROUP BY kategori_adi
        )
    ");

    // 3. Mevcut veritabanına da UNIQUE kuralını ekle
    $db->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_kategori_adi_unique ON KATEGORI (kategori_adi)");

    echo "<h2>Tamam! Tekrarlı kategoriler temizlendi.</h2>";
    echo "<p>Artık bu dosyayı (kategori_temizle.php) silebilir ve <a href='../frontend/index.php'>Ana Sayfaya</a> dönebilirsin.</p>";

} catch (Exception $e) {
    echo "Hata oluştu: " . $e->getMessage();
}
?>