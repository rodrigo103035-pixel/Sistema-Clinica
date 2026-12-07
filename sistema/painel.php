<?php
/* =====================================================================
   Painel inicial: números do dia e atalhos do perfil
   ===================================================================== */
require __DIR__ . '/inc/config.php';

// Qualquer perfil logado pode ver o painel
exigir_perfil(array_keys($MENU));

$usuario = $_SESSION['usuario'];
$itens = $MENU[$usuario['perfil']] ?? [];   // atalhos = mesmo menu do perfil

// Quadros de resumo: texto => quantidade
$numeros = [
    'Aguardando triagem'  => (int)consultar("SELECT COUNT(*) FROM atendimento WHERE situacao = 'Aguardando triagem'")->fetchColumn(),
    'Aguardando consulta' => (int)consultar("SELECT COUNT(*) FROM atendimento WHERE situacao = 'Aguardando consulta'")->fetchColumn(),
    'Atendimentos hoje'   => (int)consultar("SELECT COUNT(*) FROM atendimento WHERE DATE(data_abertura) = CURDATE()")->fetchColumn(),
    'Pacientes cadastrados' => (int)consultar('SELECT COUNT(*) FROM paciente')->fetchColumn(),
];

// A partir daqui: HTML da página
$titulo = 'Olá, ' . $usuario['nome'];
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<div class="resumo">
    <?php foreach ($numeros as $rotulo => $quantidade): ?>
        <div class="numero"><strong><?= $quantidade ?></strong><span><?= h($rotulo) ?></span></div>
    <?php endforeach; ?>
</div>

<section class="cartao">
    <h2>Acesso rápido</h2>
    <nav class="atalhos">
        <?php foreach ($itens as $link => $nome): ?>
            <a href="<?= h($link) ?>"><?= h($nome) ?></a>
        <?php endforeach; ?>
    </nav>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
