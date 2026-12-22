<?php require __DIR__ . '/../backend/kayit.php'; ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Hesap Oluştur | Cüzdanım</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; padding: 20px 0; }
        .login-card { border-radius: 16px; box-shadow: 0 15px 35px rgba(0,0,0,0.3); max-width: 450px; width: 100%; padding: 40px 30px; background: #ffffff; }
        .wallet-icon { width: 60px; height: 60px; background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 10px; box-shadow: 0 4px 10px rgba(30,60,114,0.3); }
        .input-group-text { background: #ffffff; border-right: none; }
        .form-control { border-left: none; padding-left: 0; }
        .form-control:focus { box-shadow: none; border-color: #dee2e6; }
        .input-group:focus-within { box-shadow: 0 0 0 0.25rem rgba(13,110,253,.25); border-radius: 0.375rem; }
        .input-group:focus-within .input-group-text, .input-group:focus-within .form-control { border-color: #86b7fe; }
    </style>
</head>
<body>
<div class="login-card text-center">
    <div class="wallet-icon"><i class="bi bi-person-plus-fill"></i></div>
    <h3 class="fw-bold text-dark mb-1">Hesap Oluştur</h3>
    <p class="text-muted small mb-4">Cüzdanım sistemine kayıt olun</p>
    
    <?php if($hata): ?>
        <div class="alert alert-danger py-2 small mb-4"><i class="bi bi-exclamation-circle me-1"></i> <?php echo htmlspecialchars($hata); ?></div>
    <?php endif; ?>
    <?php if($basari): ?>
        <div class="alert alert-success py-2 small mb-4"><i class="bi bi-check-circle me-1"></i> <?php echo htmlspecialchars($basari); ?></div>
    <?php endif; ?>

    <form action="kayit.php" method="POST" class="text-start">
        <div class="row mb-3">
            <div class="col-6">
                <label class="form-label fw-semibold text-secondary small">AD</label>
                <input type="text" name="ad" class="form-control border rounded px-3 py-2" required>
            </div>
            <div class="col-6">
                <label class="form-label fw-semibold text-secondary small">SOYAD</label>
                <input type="text" name="soyad" class="form-control border rounded px-3 py-2" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold text-secondary small">KULLANICI ADI</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person-badge-fill text-primary"></i></span>
                <input type="text" name="eposta" class="form-control" placeholder="Örn: cihan" required>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold text-secondary small">ŞİFRE</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock-fill text-primary"></i></span>
                <input type="password" name="sifre" class="form-control" placeholder="Şifre belirleyin" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mb-3"><i class="bi bi-person-check-fill me-1"></i> Kaydı Tamamla</button>
    </form>
    <div class="text-center border-top pt-3">
        <span class="text-muted small">Zaten hesabınız var mı?</span>
        <a href="login.php" class="text-decoration-none fw-bold small ms-1 text-primary">Giriş Yap</a>
    </div>
</div>
</body>
</html>