<?php
require_once __DIR__ . '/config.php';
$xeberdarliq_sayi = min_stok_sayi($pdo);
$cari_sehife = $_GET['sehife'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_ADI ?></title>
    <link rel="stylesheet" href="/anbar/assets/css/style.css">
</head>
<body>

<div class="layout">
    <!-- Yan Panel -->
    <nav class="sidebar">
        <div class="sidebar-logo">
            <span class="logo-icon">📦</span>
            <span class="logo-text">Anbar<br><small>Sistemi</small></span>
        </div>
        <ul class="nav-menu">
            <li>
                <a href="?sehife=dashboard" class="nav-link <?= aktiv_sehife('dashboard') ?>">
                    <span class="nav-icon">🏠</span> Ana Səhifə
                </a>
            </li>
            <li class="nav-group-title">Məhsullar</li>
            <li>
                <a href="?sehife=mehsullar" class="nav-link <?= aktiv_sehife('mehsullar') ?>">
                    <span class="nav-icon">🛒</span> Məhsul Siyahısı
                </a>
            </li>
            <li>
                <a href="?sehife=kateqoriyalar" class="nav-link <?= aktiv_sehife('kateqoriyalar') ?>">
                    <span class="nav-icon">🗂️</span> Kateqoriyalar
                </a>
            </li>
            <li class="nav-group-title">Əməliyyatlar</li>
            <li>
                <a href="?sehife=alis" class="nav-link <?= aktiv_sehife('alis') ?>">
                    <span class="nav-icon">📥</span> Alış
                </a>
            </li>
            <li>
                <a href="?sehife=satis" class="nav-link <?= aktiv_sehife('satis') ?>">
                    <span class="nav-icon">📤</span> Satış
                </a>
            </li>
            <li class="nav-group-title">Hesabatlar</li>
            <li>
                <a href="?sehife=kontragentler" class="nav-link <?= aktiv_sehife('kontragentler') ?>">
                    <span class="nav-icon">🏢</span> Kontragentlər
                </a>
            </li>
            <li>
                <a href="?sehife=hesabat" class="nav-link <?= aktiv_sehife('hesabat') ?>">
                    <span class="nav-icon">📊</span> Satış Hesabatı
                </a>
            </li>
            <li>
                <a href="?sehife=stok_hereketler" class="nav-link <?= aktiv_sehife('stok_hereketler') ?>">
                    <span class="nav-icon">🔄</span> Stok Hərəkətləri
                </a>
            </li>
            <li>
                <a href="?sehife=audit" class="nav-link <?= aktiv_sehife('audit') ?>">
                    <span class="nav-icon">📋</span> Audit Log
                </a>
            </li>
        </ul>
        <?php if ($xeberdarliq_sayi > 0): ?>
        <div class="sidebar-alert">
            ⚠️ <strong><?= $xeberdarliq_sayi ?></strong> məhsul aşağı stokda!
        </div>
        <?php endif; ?>
    </nav>

    <!-- Əsas Məzmun -->
    <main class="main-content">
        <header class="top-bar">
            <div class="top-bar-left">
                <h1 class="page-title" id="page-title">
                    <?php
                    $basliqlat = [
                        'dashboard'       => '🏠 Ana Səhifə',
                        'mehsullar'       => '🛒 Məhsullar',
                        'kateqoriyalar'   => '🗂️ Kateqoriyalar',
                        'alis'            => '📥 Alış Əməliyyatı',
                        'satis'           => '📤 Satış Əməliyyatı',
                        'kontragentler'   => '🏢 Kontragentlər',
                        'hesabat'         => '📊 Satış Hesabatı',
                        'stok_hereketler' => '🔄 Stok Hərəkətləri',
                        'audit'           => '📋 Audit Log',
                    ];
                    echo $basliqlat[$cari_sehife] ?? '📦 Anbar Sistemi';
                    ?>
                </h1>
            </div>
            <div class="top-bar-right">
                <?php if ($xeberdarliq_sayi > 0): ?>
                <a href="?sehife=mehsullar&filter=az_stok" class="alert-badge">
                    ⚠️ <?= $xeberdarliq_sayi ?> Az Stok
                </a>
                <?php endif; ?>
                <span class="top-date"><?= date('d.m.Y H:i') ?></span>
            </div>
        </header>

        <div class="content-body">
