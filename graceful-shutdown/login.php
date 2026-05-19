<?php
/**
 * login.php
 * ---------------------------------------------------------------------
 * Tela de login. Valida usuario/senha contra a tabela "usuarios"
 * usando password_verify(). Em caso de sucesso, cria a sessao e
 * redireciona para o dashboard.
 * ---------------------------------------------------------------------
 */
// Carrega helpers (sessao + utilitarios) e funcoes de autenticacao
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

// Se o usuario ja esta logado, vai direto para o dashboard
// (impede que ele veja a tela de login depois de autenticado)
if (is_logged()) {
    redirect(base_url() . 'dashboard.php');
}

$erro = '';            // mensagem de erro para exibir no form
$BASE = base_url();    // url base do projeto (cache local)

// ---------------------------------------------------------------------
// PROCESSAMENTO DO LOGIN (apenas em POST)
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) Valida o token CSRF (impede submissao de fora do site)
    csrf_check();

    // 2) Captura e sanitiza os campos
    $login = input('usuario');
    $senha = input('senha');

    // 3) Validacao basica de presenca
    if ($login === '' || $senha === '') {
        $erro = 'Informe usuario e senha.';
    } else {
        try {
            // 4) Consulta o usuario no banco com PREPARED STATEMENT
            //    (anti SQL Injection: o ":u" e o valor sao enviados separados)
            $pdo = get_pdo();
            $stmt = $pdo->prepare(
                'SELECT id, nome, usuario, senha, perfil FROM usuarios WHERE usuario = :u LIMIT 1'
            );
            $stmt->execute([':u' => $login]);
            $user = $stmt->fetch();

            // 5) Verifica a senha digitada contra o HASH bcrypt do banco.
            //    password_verify lida com tudo: salt, custo, algoritmo.
            if ($user && password_verify($senha, $user['senha'])) {

                // 6) Regenera o ID da sessao (anti session fixation)
                //    Garante que ninguem reaproveite um session id capturado
                //    antes do login.
                session_regenerate_id(true);

                // 7) Guarda os dados do usuario logado na sessao
                $_SESSION['usuario_id']     = (int)$user['id'];
                $_SESSION['usuario_nome']   = $user['nome'];
                $_SESSION['usuario_login']  = $user['usuario'];
                $_SESSION['usuario_perfil'] = $user['perfil'];

                // 8) Registra no log de auditoria e mostra mensagem de boas-vindas
                log_evento(null, 'LOGIN', 'Usuario ' . $user['usuario'] . ' autenticado.');
                flash_set('sucesso', 'Bem-vindo(a), ' . $user['nome'] . '!');

                // 9) Redireciona para o painel (padrao Post/Redirect/Get)
                redirect($BASE . 'dashboard.php');
            } else {
                // Mensagem GENERICA: nao diz se foi usuario ou senha que falhou
                // (nao da pistas para atacante saber quais usuarios existem)
                $erro = 'Credenciais invalidas.';
                // Atraso artificial de 0.4s desencoraja ataques de forca bruta
                usleep(400000);
            }
        } catch (PDOException $e) {
            // Em ambiente real, nunca mostrar a mensagem da excecao na tela
            error_log('[Login] ' . $e->getMessage());
            $erro = 'Falha ao consultar o banco. Verifique se o SQL foi importado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &middot; Graceful Shutdown</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= h($BASE) ?>assets/css/style.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="<?= h($BASE) ?>assets/img/logo.svg">
</head>
<body>
<div class="login-shell">
    <form class="login-card form-tech fade-in <?= $erro ? 'shake' : '' ?>" method="POST" autocomplete="off">
        <div class="login-brand">
            <img src="<?= h($BASE) ?>assets/img/logo.svg" alt="Logo">
            <h1>GRACEFUL SHUTDOWN</h1>
            <div class="login-sub">Central de Monitoramento &middot; v1.0</div>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-danger py-2 small">
                <i class="fa-solid fa-triangle-exclamation"></i> <?= h($erro) ?>
            </div>
        <?php endif; ?>

        <?php csrf_field(); ?>

        <div class="mb-3">
            <label for="usuario"><i class="fa-solid fa-user"></i> Usuario</label>
            <input type="text" id="usuario" name="usuario" class="form-control"
                   placeholder="ex.: admin" required autofocus
                   value="<?= h($_POST['usuario'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label for="senha"><i class="fa-solid fa-lock"></i> Senha</label>
            <div class="input-group">
                <input type="password" id="senha" name="senha" class="form-control"
                       placeholder="********" required>
                <button class="btn btn-ghost" type="button" id="togglePass" tabindex="-1"
                        aria-label="Mostrar/ocultar senha">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>
        </div>

        <button class="btn btn-cyan w-100 mt-2" type="submit">
            <i class="fa-solid fa-right-to-bracket"></i> Entrar no sistema
        </button>

        <div class="login-info">
            Acesso padrao: <code>admin</code> / <code>admin123</code><br>
            Caso a senha nao funcione, acesse <a href="<?= h($BASE) ?>instalar.php">instalar.php</a>.
        </div>
    </form>
</div>

<script>
    // Mostrar / ocultar senha
    document.getElementById('togglePass').addEventListener('click', function () {
        var inp = document.getElementById('senha');
        var ico = this.querySelector('i');
        if (inp.type === 'password') { inp.type = 'text'; ico.className = 'fa-solid fa-eye-slash'; }
        else { inp.type = 'password'; ico.className = 'fa-solid fa-eye'; }
    });
</script>
</body>
</html>
