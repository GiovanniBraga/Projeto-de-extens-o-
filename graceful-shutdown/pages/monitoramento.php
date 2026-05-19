<?php
/**
 * pages/monitoramento.php
 * ---------------------------------------------------------------------
 * Painel de monitoramento em tempo real.
 * Cada card representa um servidor com indicador LED animado e
 * botoes que disparam a simulacao de queda de energia / graceful
 * shutdown (sequencia automatica) ou religam o equipamento.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_pdo();

// Lista todos os servidores ORDENADOS por prioridade (1 = mais critico
// aparece primeiro), e depois por nome. Isso faz a tela ficar visualmente
// organizada do mais importante para o menos importante.
$servidores = $pdo->query(
    'SELECT * FROM servidores ORDER BY prioridade_shutdown ASC, nome_servidor ASC'
)->fetchAll();

// Variaveis usadas pelo header.php
$titulo_pagina = 'Monitoramento';
$pagina_atual  = 'monitoramento';
$scripts_extra = ['shutdown.js'];   // carrega o motor da simulacao no client

include __DIR__ . '/../includes/header.php';
?>

<div class="panel" style="margin-bottom: 20px;">
    <h2 class="panel-title">
        <i class="fa-solid fa-satellite-dish"></i> Central de Monitoramento ao vivo
    </h2>
    <p class="text-muted-2 mb-0">
        Clique em <strong>Simular Queda de Energia</strong> para iniciar o ciclo
        <span class="badge-status badge-online">ONLINE</span> &rarr;
        <span class="badge-status badge-backup">EM BACKUP</span> &rarr;
        <span class="badge-status badge-shutting">DESLIGANDO</span> &rarr;
        <span class="badge-status badge-offline">OFFLINE</span>.
        Cada transicao eh gravada no banco e no log de eventos.
    </p>
</div>

<div class="monitor-grid">
    <?php foreach ($servidores as $s):
        // Calcula as classes CSS para colorir o card e o LED conforme
        // o status atual do servidor. "match" eh um switch moderno do PHP 8.
        $statusKey = strtolower(str_replace(' ', '-', $s['status_servidor']));
        $cardCls = match ($s['status_servidor']) {
            'ONLINE'     => 'is-online',
            'EM BACKUP'  => 'is-backup',
            'DESLIGANDO' => 'is-shutting',
            'OFFLINE'    => 'is-offline',
            default      => '',
        };
        $ledCls = match ($s['status_servidor']) {
            'ONLINE'     => 'led-online',
            'EM BACKUP'  => 'led-backup',
            'DESLIGANDO' => 'led-shutting',
            default      => 'led-offline',
        };
    ?>
        <!--
            Cada card carrega data-attributes que o shutdown.js usa:
              data-id          -> ID do servidor para a chamada AJAX
              data-backup-secs -> quantos segundos a barra de progresso dura
        -->
        <article class="monitor-card <?= $cardCls ?>"
                 id="srv-<?= (int)$s['id'] ?>"
                 data-id="<?= (int)$s['id'] ?>"
                 data-backup-secs="<?= (int)$s['tempo_backup'] ?>">

            <div class="monitor-card-head">
                <h3 class="monitor-card-title"><?= h($s['nome_servidor']) ?></h3>
                <span class="badge-prio prio-<?= (int)$s['prioridade_shutdown'] ?>">
                    P<?= (int)$s['prioridade_shutdown'] ?>
                </span>
            </div>

            <div class="monitor-card-meta">
                <span class="monitor-card-ip"><?= h($s['ip_servidor']) ?></span>
                <span><i class="fa-solid fa-microchip"></i> <?= h($s['sistema_operacional']) ?></span>
            </div>

            <div class="monitor-card-status">
                <span class="led <?= $ledCls ?>" data-role="led"></span>
                <span data-role="status-badge">
                    <?= badge_status($s['status_servidor']) ?>
                </span>
                <span data-role="energia-badge" class="ms-auto">
                    <?= badge_energia($s['status_energia']) ?>
                </span>
            </div>

            <div class="progress" data-role="progress" style="display:none;">
                <div class="progress-bar" role="progressbar" style="width:0%;"></div>
            </div>

            <div class="monitor-card-actions">
                <button type="button" class="btn btn-sm btn-outline-warning"
                        data-action="queda" data-role="btn-queda">
                    <i class="fa-solid fa-bolt"></i> Simular Queda
                </button>
                <button type="button" class="btn btn-sm btn-cyan"
                        data-action="religar" data-role="btn-religar">
                    <i class="fa-solid fa-power-off"></i> Religar
                </button>
                <a class="btn btn-sm btn-ghost"
                   href="servidores_visualizar.php?id=<?= (int)$s['id'] ?>" title="Detalhes">
                    <i class="fa-solid fa-eye"></i>
                </a>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php if (!$servidores): ?>
    <div class="panel mt-3">
        <p class="text-muted-2 mb-0">
            Nenhum servidor cadastrado.
            <a href="servidores_cadastrar.php">Cadastre o primeiro</a>.
        </p>
    </div>
<?php endif; ?>

<!--
    CSRF token disponivel para o JavaScript ler via document.querySelector.
    O shutdown.js envia esse token em cada chamada ao api_status.php.
-->
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">

<?php include __DIR__ . '/../includes/footer.php'; ?>
