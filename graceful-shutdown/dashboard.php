<?php
/**
 * dashboard.php
 * ---------------------------------------------------------------------
 * Painel principal de monitoramento.
 *  - Cards com totais (total/online/offline/em alerta)
 *  - Grafico donut de distribuicao por status
 *  - Grafico de barras por prioridade
 *  - Painel lateral de eventos recentes
 *  - Tabela com os ultimos servidores cadastrados
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

// Bloqueia o acesso de visitantes nao autenticados
require_login();

$pdo = get_pdo();

// ====================================================================
// CONSULTAS PARA OS INDICADORES (KPIs) DO TOPO
// ====================================================================

// Total de servidores cadastrados (count direto, sem prepared porque
// nao ha entrada do usuario na query)
$total = (int)$pdo->query('SELECT COUNT(*) FROM servidores')->fetchColumn();

// Quantidade de servidores em cada status (ONLINE, EM BACKUP, etc.)
$porStatus = $pdo->query(
    "SELECT status_servidor, COUNT(*) AS qt
     FROM servidores
     GROUP BY status_servidor"
)->fetchAll();

// Normaliza o resultado em um array com todas as chaves zeradas
// (assim o grafico mostra 0 para status que nao apareceram no SELECT)
$mapaStatus = ['ONLINE' => 0, 'EM BACKUP' => 0, 'DESLIGANDO' => 0, 'OFFLINE' => 0];
foreach ($porStatus as $row) {
    $mapaStatus[$row['status_servidor']] = (int)$row['qt'];
}

// Extrai os totais que os cards mostram
$onlines  = $mapaStatus['ONLINE'];
$offlines = $mapaStatus['OFFLINE'];

// Conta quantos servidores estao em status de energia diferente de NORMAL
// (ou seja: em alerta - QUEDA ou RESTABELECIDO)
$alertas  = (int)$pdo->query(
    "SELECT COUNT(*) FROM servidores WHERE status_energia <> 'NORMAL'"
)->fetchColumn();

// ====================================================================
// DADOS PARA O GRAFICO DE BARRAS (por prioridade de shutdown)
// ====================================================================
$porPrio = $pdo->query(
    'SELECT prioridade_shutdown AS p, COUNT(*) AS qt
     FROM servidores
     GROUP BY prioridade_shutdown
     ORDER BY prioridade_shutdown'
)->fetchAll();

// Pre-popula labels P1..P5 e zera os valores
$prioLabels = [];
$prioData   = [];
for ($i = 1; $i <= 5; $i++) {
    $prioLabels[] = 'P' . $i;
    $prioData[$i] = 0;
}
// Sobrepoe com os valores reais vindos do banco
foreach ($porPrio as $row) {
    $prioData[(int)$row['p']] = (int)$row['qt'];
}

// ====================================================================
// EVENTOS RECENTES (timeline da lateral)
// LEFT JOIN permite mostrar eventos cujo servidor ja foi excluido
// ====================================================================
$eventos = $pdo->query(
    "SELECT l.id, l.evento, l.descricao, l.criado_em, s.nome_servidor
     FROM log_eventos l
     LEFT JOIN servidores s ON s.id = l.servidor_id
     ORDER BY l.criado_em DESC, l.id DESC
     LIMIT 8"
)->fetchAll();

// ====================================================================
// ULTIMOS SERVIDORES CADASTRADOS (tabela compacta)
// ====================================================================
$ultimos = $pdo->query(
    'SELECT id, nome_servidor, ip_servidor, sistema_operacional,
            status_energia, status_servidor, prioridade_shutdown
     FROM servidores
     ORDER BY data_registro DESC, id DESC
     LIMIT 5'
)->fetchAll();

// Variaveis usadas pelo header.php para renderizar a pagina
$titulo_pagina = 'Dashboard';
$pagina_atual  = 'dashboard';        // destaca o item na sidebar
$scripts_extra = ['dashboard.js'];   // carrega o script dos graficos

// Inclui o cabecalho HTML + navbar + sidebar (esta pagina exige sessao)
include __DIR__ . '/includes/header.php';
?>

<!-- ============= KPIs ============= -->
<div class="kpi-grid">
    <div class="kpi-card kpi-total">
        <i class="fa-solid fa-server kpi-icon"></i>
        <div class="kpi-label">Total de Servidores</div>
        <div class="kpi-value"><?= (int)$total ?></div>
        <div class="kpi-hint">Maquinas monitoradas</div>
    </div>
    <div class="kpi-card kpi-online">
        <i class="fa-solid fa-circle-check kpi-icon"></i>
        <div class="kpi-label">Online</div>
        <div class="kpi-value"><?= (int)$onlines ?></div>
        <div class="kpi-hint">Em operacao normal</div>
    </div>
    <div class="kpi-card kpi-offline">
        <i class="fa-solid fa-power-off kpi-icon"></i>
        <div class="kpi-label">Offline</div>
        <div class="kpi-value"><?= (int)$offlines ?></div>
        <div class="kpi-hint">Desligados</div>
    </div>
    <div class="kpi-card kpi-alerta">
        <i class="fa-solid fa-bolt kpi-icon"></i>
        <div class="kpi-label">Alertas de Energia</div>
        <div class="kpi-value"><?= (int)$alertas ?></div>
        <div class="kpi-hint">Status diferente de NORMAL</div>
    </div>
</div>

<!-- ============= GRAFICOS ============= -->
<div class="grid-2">
    <div class="panel">
        <h2 class="panel-title"><i class="fa-solid fa-chart-pie"></i> Distribuicao por Status</h2>
        <canvas id="chartStatus"></canvas>
    </div>
    <div class="panel">
        <h2 class="panel-title"><i class="fa-solid fa-chart-column"></i> Servidores por Prioridade de Shutdown</h2>
        <canvas id="chartPrio"></canvas>
    </div>
</div>

<!-- ============= EVENTOS + ULTIMOS ============= -->
<div class="grid-2">
    <div class="panel">
        <h2 class="panel-title"><i class="fa-solid fa-list-check"></i> Eventos Recentes</h2>
        <?php if (!$eventos): ?>
            <p class="text-muted-2">Nenhum evento registrado ainda.</p>
        <?php else: ?>
            <ul class="timeline">
                <?php foreach ($eventos as $ev):
                    $tipoClasse = match (true) {
                        str_contains($ev['evento'], 'QUEDA')      => 'evt-queda',
                        str_contains($ev['evento'], 'BACKUP')     => 'evt-backup',
                        str_contains($ev['evento'], 'DESLIGANDO') => 'evt-shutting',
                        str_contains($ev['evento'], 'OFFLINE')    => 'evt-offline',
                        str_contains($ev['evento'], 'RELIGAR')    => 'evt-religar',
                        default                                   => '',
                    };
                ?>
                    <li class="<?= $tipoClasse ?>">
                        <span class="timeline-time">
                            <?= h(date('d/m H:i:s', strtotime($ev['criado_em']))) ?>
                        </span>
                        <?php if ($ev['nome_servidor']): ?>
                            <span class="timeline-srv"><?= h($ev['nome_servidor']) ?></span> &middot;
                        <?php endif; ?>
                        <strong><?= h($ev['evento']) ?></strong>
                        <div class="text-muted-2 small"><?= h($ev['descricao']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">
            <i class="fa-solid fa-clock-rotate-left"></i> Ultimos servidores cadastrados
            <a class="btn btn-sm btn-ghost ms-auto" href="pages/servidores_listar.php" style="margin-left:auto;">
                Ver todos <i class="fa-solid fa-arrow-right"></i>
            </a>
        </h2>
        <?php if (!$ultimos): ?>
            <p class="text-muted-2">Nenhum servidor cadastrado.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table-tech">
                    <thead>
                        <tr>
                            <th>Servidor</th>
                            <th>IP</th>
                            <th>Status</th>
                            <th>Prio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimos as $s): ?>
                            <tr>
                                <td>
                                    <strong><?= h($s['nome_servidor']) ?></strong><br>
                                    <small class="text-muted-2"><?= h($s['sistema_operacional']) ?></small>
                                </td>
                                <td class="ip-mono"><?= h($s['ip_servidor']) ?></td>
                                <td><?= badge_status($s['status_servidor']) ?></td>
                                <td>
                                    <span class="badge-prio prio-<?= (int)$s['prioridade_shutdown'] ?>">
                                        P<?= (int)$s['prioridade_shutdown'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!--
    Os dados dos graficos viajam do PHP para o JS por um objeto global
    serializado com json_encode (formato seguro e nativo do JavaScript).
    O dashboard.js le window.DASHBOARD_DATA e renderiza com Chart.js.
-->
<script>
    window.DASHBOARD_DATA = {
        statusLabels: <?= json_encode(array_keys($mapaStatus)) ?>,
        statusValues: <?= json_encode(array_values($mapaStatus)) ?>,
        prioLabels:   <?= json_encode($prioLabels) ?>,
        prioValues:   <?= json_encode(array_values($prioData)) ?>
    };
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
