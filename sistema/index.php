<?php
/* =====================================================================
   Tela de login. O formulário envia o e-mail e a senha para checar.php.
   ===================================================================== */
require __DIR__ . '/inc/config.php';

// Se já estiver logado, vai direto para o painel
if (!empty($_SESSION['usuario'])) redirecionar('painel.php');

// Mensagem de erro: a do login (checar.php) ou a de um aviso guardado
// (ex.: "O formulário expirou"). Depois de lidas, são apagadas da sessão.
$erro = $_SESSION['erro_login'] ?? ($_SESSION['aviso'][0] ?? '');
unset($_SESSION['erro_login'], $_SESSION['aviso']);
if (isset($_GET['expirou'])) $erro = 'Sua sessão expirou por inatividade. Entre novamente.';

// Veio do botão "Sair" (sair.php manda para index.php?saiu=1)
$saiu = isset($_GET['saiu']);

// E-mail guardado pelo "Lembrar de mim" (cookie criado no checar.php)
$email_lembrado = $_COOKIE['lembrar_email'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Hospital Einstein</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/login.css">
</head>
<body>
    <main class="login">

        <!-- LADO ESQUERDO: APRESENTAÇÃO -->
        <section class="apresentacao">
            <div class="marca">
                <span class="emblema" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/></svg>
                </span>
                <span class="marca-nome">Hospital <strong>Einstein</strong></span>
            </div>

            <div class="apresentacao-texto">
                <span class="linha-dourada"></span>
                <h1>Bem-vindo ao painel administrativo</h1>
                <p>Acesso restrito à equipe autorizada do Hospital Einstein.</p>
            </div>

            <p class="rodape-apresentacao">&copy; 2026 Hospital Einstein</p>
        </section>

        <!-- LADO DIREITO: FORMULÁRIO -->
        <section class="area-form">
            <form method="post" action="checar.php" autocomplete="off" class="formulario">
                <?= csrf_campo() ?>
                <header class="form-cabecalho">
                    <h2>Entrar</h2>
                    <p>Realize seu login abaixo</p>
                </header>

                <?php if ($erro): ?>
                    <div class="alerta erro"><?= h($erro) ?></div>
                <?php elseif ($saiu): ?>
                    <div class="alerta ok">Você saiu do sistema.</div>
                <?php endif; ?>

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="seu.email@einstein.com"
                           value="<?= h($email_lembrado) ?>" required>
                </div>

                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>
                </div>

                <div class="opcoes">
                    <label class="lembrar">
                        <input type="checkbox" name="lembrar" <?= $email_lembrado ? 'checked' : '' ?>> Lembrar de mim
                    </label>
                    <a href="#">Esqueceu a senha?</a>
                </div>

                <input type="submit" value="Entrar" id="submit">
            </form>
        </section>

    </main>
</body>
</html>
