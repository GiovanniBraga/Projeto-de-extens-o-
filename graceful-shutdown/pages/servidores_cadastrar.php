<?php
/**
 * pages/servidores_cadastrar.php
 * ---------------------------------------------------------------------
 * Formulario de cadastro (CREATE do CRUD).
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$erros = [];                 // acumula mensagens de validacao
// Estado inicial do formulario (valores padrao)
$dados = [
    'nome_servidor'       => '',
    'ip_servidor'         => '',
    'sistema_operacional' => '',
    'status_energia'      => 'NORMAL',
    'status_servidor'     => 'ONLINE',
    'prioridade_shutdown' => 3,
    'tempo_backup'        => 5,
];

// ====================================================================
// PROCESSAMENTO DO POST (clique em "Salvar servidor")
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Token CSRF (gerado quando a pagina foi carregada via GET)
    csrf_check();

    // Captura todos os campos sanitizando-os
    $dados['nome_servidor']       = input('nome_servidor');
    $dados['ip_servidor']         = input('ip_servidor');
    $dados['sistema_operacional'] = input('sistema_operacional');
    $dados['status_energia']      = input('status_energia');
    $dados['status_servidor']     = input('status_servidor');
    $dados['prioridade_shutdown'] = (int)input('prioridade_shutdown'); // cast garante numero
    $dados['tempo_backup']        = (int)input('tempo_backup');

    // ---------------- VALIDACOES (server-side, mesmo havendo HTML5) ----------------
    if ($dados['nome_servidor'] === '' || mb_strlen($dados['nome_servidor']) > 80) {
        $erros[] = 'Nome do servidor obrigatorio (max. 80 caracteres).';
    }
    // filter_var com FILTER_VALIDATE_IP aceita IPv4 e IPv6
    if ($dados['ip_servidor'] === '' || !filter_var($dados['ip_servidor'], FILTER_VALIDATE_IP)) {
        $erros[] = 'Informe um endereco IP valido (IPv4 ou IPv6).';
    }
    if ($dados['sistema_operacional'] === '') {
        $erros[] = 'Sistema operacional obrigatorio.';
    }
    // Whitelist de status de energia (qualquer outro valor eh rejeitado)
    if (!in_array($dados['status_energia'], ['NORMAL','QUEDA','RESTABELECIDO'], true)) {
        $erros[] = 'Status de energia invalido.';
    }
    // Whitelist de status do servidor
    if (!in_array($dados['status_servidor'], ['ONLINE','EM BACKUP','DESLIGANDO','OFFLINE'], true)) {
        $erros[] = 'Status do servidor invalido.';
    }
    // Prioridade deve estar entre 1 e 5
    if ($dados['prioridade_shutdown'] < 1 || $dados['prioridade_shutdown'] > 5) {
        $erros[] = 'Prioridade deve estar entre 1 e 5.';
    }
    // Tempo razoavel: 0s ate 1 hora
    if ($dados['tempo_backup'] < 0 || $dados['tempo_backup'] > 3600) {
        $erros[] = 'Tempo de backup invalido (0 a 3600 segundos).';
    }

    // Se passou em todas as validacoes, persiste no banco
    if (!$erros) {
        try {
            // INSERT com prepared statement (anti SQL Injection)
            $stmt = get_pdo()->prepare(
                'INSERT INTO servidores
                    (nome_servidor, ip_servidor, sistema_operacional,
                     status_energia, status_servidor,
                     prioridade_shutdown, tempo_backup)
                 VALUES (:n, :ip, :so, :se, :ss, :p, :t)'
            );
            $stmt->execute([
                ':n'  => $dados['nome_servidor'],
                ':ip' => $dados['ip_servidor'],
                ':so' => $dados['sistema_operacional'],
                ':se' => $dados['status_energia'],
                ':ss' => $dados['status_servidor'],
                ':p'  => $dados['prioridade_shutdown'],
                ':t'  => $dados['tempo_backup'],
            ]);

            // Captura o ID gerado para registrar no log
            $novoId = (int)get_pdo()->lastInsertId();
            log_evento($novoId, 'CADASTRO',
                'Servidor "' . $dados['nome_servidor'] . '" cadastrado.');

            // Mensagem de sucesso + redireciona para a listagem (PRG)
            flash_set('sucesso', 'Servidor cadastrado com sucesso!');
            redirect(base_url() . 'pages/servidores_listar.php');
        } catch (PDOException $e) {
            // Detalhe vai para o log; usuario ve mensagem amigavel
            error_log('[Cadastrar] ' . $e->getMessage());
            $erros[] = 'Falha ao salvar no banco.';
        }
    }
}

// Variaveis usadas pelo header.php
$titulo_pagina = 'Cadastrar Servidor';
$pagina_atual  = 'novo';

include __DIR__ . '/../includes/header.php';
?>

<div class="panel form-tech" style="max-width:720px;">
    <h2 class="panel-title">
        <i class="fa-solid fa-circle-plus"></i> Novo Servidor
    </h2>

    <?php if ($erros): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-circle-xmark"></i>
            <ul class="mb-0 small">
                <?php foreach ($erros as $e): ?>
                    <li><?= h($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <?php csrf_field(); ?>

        <div class="row g-3">
            <div class="col-md-7">
                <label for="nome_servidor">Nome do servidor</label>
                <input type="text" id="nome_servidor" name="nome_servidor"
                       class="form-control" maxlength="80" required
                       placeholder="ex.: SRV-WEB-01"
                       value="<?= h($dados['nome_servidor']) ?>">
            </div>
            <div class="col-md-5">
                <label for="ip_servidor">Endereco IP</label>
                <input type="text" id="ip_servidor" name="ip_servidor"
                       class="form-control" required
                       placeholder="192.168.0.10"
                       value="<?= h($dados['ip_servidor']) ?>">
            </div>

            <div class="col-md-7">
                <label for="sistema_operacional">Sistema operacional</label>
                <input type="text" id="sistema_operacional" name="sistema_operacional"
                       class="form-control" maxlength="60" required
                       placeholder="ex.: Ubuntu Server 22.04 LTS"
                       value="<?= h($dados['sistema_operacional']) ?>">
            </div>
            <div class="col-md-5">
                <label for="prioridade_shutdown">Prioridade de shutdown (1=critica)</label>
                <select id="prioridade_shutdown" name="prioridade_shutdown" class="form-select" required>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <option value="<?= $i ?>" <?= $dados['prioridade_shutdown'] == $i ? 'selected' : '' ?>>
                            P<?= $i ?> -
                            <?= ['Critica','Alta','Media','Baixa','Minima'][$i-1] ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="status_energia">Status de energia</label>
                <select id="status_energia" name="status_energia" class="form-select">
                    <?php foreach (['NORMAL','QUEDA','RESTABELECIDO'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $dados['status_energia'] === $opt ? 'selected' : '' ?>>
                            <?= $opt ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="status_servidor">Status do servidor</label>
                <select id="status_servidor" name="status_servidor" class="form-select">
                    <?php foreach (['ONLINE','EM BACKUP','DESLIGANDO','OFFLINE'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $dados['status_servidor'] === $opt ? 'selected' : '' ?>>
                            <?= $opt ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="tempo_backup">Tempo de backup (s)</label>
                <input type="number" id="tempo_backup" name="tempo_backup"
                       class="form-control" min="0" max="3600" required
                       value="<?= (int)$dados['tempo_backup'] ?>">
                <div class="form-text">Tempo estimado para concluir o backup antes do shutdown.</div>
            </div>
        </div>

        <hr style="border-color:#1f2a48; margin:24px 0;">

        <div class="d-flex justify-content-end gap-2">
            <a href="servidores_listar.php" class="btn btn-ghost">
                <i class="fa-solid fa-arrow-left"></i> Cancelar
            </a>
            <button type="submit" class="btn btn-cyan">
                <i class="fa-solid fa-floppy-disk"></i> Salvar servidor
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
