<?php
// Verilənlər Bazası Konfiqurasiyası
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'anbar_db');
define('SITE_ADI', 'Anbar İdarəetmə Sistemi');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:30px;background:#fee;border:1px solid #f00;border-radius:8px;margin:20px;">
        <h2>❌ Verilənlər bazasına qoşulmaq mümkün olmadı</h2>
        <p>' . htmlspecialchars($e->getMessage()) . '</p>
        <p>Zəhmət olmasa <code>includes/config.php</code> faylındakı parametrləri yoxlayın.</p>
    </div>');
}

// Yardımçı Funksiyalar
function audit($pdo, $cedvel, $emeliyyat, $qeyd) {
    $stmt = $pdo->prepare("INSERT INTO audit_log (cedvel, emeliyyat, qeyd) VALUES (?,?,?)");
    $stmt->execute([$cedvel, $emeliyyat, $qeyd]);
}

function format_qiymet($mebleg) {
    return number_format((float)$mebleg, 2, '.', ' ') . ' ₼';
}

function format_miqdar($miqdar) {
    return number_format((float)$miqdar, 3, '.', ' ');
}

function aktiv_sehife($sehife) {
    return (isset($_GET['sehife']) && $_GET['sehife'] === $sehife) ? 'active' : '';
}

function emr_no_yarat($prefix = 'EMR') {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

function min_stok_sayi($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM mehsullar WHERE stok_miqdar <= min_stok AND status='aktiv'");
    return $stmt->fetchColumn();
}
?>
