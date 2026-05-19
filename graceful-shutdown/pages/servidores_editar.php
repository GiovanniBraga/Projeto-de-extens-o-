<?php
/**
 * pages/servidores_editar.php
 * ---------------------------------------------------------------------
 * Formulario de edicao (UPDATE do CRUD).
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_pdo();

// Recebe o ID pela querystring (ex.: ?id=42) e converte para int
$id  = (int)input('id', 'GET');

// ID invalido? volta para a lista com mensagem
if ($id <= 0) {
    flash_set('erro', 'ID invalido.');
    redirect(base_url() . 'pages/servidores_listar.php');
}

// ====================================================================
// CARREGA O REGISTRO ATUAL para preencher o formulario
// ====================================================================
$stmt = $pdo->prepare('SELECT * FROM servidores WHERE id = :id');
$stmt->execute([':id' => $id]);
$dados = $stmt->fetch();

// Se o ID nao existir mais (alguem excluiu), volta para a lista
if (!$dados) {
    flash_set('erro', 'Servidor nao encontrado.');
    redirect(base_url() . 'pages/servidores_listar.php');
}

$erros = [];

// ====================================================================
// PROCESSAMENTO DO POST (clique em "Salvar alteracoes")
// ====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Token CSRF impede submissao fora do site
    csrf_check();

    // Sobrescreve os $dados carregados com o que veio do POST
    $dados['nome_servidor']       = input('nome_servidor');
    $dados['ip_servidor']         = input('ip_servidor');
    $dados['sistema_operacional'] = input('sistema_operacional');
    $dados['status_energia']      = input('status_energia');
    $dados['status_servidor']     = input('status_servidor');
    $dados['prioridade_shutdown'] = (int)input('prioridade_shutdown');
    $dados['tempo_backup']        = (int)input('tempo_backup');

    // ---------------- VALIDACOES (mesmas regras do cadastro) ----------------
    if ($dados['nome_servidor'] === '' || mb_strlen($dados['nome_servidor']) > 80) {
        $erros[] = 'Nome do servidor obrigatorio (max. 80 caracteres).';
    }
    if (!filter_var($dados['ip_servidor'], FILTER_VALIDATE_IP)) {
        $erros[] = 'Informe um endereco IP valido (IPv4 ou IPv6).';
    }
    if ($dados['sistema_operacional'] === '') {
        $erros[] = 'Sistema operacional obrigatorio.';
    }
    if (!in_array($dados['status_energia'], ['NORMAL','QUEDA','RESTABELECIDO'], true)) {
        $erros[] = 'Status de energia invalido.';
    }
    if (!in_array($dados['status_servidor'], ['ONLINE','EM BACKUP','DESLIGANDO','OFFLINE'], true)) {
        $erros[] = 'Status do servidor invalido.';
    }
    if ($dados['prioridade_shutdown'] < 1 || $dados['prioridade_shutdown'] > 5) {
        $erros[] = 'Prioridade deve estar entre 1 e 5.';
    }
    if ($dados['tempo_backup'] < 0 || $dados['tempo_backup'] > 3600) {
        $erros[] = 'Tempo de backup invalido (0 a 3600 segundos).';
    }

    // Tudo certo? executa o UPDATE
    if (!$erros) {
        try {
            // UPDATE com prepared statement - todos os valores como parametros
            $stmt = $pdo->prepare(
                'UPDATE servidores SET
                    nome_servidor = :n,
                    ip_servidor = :ip,
                    sistema_operacional = :so,
                    status_energia = :se,
                    status_servidor = :ss,
                    prioridade_shutdown = :p,
                    tempo_backup = :t
                 WHERE id = :id'
            );
            $stmt->execute([
                ':n'  => $dados['nome_servidor'],
                ':ip' => $dados['ip_servidor'],
                ':so' => $dados['sistema_operacional'],
                ':se' => $dados['status_energia'],
                ':ss' => $dados['status_servidor'],
                ':p'  => $dados['prioridade_shutdown'],
                ':t'  => $dados['tempo_backup'],
                ':id' => $id,
            ]);

            // Registra no log e redireciona (PRG)
            log_evento($id, 'ALTERACAO', 'Servidor "' . $dados['nome_servidor'] . '" atualizado.');
            flash_set('sucesso', 'Alteracoes salvas com sucesso.');
            redirect(base_url() . 'pages/servidores_listar.php');
        } catch (PDOException $e) {
            error_log('[Editar] ' . $e->getMessage());
            $erros[] = 'Falha ao atualizar no banco.';
        }
    }
}

$titulo_pagina = 'Editar Servidor';
$pagina_atual  = 'servidores';

include __DIR__ . '/../includes/header.php';
?>

<div class="panel form-tech" style="max-width:720px;">
    <h2 class="panel-title">
        <i class="fa-solid fa-pen-to-square"></i> Editar Servidor #<?= (int)$id ?>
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
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <div class="row g-3">
            <div class="col-md-7">
                <label for="nome_servidor">Nome do servidor</label>
                <input type="text" id="nome_servidor" name="nome_servidor"
                       class="form-control" maxlength="80" required
                       value="<?= h($dados['nome_servidor']) ?>">
            </div>
            <div class="col-md-5">
                <label for="ip_servidor">Endereco IP</label>
                <input type="text" id="ip_servidor" name="ip_servidor"
                       class="form-control" required
                       value="<?= h($dados['ip_servidor']) ?>">
            </div>

            <div class="col-md-7">
                <label for="sistema_operacional">Sistema operacional</label>
                <input type="text" id="sistema_operacional" name="sistema_operacional"
                       class="form-control" maxlength="60" required
                       value="<?= h($dados['sistema_operacional']) ?>">
            </div>
            <div class="col-md-5">
                <label for="prioridade_shutdown">Prioridade de shutdown</label>
                <select id="prioridade_shutdown" name="prioridade_shutdown" class="form-select" required>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <option value="<?= $i ?>" <?= (int)$dados['prioridade_shutdown'] === $i ? 'selected' : '' ?>>
                            P<?= $i ?> - <?= ['Critica','Alta','Media','Baixa','Minima'][$i-1] ?>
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
            </div>
        </div>

        <hr style="border-color:#1f2a48; margin:24px 0;">

        <div class="d-flex justify-content-between gap-2">
            <a href="servidores_visualizar.php?id=<?= (int)$id ?>" class="btn btn-ghost">
                <i class="fa-solid fa-eye"></i> Visualizar
            </a>
            <div class="d-flex gap-2">
                <a href="servidores_listar.php" class="btn btn-ghost">
                    <i class="fa-solid fa-arrow-left"></i> Voltar
                </a>
                <button type="submit" class="btn btn-cyan">
                    <i class="fa-solid fa-floppy-disk"></i> Salvar alteracoes
                </button>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
