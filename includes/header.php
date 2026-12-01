<?php
// includes/header.php
// Requer que as variáveis $pageTitle e $activePage estejam definidas
require_once __DIR__ . '/../config/functions.php';
if (!isset($pageTitle))  $pageTitle  = APP_NAME;
if (!isset($activePage)) $activePage = '';
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <?php if (isset($extraCss)) echo $extraCss; ?>
    <?php if (isset($extraJs)) echo $extraJs; ?>
</head>
<body>
<div class="app-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
              <!--  <i class="fas fa-desktop"></i>-->
               <img src="./assets/img/pclogo.png" alt="">
            
                <span class="sidebar-logo-text"><?= APP_NAME ?></span>
            </div>
            <button class="sidebar-toggle-btn" id="sidebarToggle" title="Recolher menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <?php  
            if (isAdminOrTec()){  ?>
                         <a href="<?= APP_URL ?>/index.php"
                class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
           <?php 
            }
            ?>

             
            
            <div class="nav-section-title">Help Desk</div>

            <a href="<?= APP_URL ?>/modules/chamados/index.php"
               class="nav-item <?= $activePage === 'chamados' ? 'active' : '' ?>">
                <i class="fas fa-ticket-alt"></i>
                <span>Chamados</span>
            </a>

            <a href="<?= APP_URL ?>/modules/manutencoes/index.php"
               class="nav-item <?= $activePage === 'manutencoes' ? 'active' : '' ?>">
                <i class="fas fa-tools"></i>
                <span>Manutenções</span>
            </a>

            <div class="nav-section-title">Ativos de TI</div>

            <a href="<?= APP_URL ?>/modules/equipamentos/index.php"
               class="nav-item <?= $activePage === 'equipamentos' ? 'active' : '' ?>">
                <i class="fas fa-server"></i>
                <span>Equipamentos</span>
            </a>

            <a href="<?= APP_URL ?>/modules/pecas/index.php"
               class="nav-item <?= $activePage === 'pecas' ? 'active' : '' ?>">
                <i class="fas fa-boxes"></i>
                <span>Peças / Estoque</span>
            </a>

            <div class="nav-section-title">Conhecimento</div>

            <a href="<?= APP_URL ?>/modules/base_conhecimento/index.php"
               class="nav-item <?= $activePage === 'base_conhecimento' ? 'active' : '' ?>">
                <i class="fas fa-book-open"></i>
                <span>Base de Conhecimento</span>
            </a>

            <?php if (isAdminOrTec()): ?>
            <a href="<?= APP_URL ?>/modules/relatorios/index.php"
               class="nav-item <?= $activePage === 'relatorios' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Relatórios</span>
            </a>
            <?php endif; ?>

            <?php if (isAdmin()): ?>
            <div class="nav-section-title">Administração</div>

            <a href="<?= APP_URL ?>/modules/setores/index.php"
               class="nav-item <?= $activePage === 'setores' ? 'active' : '' ?>">
                <i class="fas fa-building"></i>
                <span>Setores</span>
            </a>

            <a href="<?= APP_URL ?>/modules/usuarios/index.php"
               class="nav-item <?= $activePage === 'usuarios' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Usuários</span>
            </a>

            <a href="<?= APP_URL ?>/modules/sla/index.php"
               class="nav-item <?= $activePage === 'sla' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i>
                <span>SLA</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-user-avatar">
                    <?= strtoupper(substr($user['nome'], 0, 1)) ?>
                </div>
                <div class="sidebar-user-info">
                    <span class="sidebar-user-name"><?= h($user['nome']) ?></span>
                    <span class="sidebar-user-role"><?= h(ucfirst($user['tipo'])) ?></span>
                </div>
            </div>
            <a href="<?= APP_URL ?>/logout.php" class="btn-logout" title="Sair">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>

    <!-- CONTEÚDO PRINCIPAL -->
    <main class="main-content" id="mainContent">
        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title"><?= h($pageTitle) ?></h1>
            </div>
            <div class="topbar-right">
                <span class="topbar-date">
                    <i class="fas fa-calendar-alt"></i>
                    <?= date('d/m/Y') ?>
                </span>
                <a href="<?= APP_URL ?>/logout.php" class="topbar-logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Sair</span>
                </a>
            </div>
        </header>

        <div class="page-content">
