<?php
/**
 * includes/sidebar.php
 * ---------------------------------------------------------------------
 * Menu lateral fixo. A pagina chamadora pode definir $pagina_atual
 * para destacar o item correspondente.
 * ---------------------------------------------------------------------
 */
// $pagina_atual eh definido por cada pagina antes do include do header
$pagina_atual = $pagina_atual ?? '';
$BASE = base_url();

// Itens do menu lateral: rotulo, icone Font Awesome e URL
$itens = [
    'dashboard'     => ['rotulo' => 'Dashboard',      'icone' => 'fa-gauge-high',     'url' => $BASE . 'dashboard.php'],
    'servidores'    => ['rotulo' => 'Servidores',     'icone' => 'fa-server',         'url' => $BASE . 'pages/servidores_listar.php'],
    'monitoramento' => ['rotulo' => 'Monitoramento',  'icone' => 'fa-satellite-dish', 'url' => $BASE . 'pages/monitoramento.php'],
    'novo'          => ['rotulo' => 'Novo Servidor',  'icone' => 'fa-circle-plus',    'url' => $BASE . 'pages/servidores_cadastrar.php'],
];
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="app-brand">
        <img src="<?= h($BASE) ?>assets/img/logo.svg" alt="Logo" class="app-brand-logo">
        <div class="app-brand-text">
            <strong>Graceful</strong>
            <span>Shutdown</span>
        </div>
    </div>

    <div class="app-sidebar-section">CENTRAL DE MONITORAMENTO</div>

    <nav class="app-nav">
        <?php /* Loop pelos itens. A classe "active" destaca o item da pagina atual. */ ?>
        <?php foreach ($itens as $chave => $item): ?>
            <a href="<?= h($item['url']) ?>"
               class="app-nav-item <?= $pagina_atual === $chave ? 'active' : '' ?>">
                <i class="fa-solid <?= h($item['icone']) ?>"></i>
                <span><?= h($item['rotulo']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="app-sidebar-section">SISTEMA</div>
    <nav class="app-nav">
        <a href="<?= h($BASE) ?>logout.php" class="app-nav-item app-nav-danger">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Encerrar Sessao</span>
        </a>
    </nav>

    <div class="app-sidebar-footer">
        <div class="led led-online"></div>
        <small>Sistema operacional</small>
    </div>
</aside>
