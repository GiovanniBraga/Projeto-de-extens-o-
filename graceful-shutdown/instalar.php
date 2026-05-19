<?php
/**
 * instalar.php
 * ---------------------------------------------------------------------
 * Script de inicializacao executado apenas uma vez apos importar o
 * banco. Garante que o usuario administrador exista com a senha
 * "admin123" gerada pelo password_hash() em tempo de execucao
 * (mais confiavel do que embutir um hash no SQL).
 *
 * Tambem pode ser executado novamente para RESETAR a senha do admin.
 * ---------------------------------------------------------------------
 */
require_once __DIR__ . '/config/conexao.php';
require_once __DIR__ . '/includes/helpers.php';

$LOGIN_PADRAO = 'admin';
$SENHA_PADRAO = 'admin123';
$NOME_PADRAO  = 'Administrador do Sistema';
$EMAIL_PADRAO = 'admin@gracefulshutdown.local';

$mensagens = [];
$erros     = [];

try {
    $pdo = get_pdo();

    // 1. Verifica se as tabelas esperadas existem
    $stmt = $pdo->query("SHOW TABLES LIKE 'usuarios'");
    if ($stmt->rowCount() === 0) {
        $erros[] = 'A tabela "usuarios" nao existe. Importe primeiro o arquivo '
                 . 'database/graceful_shutdown_db.sql pelo phpMyAdmin.';
    } else {
        $hash = password_hash($SENHA_PADRAO, PASSWORD_BCRYPT);

        // 2. Verifica se ja existe um admin
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = :u LIMIT 1');
        $stmt->execute([':u' => $LOGIN_PADRAO]);
        $existente = $stmt->fetch();

        if ($existente) {
            // 2a. Atualiza a senha (reset)
            $upd = $pdo->prepare('UPDATE usuarios SET senha = :s, perfil = "admin" WHERE id = :id');
            $upd->execute([':s' => $hash, ':id' => $existente['id']]);
            $mensagens[] = 'Usuario "admin" ja existia. Senha redefinida para <code>admin123</code>.';
        } else {
            // 2b. Insere o admin novo
            $ins = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, usuario, senha, perfil)
                 VALUES (:n, :e, :u, :s, "admin")'
            );
            $ins->execute([
                ':n' => $NOME_PADRAO,
                ':e' => $EMAIL_PADRAO,
                ':u' => $LOGIN_PADRAO,
                ':s' => $hash,
            ]);
            $mensagens[] = 'Usuario administrador criado com sucesso!';
        }

        $mensagens[] = 'Login: <code>admin</code> &middot; Senha: <code>admin123</code>';
    }
} catch (PDOException $e) {
    $erros[] = 'Falha PDO: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

$BASE = base_url();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Instalacao &middot; Graceful Shutdown</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars($BASE, ENT_QUOTES, 'UTF-8') ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-shell">
    <div class="login-card" style="max-width:560px;">
        <div class="login-brand">
            <img src="<?= htmlspecialchars($BASE, ENT_QUOTES, 'UTF-8') ?>assets/img/logo.svg" alt="Logo">
            <h1>INSTALACAO</h1>
            <div class="login-sub">Inicializacao do sistema</div>
        </div>

        <?php if ($erros): ?>
            <?php foreach ($erros as $e): ?>
                <div class="alert alert-danger small">
                    <i class="fa-solid fa-circle-xmark"></i> <?= $e ?>
                </div>
            <?php endforeach; ?>
            <p class="text-muted-2 small mt-3">
                <strong>Passos:</strong><br>
                1. Acesse <code>http://localhost/phpmyadmin</code><br>
                2. Importe <code>database/graceful_shutdown_db.sql</code><br>
                3. Volte para esta pagina (<code>instalar.php</code>)
            </p>
        <?php else: ?>
            <?php foreach ($mensagens as $m): ?>
                <div class="alert alert-success small">
                    <i class="fa-solid fa-circle-check"></i> <?= $m ?>
                </div>
            <?php endforeach; ?>

            <a href="<?= htmlspecialchars($BASE, ENT_QUOTES, 'UTF-8') ?>login.php"
               class="btn btn-cyan w-100 mt-3">
                <i class="fa-solid fa-right-to-bracket"></i> Ir para a tela de login
            </a>
            <p class="text-muted-2 small mt-3 mb-0 text-center">
                <i class="fa-solid fa-shield-halved"></i>
                Por seguranca, voce pode remover este arquivo apos a instalacao.
            </p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
