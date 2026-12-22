<?php
session_start();
header('Content-Type: application/json'); // Geriye JSON (Asenkron) veri döndüreceğiz

// Güvenlik: Oturum yoksa reddet
if (!isset($_SESSION['kullanici_id'])) {
    echo json_encode(['success' => false, 'mesaj' => 'Oturum yok']);
    exit;
}

// JavaScript'ten Asenkron (Fetch API) ile gelen veriyi okuma
$veri = json_decode(file_get_contents('php://input'), true);
$islem_id = isset($veri['islem_id']) ? intval($veri['islem_id']) : 0;
$cuzdan_id = $_SESSION['cuzdan_id'];

if ($islem_id > 0) {
    try {
        $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Önce işlemin ne kadar olduğunu öğrenelim (Bakiyeyi JS ile güncellemek için)
        $kontrol = $db->prepare("SELECT miktar, islem_tipi FROM ISLEM WHERE islem_id = ? AND cuzdan_id = ?");
        $kontrol->execute([$islem_id, $cuzdan_id]);
        $islem = $kontrol->fetch(PDO::FETCH_ASSOC);

        if ($islem) {
            // Kaydı veritabanından sil
            $sil_sorgu = $db->prepare("DELETE FROM ISLEM WHERE islem_id = ? AND cuzdan_id = ?");
            $sil_sorgu->execute([$islem_id, $cuzdan_id]);
            
            // Başarı durumunu, miktarı ve tipi JS'ye geri gönder
            echo json_encode([
                'success' => true, 
                'miktar' => $islem['miktar'], 
                'islem_tipi' => $islem['islem_tipi']
            ]);
        } else {
            echo json_encode(['success' => false, 'mesaj' => 'İşlem size ait değil veya bulunamadı.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'mesaj' => 'Veritabanı Hatası!']);
    }
} else {
    echo json_encode(['success' => false, 'mesaj' => 'Geçersiz ID.']);
}
?>