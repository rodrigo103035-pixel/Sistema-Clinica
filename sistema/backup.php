<?php
/* =====================================================================
   NF003 - Backup do banco
   - No navegador: Administrador clica em "Fazer backup agora"
   - No agendador/cron: php backup.php
   ===================================================================== */
require __DIR__ . '/inc/config.php';

// Rodando pelo terminal (cron): faz o backup, escreve o resultado e termina
if (PHP_SAPI === 'cli') {
    $pasta = backup_automatico(true);
    echo $pasta ? "Backup salvo em: $pasta\n" : "Falha ao gerar o backup.\n";
    exit($pasta ? 0 : 1);
}

exigir_perfil(['Administrador']);

// Botão "Fazer backup agora"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();
    $pasta = backup_automatico(true);
    if ($pasta) avisar('Backup gerado em: backups/' . basename($pasta) . '/sga.sql');
    else avisar('Não foi possível gerar o backup. Verifique a permissão da pasta "backups".', 'erro');
    redirecionar('backup.php');
}

// Lista das pastas de backup, da mais nova para a mais antiga
$pastas = is_dir(PASTA_BACKUP) ? glob(PASTA_BACKUP . '/*', GLOB_ONLYDIR) : [];
rsort($pastas);
$ultimo = hora_ultimo_backup();

// A partir daqui: HTML da página
$titulo = 'Backup do banco de dados';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<section class="cartao">
    <div class="cabecalho-cartao">
        <div>
            <h2>Backup automático a cada 2 horas</h2>
            <p class="dica">Último backup: <?= $ultimo ? date('d/m/Y H:i:s', $ultimo) : 'nenhum ainda' ?></p>
        </div>
        <form method="post">
            <?= csrf_campo() ?>
            <button class="botao">Fazer backup agora</button>
        </form>
    </div>

    <div class="tabela">
        <table>
            <thead><tr><th>Pasta</th><th>Tamanho</th></tr></thead>
            <tbody>
            <?php foreach ($pastas as $pasta): $arquivo = $pasta . '/sga.sql'; ?>
                <tr>
                    <td>backups/<?= h(basename($pasta)) ?>/sga.sql</td>
                    <td><?= is_file($arquivo) ? number_format(filesize($arquivo) / 1024, 1, ',', '.') . ' KB' : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$pastas): ?><tr><td colspan="2" class="vazio">Nenhum backup gerado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
