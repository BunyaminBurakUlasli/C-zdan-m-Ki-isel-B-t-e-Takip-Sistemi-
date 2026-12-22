<?php require __DIR__ . '/../backend/panel.php'; ?>
<!DOCTYPE html>
<html lang="tr" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cüzdanım — Akıllı Finans Paneli</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=5">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body data-theme="light">

    <!-- Modern Üst Gezinme Çubuğu -->
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand-area">
                <div class="brand-logo">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <h1 class="brand-title">Cüzdanım</h1>
                    <p class="brand-subtitle">Bütçenizin güncel durumu ve akıllı özeti</p>
                </div>
            </div>

            <div class="topbar-actions">
                <div class="wallet-pill">
                    <i class="bi bi-credit-card-2-front"></i>
                    <span><?php echo htmlspecialchars($cuzdan_adi); ?></span>
                </div>

                <button type="button" class="btn-primary-modern" onclick="ekleModalAc()">
                    <i class="bi bi-plus-lg"></i>
                    <span>Yeni İşlem</span>
                </button>

                <button type="button" id="tema-degistir" class="icon-btn" onclick="temaDegistir()" title="Tema Değiştir">
                    <i class="bi bi-moon-stars-fill" id="tema-ikon"></i>
                </button>

                <div class="user-chip">
                    <div class="user-avatar"><?php echo htmlspecialchars($basHarfler); ?></div>
                    <div class="user-meta">
                        <span class="user-name"><?php echo htmlspecialchars($adSoyad); ?></span>
                        <span class="user-role">Kişisel Hesap</span>
                    </div>
                </div>

                <a href="../backend/cikis.php" class="icon-btn logout-btn" title="Çıkış Yap">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </header>

    <main class="dashboard-wrapper">

        <!-- 1. SATIR: 4'LÜ KPI ÖZET KARTLARI -->
        <section class="kpi-grid">
            <!-- Hero Güncel Bakiye Kartı -->
            <div class="kpi-card kpi-hero">
                <div class="hero-orb hero-orb-1"></div>
                <div class="hero-orb hero-orb-2"></div>
                <div class="kpi-top">
                    <span class="kpi-label-light">GÜNCEL BAKİYE</span>
                    <span class="hero-tag"><i class="bi bi-shield-check"></i> <?php echo htmlspecialchars($cuzdan_adi); ?></span>
                </div>
                <div class="kpi-value-hero" id="ana-bakiye" data-bakiye="<?php echo $toplam_bakiye; ?>">
                    <?php echo paraFormat($toplam_bakiye); ?>
                </div>
                <div class="kpi-footer-hero">
                    <span><i class="bi bi-arrow-left-right"></i> <?php echo $islem_sayisi; ?> işlem kaydı</span>
                    <span class="status-pill <?php echo ($toplam_bakiye >= 0) ? 'pill-pos' : 'pill-neg'; ?>">
                        <i class="bi <?php echo ($toplam_bakiye >= 0) ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow'; ?>"></i>
                        <?php echo ($toplam_bakiye >= 0) ? 'Pozitif bütçe' : 'Açık bütçe'; ?>
                    </span>
                </div>
            </div>

            <!-- Toplam Gelir Kartı -->
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon icon-income"><i class="bi bi-arrow-down-left"></i></div>
                    <span class="kpi-chip chip-income">Gelir</span>
                </div>
                <span class="kpi-label">TOPLAM GELİR</span>
                <div class="kpi-value" id="kpi-gelir" data-tutar="<?php echo $toplam_gelir; ?>">
                    <?php echo paraFormat($toplam_gelir); ?>
                </div>
                <div class="kpi-sub">Bu ay eklenen: <strong><?php echo paraFormat($bu_ay_gelir); ?></strong></div>
            </div>

            <!-- Toplam Gider Kartı -->
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon icon-expense"><i class="bi bi-arrow-up-right"></i></div>
                    <span class="kpi-chip chip-expense">Gider</span>
                </div>
                <span class="kpi-label">TOPLAM GİDER</span>
                <div class="kpi-value" id="kpi-gider" data-tutar="<?php echo $toplam_gider; ?>">
                    <?php echo paraFormat($toplam_gider); ?>
                </div>
                <div class="kpi-sub">Bu ay harcanan: <strong><?php echo paraFormat($bu_ay_gider); ?></strong></div>
            </div>

            <!-- Tasarruf Oranı Kartı -->
            <div class="kpi-card">
                <div class="kpi-top">
                    <div class="kpi-icon icon-savings"><i class="bi bi-piggy-bank-fill"></i></div>
                    <span class="kpi-chip chip-savings">Verimlilik</span>
                </div>
                <span class="kpi-label">TASARRUF ORANI</span>
                <div class="kpi-value">
                    %<?php echo number_format(max(0, $tasarruf_orani), 1, ',', '.'); ?>
                </div>
                <div class="kpi-sub">
                    <?php echo ($toplam_bakiye >= 0)
                        ? 'Kalan net: <strong>' . paraFormat($toplam_bakiye) . '</strong>'
                        : 'Gelir fazlası yok'; ?>
                </div>
            </div>
        </section>

        <!-- 2. SATIR: ANALİZ GRAFİKLERİ -->
        <section class="content-grid">
            <!-- Sol: Nakit Akışı (6 Aylık Sütun Grafik) -->
            <div class="panel-card">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-bar-chart-line-fill text-primary"></i> Nakit Akışı</h2>
                        <p class="panel-desc">Son 6 ayın gelir ve gider karşılaştırması</p>
                    </div>
                    <div class="chart-legend-inline">
                        <span><i class="legend-dot dot-income"></i> Gelir</span>
                        <span><i class="legend-dot dot-expense"></i> Gider</span>
                    </div>
                </div>
                <div class="bar-chart-wrap">
                    <canvas id="nakitAkisiGrafik"></canvas>
                </div>
            </div>

            <!-- Sağ: Gider Dağılımı (Doughnut + Detay Listesi) -->
            <div class="panel-card">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-pie-chart-fill text-primary"></i> Gider Dağılımı</h2>
                        <p class="panel-desc">Kategori bazlı harcama oranları</p>
                    </div>
                </div>

                <?php if (count($grafikTutarlar) > 0): ?>
                    <div class="doughnut-stage">
                        <canvas id="kategoriGrafik"></canvas>
                        <div class="doughnut-center">
                            <span class="center-label">TOPLAM GİDER</span>
                            <span class="center-amount"><?php echo paraFormat($grafikToplamGider); ?></span>
                        </div>
                    </div>

                    <div class="category-breakdown">
                        <?php foreach ($grafikVerileri as $idx => $item):
                            $renk  = $grafikRenkler[$idx % count($grafikRenkler)];
                            $yuzde = ($grafikToplamGider > 0) ? round(($item['toplam'] / $grafikToplamGider) * 100) : 0;
                        ?>
                        <div class="breakdown-row">
                            <div class="breakdown-left">
                                <span class="legend-dot" style="background: <?php echo $renk; ?>;"></span>
                                <span class="breakdown-name"><?php echo htmlspecialchars($item['kategori_adi']); ?></span>
                            </div>
                            <div class="breakdown-right">
                                <span class="breakdown-pct">%<?php echo $yuzde; ?></span>
                                <span class="breakdown-val"><?php echo paraFormat($item['toplam']); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-pie-chart"></i>
                        <p>Grafik için henüz gider kaydı bulunmuyor.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- 3. SATIR: İŞLEM GEÇMİŞİ & AYLIK BÜTÇE KONTROLÜ -->
        <section class="content-grid">
            <!-- Sol: Son İşlemler (Filtreli & İkonlu Liste) -->
            <div class="panel-card">
                <div class="panel-header flex-wrap gap-2">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-clock-history text-primary"></i> İşlem Geçmişi</h2>
                        <p class="panel-desc"><?php echo htmlspecialchars($cuzdan_adi); ?> hareketleri — anlık arama ve düzenleme</p>
                    </div>
                    <div class="tx-toolbar">
                        <div class="filter-pills">
                            <button type="button" class="filter-btn active" onclick="filtrele('Tümü', this)">Tümü</button>
                            <button type="button" class="filter-btn" onclick="filtrele('Gelir', this)">Gelir</button>
                            <button type="button" class="filter-btn" onclick="filtrele('Gider', this)">Gider</button>
                        </div>
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="islemAra" placeholder="İşlem ara..." oninput="aramaUygula()">
                        </div>
                    </div>
                </div>

                <div class="tx-list" id="islemListesi">
                    <?php if (count($islemler) > 0): ?>
                        <?php foreach ($islemler as $satir):
                            $gelirMi = ($satir['islem_tipi'] === 'Gelir');
                            $ikon = kategoriIkon($satir['kategori_adi'], $satir['islem_tipi']);
                        ?>
                        <div class="tx-item"
                             id="satir-<?php echo $satir['islem_id']; ?>"
                             data-tip="<?php echo htmlspecialchars($satir['islem_tipi']); ?>"
                             data-arama="<?php echo htmlspecialchars(mb_strtolower($satir['kategori_adi'] . ' ' . $satir['aciklama'], 'UTF-8')); ?>">
                            <div class="tx-left">
                                <div class="tx-icon <?php echo $gelirMi ? 'tx-icon-income' : 'tx-icon-expense'; ?>">
                                    <i class="bi <?php echo $ikon; ?>"></i>
                                </div>
                                <div class="tx-info">
                                    <div class="tx-cat"><?php echo htmlspecialchars($satir['kategori_adi']); ?></div>
                                    <div class="tx-desc">
                                        <?php echo !empty($satir['aciklama']) ? htmlspecialchars($satir['aciklama']) : 'Açıklama yok'; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="tx-right">
                                <div class="tx-date"><?php echo turkceTarih($satir['islem_tarihi'], $ayIsimleri); ?></div>
                                <div class="tx-amount <?php echo $gelirMi ? 'amount-income' : 'amount-expense'; ?>">
                                    <?php echo ($gelirMi ? '+' : '-') . paraFormat($satir['miktar']); ?>
                                </div>
                                <div class="tx-actions">
                                    <button type="button" class="tx-btn tx-btn-edit" title="Düzenle"
                                        data-id="<?php echo $satir['islem_id']; ?>"
                                        data-tip="<?php echo htmlspecialchars($satir['islem_tipi'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-miktar="<?php echo $satir['miktar']; ?>"
                                        data-kategori="<?php echo $satir['kategori_id']; ?>"
                                        data-aciklama="<?php echo htmlspecialchars($satir['aciklama'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                        onclick="duzenleModalAc(this)">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button type="button" class="tx-btn tx-btn-del" title="Sil"
                                        onclick="islemSilAsenkron(<?php echo $satir['islem_id']; ?>)">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-receipt"></i>
                            <p>Henüz işlem kaydınız yok. Sağ üstten <strong>Yeni İşlem</strong> ekleyebilirsiniz.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sağ: Aylık Bütçe Limiti & Akıllı Durum -->
            <div class="side-stack">
                <div class="panel-card">
                    <div class="panel-header">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-speedometer2 text-primary"></i> Aylık Bütçe Kontrolü</h2>
                            <p class="panel-desc"><?php echo $ayIsimleri[date('m')] . ' ' . date('Y'); ?> harcama eşiği takibi</p>
                        </div>
                        <?php if ($limit_asildi): ?>
                            <span class="budget-badge badge-danger-soft">Limit Aşıldı</span>
                        <?php elseif ($limit_yaklasti): ?>
                            <span class="budget-badge badge-warn-soft">Eşiğe Yakın</span>
                        <?php elseif ($aylik_limit > 0): ?>
                            <span class="budget-badge badge-ok-soft">Kontrol Altında</span>
                        <?php else: ?>
                            <span class="budget-badge badge-neutral-soft">Limit Yok</span>
                        <?php endif; ?>
                    </div>

                    <div class="budget-stats">
                        <span class="budget-label">Kullanılan bütçe</span>
                        <span class="budget-percent <?php echo $limit_asildi ? 'text-danger' : ''; ?>">
                            %<?php echo ($aylik_limit > 0) ? $limit_gercek_yuzde : 0; ?>
                        </span>
                    </div>

                    <div class="modern-progress">
                        <div class="modern-progress-fill <?php echo $limit_asildi ? 'fill-danger' : ($limit_yaklasti ? 'fill-warn' : 'fill-ok'); ?>"
                             style="width: <?php echo ($aylik_limit > 0) ? $limit_bar_genislik : 0; ?>%;"></div>
                    </div>

                    <div class="budget-extremes">
                        <span>Harcanan: <strong><?php echo paraFormat($bu_ay_gider); ?></strong></span>
                        <span>Limit: <strong><?php echo ($aylik_limit > 0) ? paraFormat($aylik_limit) : 'Belirlenmedi'; ?></strong></span>
                    </div>

                    <?php if ($limit_asildi): ?>
                        <div class="insight-box insight-danger">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>Bu ayki giderleriniz limiti <strong><?php echo paraFormat($limit_asim_tutari); ?></strong> aştı.</span>
                        </div>
                    <?php elseif ($limit_yaklasti): ?>
                        <div class="insight-box insight-warn">
                            <i class="bi bi-exclamation-circle-fill"></i>
                            <span>Aylık limitinizin <strong>%<?php echo $limit_gercek_yuzde; ?></strong> seviyesine ulaştınız.</span>
                        </div>
                    <?php elseif ($aylik_limit > 0): ?>
                        <div class="insight-box insight-ok">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Harika! Kalan aylık harcama alanınız: <strong><?php echo paraFormat($aylik_limit - $bu_ay_gider); ?></strong></span>
                        </div>
                    <?php else: ?>
                        <div class="insight-box insight-neutral">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>Harcamalarınızı kontrol altında tutmak için aşağıdan aylık limit belirleyin.</span>
                        </div>
                    <?php endif; ?>

                    <form action="../backend/limit_guncelle.php" method="POST" class="budget-form">
                        <div class="budget-input-wrap">
                            <i class="bi bi-sliders"></i>
                            <input type="number" step="0.01" min="0" name="aylik_limit"
                                   value="<?php echo ($aylik_limit > 0) ? $aylik_limit : ''; ?>"
                                   placeholder="Yeni aylık limit (₺)">
                        </div>
                        <button type="submit" class="btn-save-limit">Kaydet</button>
                    </form>
                </div>

                <!-- Hızlı Özet Mini Kartı -->
                <div class="panel-card quick-wallet-card">
                    <div class="qw-left">
                        <div class="qw-icon"><i class="bi bi-safe2-fill"></i></div>
                        <div>
                            <div class="qw-title"><?php echo htmlspecialchars($cuzdan_adi); ?></div>
                            <div class="qw-sub">SQLite • PDO • Anlık Senkronizasyon</div>
                        </div>
                    </div>
                    <button type="button" class="btn-soft-action" onclick="ekleModalAc()">
                        <i class="bi bi-plus-circle"></i> Hızlı Ekle
                    </button>
                </div>
            </div>
        </section>

    </main>

    <!-- YENİ İŞLEM EKLEME MODALI -->
    <div id="ekleModal" class="modern-modal-backdrop">
        <div class="modern-modal">
            <div class="modern-modal-header">
                <div class="modal-title-group">
                    <div class="modal-icon-badge"><i class="bi bi-plus-lg"></i></div>
                    <div>
                        <h3>Yeni İşlem Ekle</h3>
                        <p>Gelir veya gider kaydını cüzdanınıza işleyin</p>
                    </div>
                </div>
                <button type="button" class="modal-close-btn" onclick="ekleModalKapat()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form action="../backend/islem_ekle.php" method="POST" class="modern-form">
                <div class="form-row-2">
                    <div class="field-group">
                        <label>İşlem Tipi</label>
                        <select name="islem_tipi" id="ekle-tip" onchange="kategorileriGuncelle('ekle-tip', 'ekle-kategori')" required>
                            <option value="Gider">Gider</option>
                            <option value="Gelir">Gelir</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label>Miktar (₺)</label>
                        <input type="number" step="0.01" min="0.01" name="miktar" placeholder="Örn: 1500" required>
                    </div>
                </div>
                <div class="field-group">
                    <label>Kategori</label>
                    <select name="kategori_id" id="ekle-kategori" required></select>
                </div>
                <div class="field-group">
                    <label>Açıklama</label>
                    <input type="text" name="aciklama" placeholder="Örn: Ev kirası, market alışverişi...">
                </div>
                <div class="modal-footer-btns">
                    <button type="button" class="btn-ghost" onclick="ekleModalKapat()">Vazgeç</button>
                    <button type="submit" class="btn-primary-modern flex-grow-1 justify-content-center">
                        <i class="bi bi-check2-circle"></i> İşlemi Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- İŞLEM GÜNCELLEME (UPDATE) MODALI -->
    <div id="duzenleModal" class="modern-modal-backdrop">
        <div class="modern-modal">
            <div class="modern-modal-header">
                <div class="modal-title-group">
                    <div class="modal-icon-badge badge-edit"><i class="bi bi-pencil-square"></i></div>
                    <div>
                        <h3>İşlemi Düzenle</h3>
                        <p>Mevcut kaydın bilgilerini güncelleyin</p>
                    </div>
                </div>
                <button type="button" class="modal-close-btn" onclick="duzenleModalKapat()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <form action="../backend/islem_guncelle.php" method="POST" class="modern-form">
                <input type="hidden" name="islem_id" id="duzenle-id">
                <div class="form-row-2">
                    <div class="field-group">
                        <label>İşlem Tipi</label>
                        <select name="islem_tipi" id="duzenle-tip" onchange="kategorileriGuncelle('duzenle-tip', 'duzenle-kategori')" required>
                            <option value="Gelir">Gelir</option>
                            <option value="Gider">Gider</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label>Miktar (₺)</label>
                        <input type="number" step="0.01" min="0.01" name="miktar" id="duzenle-miktar" required>
                    </div>
                </div>
                <div class="field-group">
                    <label>Kategori</label>
                    <select name="kategori_id" id="duzenle-kategori" required></select>
                </div>
                <div class="field-group">
                    <label>Açıklama</label>
                    <input type="text" name="aciklama" id="duzenle-aciklama">
                </div>
                <div class="modal-footer-btns">
                    <button type="button" class="btn-ghost" onclick="duzenleModalKapat()">Vazgeç</button>
                    <button type="submit" class="btn-primary-modern flex-grow-1 justify-content-center">
                        <i class="bi bi-check2-circle"></i> Değişiklikleri Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let nakitGrafikObj = null;
        let kategoriGrafikObj = null;
        let aktifTipFiltre = 'Tümü';
        const tumKategoriler = <?php echo json_encode($kategoriler, JSON_UNESCAPED_UNICODE); ?>;

        function trPara(deger) {
            return deger.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₺';
        }

        // Dinamik Kategori Filtreleme (Gelirse Gelir, Giderse Gider)
        function kategorileriGuncelle(tipSelectId, kategoriSelectId, seciliKategoriId = null) {
            const secilenTip = document.getElementById(tipSelectId).value;
            const katSelect  = document.getElementById(kategoriSelectId);
            katSelect.innerHTML = '';

            const filtrelenmis = tumKategoriler.filter(k => k.kategori_tipi === secilenTip);
            filtrelenmis.forEach(kat => {
                const option = document.createElement('option');
                option.value = kat.kategori_id;
                option.textContent = kat.kategori_adi;
                if (seciliKategoriId !== null && String(kat.kategori_id) === String(seciliKategoriId)) {
                    option.selected = true;
                }
                katSelect.appendChild(option);
            });
        }

        // Tema Değiştirme (Light/Dark + Grafik Senkronizasyonu)
        function temaDegistir() {
            const html = document.documentElement;
            const body = document.body;
            const ikon = document.getElementById('tema-ikon');
            const karanlikOlacak = body.getAttribute('data-theme') === 'light';

            body.setAttribute('data-theme', karanlikOlacak ? 'dark' : 'light');
            html.setAttribute('data-bs-theme', karanlikOlacak ? 'dark' : 'light');
            ikon.className = karanlikOlacak ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';

            grafikTemaGuncelle(karanlikOlacak);
        }

        function grafikTemaGuncelle(dark) {
            const yaziRenk = dark ? '#94a3b8' : '#64748b';
            const izgaraRenk = dark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(148, 163, 184, 0.22)';
            if (nakitGrafikObj) {
                nakitGrafikObj.options.scales.x.ticks.color = yaziRenk;
                nakitGrafikObj.options.scales.y.ticks.color = yaziRenk;
                nakitGrafikObj.options.scales.y.grid.color  = izgaraRenk;
                nakitGrafikObj.update();
            }
            if (kategoriGrafikObj) {
                kategoriGrafikObj.data.datasets[0].borderColor = dark ? '#111827' : '#ffffff';
                kategoriGrafikObj.update();
            }
        }

        // Modallar
        function ekleModalAc() {
            kategorileriGuncelle('ekle-tip', 'ekle-kategori');
            document.getElementById('ekleModal').classList.add('open');
        }
        function ekleModalKapat() {
            document.getElementById('ekleModal').classList.remove('open');
        }

        function duzenleModalAc(btn) {
            document.getElementById('duzenle-id').value = btn.dataset.id;
            document.getElementById('duzenle-tip').value = btn.dataset.tip;
            kategorileriGuncelle('duzenle-tip', 'duzenle-kategori', btn.dataset.kategori);
            document.getElementById('duzenle-miktar').value = btn.dataset.miktar;
            document.getElementById('duzenle-aciklama').value = btn.dataset.aciklama;
            document.getElementById('duzenleModal').classList.add('open');
        }
        function duzenleModalKapat() {
            document.getElementById('duzenleModal').classList.remove('open');
        }

        document.addEventListener('DOMContentLoaded', () => {
            kategorileriGuncelle('ekle-tip', 'ekle-kategori');
        });

        window.addEventListener('click', function(e) {
            if (e.target.id === 'ekleModal') ekleModalKapat();
            if (e.target.id === 'duzenleModal') duzenleModalKapat();
        });

        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                ekleModalKapat();
                duzenleModalKapat();
            }
        });

        // İşlem Listesi Filtreleme & Anlık Arama
        function filtrele(tip, buton) {
            aktifTipFiltre = tip;
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            buton.classList.add('active');
            aramaUygula();
        }

        function aramaUygula() {
            const aranan = document.getElementById('islemAra').value.trim().toLocaleLowerCase('tr-TR');
            document.querySelectorAll('.tx-item').forEach(item => {
                const tip = item.dataset.tip;
                const metin = item.dataset.arama || '';
                const tipUygun = (aktifTipFiltre === 'Tümü' || tip === aktifTipFiltre);
                const aramaUygun = (aranan === '' || metin.includes(aranan));
                item.style.display = (tipUygun && aramaUygun) ? 'flex' : 'none';
            });
        }

        // Asenkron Silme (Fetch API + SweetAlert2)
        async function islemSilAsenkron(islemId) {
            const sonuc = await Swal.fire({
                title: 'İşlemi Silmek Üzeresiniz',
                text: 'Seçtiğiniz finansal kayıt sistemden kalıcı olarak silinecektir. Onaylıyor musunuz?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Evet, Sil',
                cancelButtonText: 'İptal'
            });

            if (sonuc.isConfirmed) {
                try {
                    const response = await fetch('../backend/islem_sil.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ islem_id: islemId })
                    });
                    const data = await response.json();

                    if (data.success) {
                        const satir = document.getElementById('satir-' + islemId);
                        if (satir) satir.remove();

                        const miktar = parseFloat(data.miktar) || 0;
                        const bakiyeEl = document.getElementById('ana-bakiye');
                        let bakiye = parseFloat(bakiyeEl.dataset.bakiye) || 0;

                        if (data.islem_tipi === 'Gelir') {
                            bakiye -= miktar;
                            const gelirEl = document.getElementById('kpi-gelir');
                            let g = Math.max(0, (parseFloat(gelirEl.dataset.tutar) || 0) - miktar);
                            gelirEl.dataset.tutar = g;
                            gelirEl.innerText = trPara(g);
                        } else {
                            bakiye += miktar;
                            const giderEl = document.getElementById('kpi-gider');
                            let gd = Math.max(0, (parseFloat(giderEl.dataset.tutar) || 0) - miktar);
                            giderEl.dataset.tutar = gd;
                            giderEl.innerText = trPara(gd);
                        }

                        bakiyeEl.dataset.bakiye = bakiye;
                        bakiyeEl.innerText = trPara(bakiye);

                        Swal.fire({
                            icon: 'success',
                            title: 'Kayıt Silindi',
                            text: 'İşlem başarıyla kaldırıldı ve bakiyeniz anında güncellendi.',
                            confirmButtonColor: '#2563eb'
                        });
                    } else {
                        Swal.fire('Hata!', 'İşlem gerçekleştirilemedi: ' + data.mesaj, 'error');
                    }
                } catch (error) {
                    Swal.fire('Sistem Hatası!', 'Sunucu ile iletişim kurulamadı.', 'error');
                }
            }
        }

        // 1. Nakit Akışı (Son 6 Ay Sütun Grafik)
        const nakitCanvas = document.getElementById('nakitAkisiGrafik');
        if (nakitCanvas) {
            nakitGrafikObj = new Chart(nakitCanvas, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($ayEtiketleri, JSON_UNESCAPED_UNICODE); ?>,
                    datasets: [
                        {
                            label: 'Gelir',
                            data: <?php echo json_encode($ayGelirleri); ?>,
                            backgroundColor: '#10b981',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 22
                        },
                        {
                            label: 'Gider',
                            data: <?php echo json_encode($ayGiderleri); ?>,
                            backgroundColor: '#f43f5e',
                            borderRadius: 8,
                            borderSkipped: false,
                            maxBarThickness: 22
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: ctx => ' ' + ctx.dataset.label + ': ' + trPara(ctx.parsed.y || 0)
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#64748b', font: { family: 'Plus Jakarta Sans', weight: '600', size: 12 } }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: 'rgba(148, 163, 184, 0.22)' },
                            ticks: {
                                color: '#64748b',
                                font: { family: 'Plus Jakarta Sans', size: 11 },
                                callback: v => v === 0 ? '0 ₺' : (v >= 1000 ? (v / 1000) + 'k ₺' : v + ' ₺')
                            }
                        }
                    }
                }
            });
        }

        // 2. Kategori Bazlı Gider Dağılımı (Modern İnce Halka Grafik)
        const etiketler = <?php echo json_encode($grafikEtiketler, JSON_UNESCAPED_UNICODE); ?>;
        const tutarlar  = <?php echo json_encode($grafikTutarlar); ?>;
        const grafikCanvas = document.getElementById('kategoriGrafik');

        if (grafikCanvas && tutarlar.length > 0) {
            kategoriGrafikObj = new Chart(grafikCanvas, {
                type: 'doughnut',
                data: {
                    labels: etiketler,
                    datasets: [{
                        data: tutarlar,
                        backgroundColor: <?php echo json_encode($grafikRenkler); ?>,
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '73%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: ctx => ' ' + ctx.label + ': ' + trPara(ctx.parsed || 0)
                            }
                        }
                    }
                }
            });
        }

        // Bildirim ve Limit Aşımı Uyarıları
        <?php if (isset($_GET['kontrol'])): ?>
            <?php if ($limit_asildi): ?>
                Swal.fire({
                    icon: 'warning',
                    title: 'Aylık Bütçe Limiti Aşıldı!',
                    text: 'Bu ayki toplam gideriniz (<?php echo paraFormat($bu_ay_gider); ?>), belirlediğiniz <?php echo paraFormat($aylik_limit); ?> limitini <?php echo paraFormat($limit_asim_tutari); ?> aştı.',
                    confirmButtonColor: '#ef4444',
                    confirmButtonText: 'Anladım'
                });
            <?php elseif ($_GET['kontrol'] === 'guncellendi'): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'İşlem Güncellendi',
                    text: 'Seçtiğiniz kayıt başarıyla düzenlendi ve tüm grafikler güncellendi.',
                    confirmButtonColor: '#2563eb',
                    confirmButtonText: 'Tamam'
                });
            <?php elseif ($_GET['kontrol'] === 'limit'): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Bütçe Limiti Kaydedildi',
                    text: 'Aylık harcama limitiniz başarıyla güncellendi.',
                    confirmButtonColor: '#2563eb',
                    confirmButtonText: 'Tamam'
                });
            <?php endif; ?>
            window.history.replaceState({}, document.title, 'index.php');
        <?php endif; ?>
    </script>
</body>
</html>