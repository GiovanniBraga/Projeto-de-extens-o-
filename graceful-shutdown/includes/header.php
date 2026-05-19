<?php
/**
 * includes/header.php
 * ---------------------------------------------------------------------
 * Cabecalho HTML compartilhado por todas as paginas privadas.
 * Espera-se que a pagina chamadora defina:
 *   $titulo_pagina (string)
 *   $pagina_atual  (string)  para destacar o item da sidebar
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/auth.php';
require_login();                        // bloqueia se nao houver sessao

$usuario = current_user();              // dados do logado p/ exibir na navbar
$titulo  = $titulo_pagina ?? 'Painel';  // titulo customizado por pagina
$BASE    = base_url();                  // url base do projeto
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titulo) ?> &middot; Graceful Shutdown</title>

    <!-- Bootstrap 5 - grid, componentes e utilitarios (via CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome - icones (via CDN) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <!-- CSS do nosso sistema (tema escuro) -->
    <link href="<?= h($BASE) ?>assets/css/style.css" rel="stylesheet">
    <!-- Favicon: o proprio logo SVG -->
    <link rel="icon" type="image/svg+xml" href="<?= h($BASE) ?>assets/img/logo.svg">
</head>
<body class="app-body">

<div class="app-shell">

    <!-- ============= SIDEBAR ============= -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- ============= CONTEUDO PRINCIPAL ============= -->
    <main class="app-main">

        <!-- Navbar superior -->
        <nav class="app-navbar">
            <div class="app-navbar-left">
                <button class="btn btn-sm btn-toggle d-lg-none" id="toggleSidebar" aria-label="Abrir menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1 class="app-navbar-title">
                    <i class="fa-solid fa-shield-halved text-cyan"></i>
                    <?= h($titulo) ?>
                </h1>
            </div>
            <div class="app-navbar-right">
                <span class="app-clock" id="appClock"><i class="fa-regular fa-clock"></i> --:--:--</span>
                <span class="app-user">
                    <i class="fa-solid fa-user-shield"></i>
                    <?= h($usuario['nome'] ?: $usuario['usuario']) ?>
                    <small class="text-muted-2">(<?= h($usuario['perfil']) ?>)</small>
                </span>
                <a class="btn btn-sm btn-outline-danger" href="<?= h($BASE) ?>logout.php" title="Sair">
                    <i class="fa-solid fa-right-from-bracket"></i> Sair
                </a>
            </div>
        </nav>

        <!--
            Mensagens FLASH: alertas vindos do redirect anterior
            (sucesso, erro, aviso). Aparecem uma unica vez.
        -->
        <?php foreach (flash_get() as $f): ?>
            <?php
                $cor = match ($f['tipo']) {
                    'sucesso' => 'alert-success',
                    'erro'    => 'alert-danger',
                    'aviso'   => 'alert-warning',
                    default   => 'alert-info',
                };
            ?>
            <div class="alert <?= $cor ?> alert-dismissible fade show app-flash" role="alert">
                <?= h($f['msg']) ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endforeach; ?>

        <div class="app-content">
