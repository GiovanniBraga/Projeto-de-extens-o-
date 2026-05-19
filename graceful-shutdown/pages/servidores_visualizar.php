<?php
/**
 * pages/servidores_visualizar.php
 * ---------------------------------------------------------------------
 * Tela de detalhes (READ do CRUD).
 * Mostra os dados completos do servidor e seu historico de eventos.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_pdo();

// ID vem da querystring (?id=NN). Cast pra int impede injection.
$id  = (int)input('id', 'GET');

if ($id <= 0) {
    flash_set('erro', 'ID invalido.');
    redirect(base_url() . 'pages/servidores_listar.php');
}

// ====================================================================
// CARREGA OS DADOS DO SERVIDOR
// ====================================================================
$stmt = $pdo->prepare('SELECT * FROM servidores WHERE id = :id');
$stmt->execute([':id' => $id]);
$srv = $stmt->fetch();

// Nao existe? volta para a lista
if (!$srv) {
    flash_set('erro', 'Servidor nao encontrado.');
    redirect(base_url() . 'pages/servidores_listar.php');
}

// ====================================================================
// CARREGA OS ULTIMOS 25 EVENTOS deste servidor (timeline)
// ====================================================================
$logStmt = $pdo->prepare(
    'SELECT evento, descricao, criado_em
     FROM log_eventos
     WHERE servidor_id = :id
     ORDER BY criado_em DESC, id DESC
     LIMIT 25'
);
$logStmt->execute([':id' => $id]);
$logs = $logStmt->fetchAll();

$titulo_pagina = 'Detalhes do Servidor';
$pagina_atual  = 'servidores';

include __DIR__ . '/../includes/header.php';
?>

<div class="grid-2">
    <div class="panel">
        <h2 class="panel-title">
            <i class="fa-solid fa-server"></i> <?= h($srv['nome_servidor']) ?>
            <span class="text-muted-2 small ms-2">#<?= (int)$srv['id'] ?></span>
        </h2>

        <table class="table-tech" style="margin-top:8px;">
            <tbody>
                <tr>
                    <th style="width:200px;">IP</th>
                    <td class="ip-mono"><?= h($srv['ip_servidor']) ?></td>
                </tr>
                <tr>
                    <th>Sistema operacional</th>
                    <td><?= h($srv['sistema_operacional']) ?></td>
                </tr>
                <tr>
                    <th>Status de energia</th>
                    <td><?= badge_energia($srv['status_energia']) ?></td>
                </tr>
                <tr>
                    <th>Status do servidor</th>
                    <td><?= badge_status($srv['status_servidor']) ?></td>
                </tr>
                <tr>
                    <th>Prioridade de shutdown</th>
                    <td>
                        <span class="badge-prio prio-<?= (int)$srv['prioridade_shutdown'] ?>">
                            P<?= (int)$srv['prioridade_shutdown'] ?>
                        </span>
                        <?= ['', 'Critica','Alta','Media','Baixa','Minima'][(int)$srv['prioridade_shutdown']] ?? '' ?>
                    </td>
                </tr>
                <tr>
                    <th>Tempo de backup</th>
                    <td><?= (int)$srv['tempo_backup'] ?> segundos</td>
                </tr>
                <tr>
                    <th>Data de registro</th>
                    <td><?= h(date('d/m/Y H:i:s', strtotime($srv['data_registro']))) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="d-flex gap-2 mt-3">
            <a href="servidores_listar.php" class="btn btn-ghost">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
            <a href="servidores_editar.php?id=<?= (int)$srv['id'] ?>" class="btn btn-cyan">
                <i class="fa-solid fa-pen-to-square"></i> Editar
            </a>
            <a href="monitoramento.php#srv-<?= (int)$srv['id'] ?>" class="btn btn-ghost">
                <i class="fa-solid fa-satellite-dish"></i> Ir para monitoramento
            </a>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">
            <i class="fa-solid fa-clock-rotate-left"></i> Historico de Eventos
        </h2>
        <?php if (!$logs): ?>
            <p class="text-muted-2">Nenhum evento registrado para este servidor.</p>
        <?php else: ?>
            <ul class="timeline">
                <?php foreach ($logs as $ev):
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
                        <strong><?= h($ev['evento']) ?></strong>
                        <div class="text-muted-2 small"><?= h($ev['descricao']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
