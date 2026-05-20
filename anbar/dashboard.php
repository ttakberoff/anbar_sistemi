<?php
require_once 'config.php';
include 'header.php';
// Ana Səhifə - Dashboard
$stmt = $pdo->query("SELECT COUNT(*) FROM mehsullar WHERE status='aktiv'");
$mehsul_sayi = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM mehsullar WHERE stok_miqdar <= min_stok AND status='aktiv'");
$az_stok_sayi = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM kontragentler WHERE status='aktiv'");
$kontragent_sayi = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(umumi_mebleg),0) FROM satis_emrler WHERE status='tamamlandi' AND MONTH(tarix)=MONTH(CURDATE()) AND YEAR(tarix)=YEAR(CURDATE())");
$bu_ay_satis = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COALESCE(SUM(umumi_mebleg),0) FROM alis_emrler WHERE status='tamamlandi' AND MONTH(tarix)=MONTH(CURDATE()) AND YEAR(tarix)=YEAR(CURDATE())");
$bu_ay_alis = $stmt->fetchColumn();

// Son satışlar
$son_satislar = $pdo->query("
    SELECT s.emr_no, s.tarix, s.umumi_mebleg, s.status,
           k.ad AS kontragent
    FROM satis_emrler s
    LEFT JOIN kontragentler k ON k.id = s.kontragent_id
    ORDER BY s.yaradilma_tarixi DESC LIMIT 5
")->fetchAll();

// Az stoklu məhsullar
$az_stoklu = $pdo->query("
    SELECT m.ad, m.stok_miqdar, m.min_stok, m.vahid,
           k.ad AS kateqoriya
    FROM mehsullar m
    LEFT JOIN kateqoriyalar k ON k.id = m.kateqoriya_id
    WHERE m.stok_miqdar <= m.min_stok AND m.status='aktiv'
    ORDER BY (m.stok_miqdar / m.min_stok) ASC
    LIMIT 8
")->fetchAll();
?>

<!-- STAT KARTLAR -->
<div class="stats-grid">
    <div class="stat-card blue">
        <span class="stat-icon">🛒</span>
        <span class="stat-value"><?= $mehsul_sayi ?></span>
        <span class="stat-label">Aktiv Məhsul</span>
    </div>
    <div class="stat-card green">
        <span class="stat-icon">📤</span>
        <span class="stat-value"><?= format_qiymet($bu_ay_satis) ?></span>
        <span class="stat-label">Bu Ay Satış</span>
    </div>
    <div class="stat-card blue">
        <span class="stat-icon">📥</span>
        <span class="stat-value"><?= format_qiymet($bu_ay_alis) ?></span>
        <span class="stat-label">Bu Ay Alış</span>
    </div>
    <div class="stat-card <?= $az_stok_sayi > 0 ? 'red' : 'green' ?>">
        <span class="stat-icon"><?= $az_stok_sayi > 0 ? '⚠️' : '✅' ?></span>
        <span class="stat-value"><?= $az_stok_sayi ?></span>
        <span class="stat-label">Az Stok Xəbərdarlığı</span>
    </div>
    <div class="stat-card yellow">
        <span class="stat-icon">🏢</span>
        <span class="stat-value"><?= $kontragent_sayi ?></span>
        <span class="stat-label">Aktiv Kontragent</span>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

    <!-- Son Satışlar -->
    <div class="card">
        <div class="card-header">
            <h2>📤 Son Satışlar</h2>
            <a href="?sehife=satis" class="btn btn-outline btn-sm">Hamısı</a>
        </div>
        <div class="table-wrap">
            <?php if ($son_satislar): ?>
            <table>
                <thead><tr>
                    <th>Emr №</th><th>Kontragent</th><th>Tarix</th><th>Məbləğ</th>
                </tr></thead>
                <tbody>
                <?php foreach ($son_satislar as $s): ?>
                <tr>
                    <td class="mono"><?= htmlspecialchars($s['emr_no']) ?></td>
                    <td><?= htmlspecialchars($s['kontragent'] ?? '—') ?></td>
                    <td><?= $s['tarix'] ?></td>
                    <td class="mono"><?= format_qiymet($s['umumi_mebleg']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">📭</div>Hələ satış yoxdur</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Az Stoklu Məhsullar -->
    <div class="card">
        <div class="card-header">
            <h2>⚠️ Az Stoklu Məhsullar</h2>
            <a href="?sehife=mehsullar&filter=az_stok" class="btn btn-outline btn-sm">Hamısı</a>
        </div>
        <div class="table-wrap">
            <?php if ($az_stoklu): ?>
            <table>
                <thead><tr>
                    <th>Məhsul</th><th>Stok</th><th>Minimum</th>
                </tr></thead>
                <tbody>
                <?php foreach ($az_stoklu as $m): ?>
                <?php
                    $faiz = $m['min_stok'] > 0 ? min(100, ($m['stok_miqdar'] / $m['min_stok']) * 100) : 0;
                    $renk = $faiz <= 30 ? '#ef4444' : ($faiz <= 70 ? '#f59e0b' : '#10b981');
                ?>
                <tr>
                    <td><?= htmlspecialchars($m['ad']) ?></td>
                    <td>
                        <div class="stok-bar-wrap">
                            <div class="stok-bar">
                                <div class="stok-bar-fill" style="width:<?= $faiz ?>%; background:<?= $renk ?>"></div>
                            </div>
                            <span class="stok-label"><?= format_miqdar($m['stok_miqdar']) ?> <?= $m['vahid'] ?></span>
                        </div>
                    </td>
                    <td class="text-sm"><?= format_miqdar($m['min_stok']) ?> <?= $m['vahid'] ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">✅</div>Bütün stoklar normaldır</div>
            <?php endif; ?>
        </div>
    </div>

</div>
