<?php
/**
 * pages/servidores_listar.php
 * ---------------------------------------------------------------------
 * Listagem de servidores com pesquisa (nome ou IP) e acoes.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();   // Bloqueia acesso sem login

$pdo  = get_pdo();
$q    = input('q', 'GET');   // termo de busca via querystring (?q=...)
$BASE = base_url();

// ====================================================================
// CONSULTA DE SERVIDORES (com ou sem filtro de busca)
// ====================================================================
if ($q !== '') {
    // Busca por nome OU IP usando LIKE com prepared statement.
    // O coringa "%...%" eh adicionado no VALOR (parametro), nao na query,
    // entao mesmo que o usuario digite ' OR 1=1 -- , isso eh tratado
    // como dado literal - SEM risco de SQL Injection.
    $stmt = $pdo->prepare(
        'SELECT * FROM servidores
         WHERE nome_servidor LIKE :q OR ip_servidor LIKE :q
         ORDER BY nome_servidor ASC'
    );
    $stmt->execute([':q' => '%' . $q . '%']);
    $servidores = $stmt->fetchAll();
} else {
    // Sem filtro: lista todos ordenando por nome
    $servidores = $pdo->query(
        'SELECT * FROM servidores ORDER BY nome_servidor ASC'
    )->fetchAll();
}

// Variaveis usadas pelo header.php
$titulo_pagina = 'Servidores';
$pagina_atual  = 'servidores';

include __DIR__ . '/../includes/header.php';
?>

<div class="panel">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="panel-title mb-0">
            <i class="fa-solid fa-server"></i> Lista de Servidores
            <span class="text-muted-2 small ms-2">(<?= count($servidores) ?>)</span>
        </h2>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-2 form-tech">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Buscar por nome ou IP..." value="<?= h($q) ?>"
                       style="min-width:240px;">
                <button type="submit" class="btn btn-sm btn-cyan">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <?php if ($q !== ''): ?>
                    <a href="servidores_listar.php" class="btn btn-sm btn-ghost" title="Limpar">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                <?php endif; ?>
            </form>
            <a href="servidores_cadastrar.php" class="btn btn-sm btn-cyan">
                <i class="fa-solid fa-circle-plus"></i> Novo
            </a>
        </div>
    </div>

    <?php if (!$servidores): ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-circle-info"></i>
            <?= $q !== '' ? 'Nenhum servidor encontrado para "' . h($q) . '".'
                          : 'Nenhum servidor cadastrado ainda.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-tech">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Servidor</th>
                        <th>IP</th>
                        <th>SO</th>
                        <th>Energia</th>
                        <th>Status</th>
                        <th>Prioridade</th>
                        <th>T. Backup</th>
                        <th>Cadastro</th>
                        <th>Acoes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php /* Loop por cada servidor retornado da consulta */ ?>
                    <?php foreach ($servidores as $s): ?>
                        <tr>
                            <td class="text-muted-2"><?= (int)$s['id'] ?></td>
                            <td><strong><?= h($s['nome_servidor']) ?></strong></td>
                            <td class="ip-mono"><?= h($s['ip_servidor']) ?></td>
                            <td><?= h($s['sistema_operacional']) ?></td>
                            <td><?= badge_energia($s['status_energia']) ?></td>
                            <td><?= badge_status($s['status_servidor']) ?></td>
                            <td>
                                <span class="badge-prio prio-<?= (int)$s['prioridade_shutdown'] ?>">
                                    P<?= (int)$s['prioridade_shutdown'] ?>
                                </span>
                            </td>
                            <td class="text-muted-2"><?= (int)$s['tempo_backup'] ?>s</td>
                            <td class="text-muted-2">
                                <?= h(date('d/m/Y', strtotime($s['data_registro']))) ?>
                            </td>
                            <td class="actions">
                                <a href="servidores_visualizar.php?id=<?= (int)$s['id'] ?>"
                                   class="btn btn-sm btn-ghost" title="Visualizar">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="servidores_editar.php?id=<?= (int)$s['id'] ?>"
                                   class="btn btn-sm btn-ghost" title="Editar">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalExcluir<?= (int)$s['id'] ?>"
                                        title="Excluir">
                                    <i class="fa-solid fa-trash"></i>
                                </button>

                                <!--
                                    Modal de confirmacao de exclusao (Bootstrap).
                                    O form submete via POST para servidores_excluir.php
                                    levando o ID do servidor + token CSRF.
                                -->
                                <div class="modal fade" id="modalExcluir<?= (int)$s['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form method="POST" action="servidores_excluir.php"
                                              class="modal-content" style="background:#131a2e; color:#e5e7eb; border:1px solid #1f2a48;">
                                            <div class="modal-header" style="border-color:#1f2a48;">
                                                <h5 class="modal-title">
                                                    <i class="fa-solid fa-triangle-exclamation text-red"></i>
                                                    Confirmar exclusao
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white"
                                                        data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                Deseja realmente excluir o servidor
                                                <strong><?= h($s['nome_servidor']) ?></strong>
                                                (IP <?= h($s['ip_servidor']) ?>)?<br>
                                                <small class="text-muted-2">Esta acao nao pode ser desfeita.</small>
                                            </div>
                                            <div class="modal-footer" style="border-color:#1f2a48;">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">
                                                    Cancelar
                                                </button>
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fa-solid fa-trash"></i> Excluir
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
