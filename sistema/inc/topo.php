<?php
/* =====================================================================
   Cabeçalho comum de todas as páginas internas (barra do topo + menu).
   Antes de incluir este arquivo, a página define $titulo.

   Atenção: este arquivo roda "dentro" da página que o incluiu, então as
   variáveis criadas aqui ($usuario_logado, $aviso, $pagina_atual, $link,
   $nome) passam a existir na página também. Por isso as páginas não usam
   esses nomes para guardar dados antes de incluir o topo.
   ===================================================================== */

// Usuário logado (null se ninguém estiver logado)
$usuario_logado = $_SESSION['usuario'] ?? null;

// Mensagem guardada por avisar(): mostra uma vez só e apaga
$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

// Página aberta agora (ex.: "auxiliares.php?t=cargo"), para destacar no menu
$pagina_atual = basename($_SERVER['PHP_SELF']) . (isset($_GET['t']) ? '?t=' . $_GET['t'] : '');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titulo ?? 'SGA') ?> | Hospital Einstein</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/sistema.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="painel.php">
        <span class="emblema" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/></svg></span>
        <span class="marca-nome">Hospital <strong>Einstein</strong></span>
    </a>
    <?php if ($usuario_logado): ?>
        <div class="usuario">
            <span><?= h($usuario_logado['nome']) ?><small><?= h($usuario_logado['perfil']) ?></small></span>
            <a class="botao-sair" href="sair.php">Sair</a>
        </div>
    <?php endif; ?>
</header>

<?php if ($usuario_logado): ?>
<nav class="menu">
    <a href="painel.php" class="<?= $pagina_atual === 'painel.php' ? 'ativo' : '' ?>">Início</a>
    <?php foreach ($MENU[$usuario_logado['perfil']] ?? [] as $link => $nome): ?>
        <a href="<?= h($link) ?>" class="<?= $link === $pagina_atual ? 'ativo' : '' ?>"><?= h($nome) ?></a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<main class="conteudo">
    <h1><?= h($titulo ?? '') ?></h1>
    <?php if ($aviso): ?>
        <div class="aviso <?= h($aviso[1]) ?>"><?= h($aviso[0]) ?></div>
    <?php endif; ?>
