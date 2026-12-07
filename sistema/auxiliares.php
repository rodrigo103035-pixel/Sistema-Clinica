<?php
/* =====================================================================
   RF002 a RF006 - Cadastros auxiliares (Cargos, Riscos, Estado Civil,
   Estados e Cidades). A tabela vem na URL: auxiliares.php?t=cargo
   Uma página só serve para as 5 tabelas, usando a lista $TABELAS.
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Administrador']);

// Para cada tabela: o título da página e os campos [coluna => rótulo]
$TABELAS = [
    'cargo'        => ['titulo' => 'Cargos',       'campos' => ['nome' => 'Nome do cargo']],
    'risco'        => ['titulo' => 'Riscos',       'campos' => ['descricao' => 'Descrição', 'prioridade' => 'Prioridade (1 = mais grave)']],
    'estado_civil' => ['titulo' => 'Estado Civil', 'campos' => ['descricao' => 'Descrição']],
    'estado'       => ['titulo' => 'Estados (UF)', 'campos' => ['nome' => 'Nome do estado']],
    'cidade'       => ['titulo' => 'Cidades',      'campos' => ['nome' => 'Nome da cidade', 'estado_id' => 'Estado']],
];

// Tabela escolhida. Só aceita nomes da lista acima, por isso é seguro usar no SQL.
$tabela = $_GET['t'] ?? '';
if (!isset($TABELAS[$tabela])) redirecionar('painel.php');
$config_tabela = $TABELAS[$tabela];
$campos  = $config_tabela['campos'];   // [coluna => rótulo]
$colunas = array_keys($campos);        // só os nomes das colunas
$url = 'auxiliares.php?t=' . $tabela;  // endereço desta página

// Estados para o <select> do cadastro de cidades
$estados = consultar('SELECT id, nome FROM estado ORDER BY nome')->fetchAll(PDO::FETCH_KEY_PAIR);

// Registro em edição (auxiliares.php?t=...&id=...)
$id = (int)($_GET['id'] ?? 0);
$dados = [];   // valores que aparecem no formulário
if ($id) {
    $dados = consultar("SELECT * FROM `$tabela` WHERE id = ?", [$id])->fetch() ?: [];
    if (!$dados) redirecionar($url);
}
$erro = '';

// Id marcado para excluir: vem de ?confirmar=... e faz aparecer a tela de confirmação
$confirmar_exclusao = (int)($_GET['confirmar'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();

    // Botão "Excluir" da lista: primeiro leva para a tela de confirmação (ainda não exclui)
    if (isset($_POST['pedir_exclusao'])) {
        redirecionar($url . '&confirmar=' . (int)$_POST['pedir_exclusao']);
    }

    // Botão "Sim, excluir" da confirmação: agora exclui de verdade
    if (isset($_POST['excluir'])) {
        if (excluir_registro($tabela, (int)$_POST['excluir'])) {
            avisar('Registro excluído.');
        } else {
            avisar('Não é possível excluir: este registro está sendo usado em outro cadastro.', 'erro');
        }
        redirecionar($url);
    }

    // Botão "Salvar": lê os campos; o erro aponta o primeiro campo vazio
    $dados = ler_campos($colunas);
    foreach ($campos as $coluna => $rotulo) {
        if ($dados[$coluna] === '') { $erro = "Preencha o campo \"$rotulo\"."; break; }
    }
    if (!$erro && $tabela === 'risco' && (!ctype_digit($dados['prioridade']) || (int)$dados['prioridade'] < 1)) {
        $erro = 'A prioridade deve ser um número inteiro maior que zero.';
    }
    if (!$erro && $tabela === 'cidade' && !isset($estados[$dados['estado_id']])) {
        $erro = 'Selecione um estado válido.';
    }

    // Sem erro: grava no banco
    if (!$erro) {
        try {
            if ($id) {
                atualizar_registro($tabela, $dados, $id);
                avisar('Registro atualizado.');
            } else {
                inserir_registro($tabela, $dados);
                avisar('Registro cadastrado.');
            }
            redirecionar($url);
        } catch (PDOException $e) {
            // Código 23000 = valor repetido em coluna que não aceita repetição
            $erro = $e->getCode() == 23000 ? 'Já existe um registro com esse valor.' : 'Erro ao salvar o registro.';
        }
    }
}

// Lista dos registros cadastrados
if ($tabela === 'cidade') {
    // Para cidades, a coluna estado_id recebe o NOME do estado (AS estado_id),
    // assim a tabela da página mostra o nome em vez do número.
    $lista = consultar('SELECT c.id, c.nome, e.nome AS estado_id FROM cidade c
                          JOIN estado e ON e.id = c.estado_id ORDER BY e.nome, c.nome')->fetchAll();
} else {
    // Riscos em ordem de prioridade; as outras tabelas pela primeira coluna
    $ordem = $tabela === 'risco' ? 'prioridade' : $colunas[0];
    $lista = consultar("SELECT * FROM `$tabela` ORDER BY `$ordem`")->fetchAll();
}

// A partir daqui: HTML da página
$titulo = $config_tabela['titulo'];
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<?php if ($erro): ?><div class="aviso erro"><?= h($erro) ?></div><?php endif; ?>

<?php if ($confirmar_exclusao): ?>
<section class="cartao">
    <h2>Confirmar exclusão</h2>
    <p>Tem certeza que deseja excluir este registro? Esta ação não pode ser desfeita.</p>
    <form method="post">
        <?= csrf_campo() ?>
        <div class="acoes">
            <button class="botao" name="excluir" value="<?= $confirmar_exclusao ?>">Sim, excluir</button>
            <a class="botao secundario" href="<?= h($url) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="cartao">
    <h2><?= $id ? 'Editar registro' : 'Novo registro' ?></h2>
    <form method="post" class="form-grade">
        <?= csrf_campo() ?>
        <?php foreach ($campos as $coluna => $rotulo): ?>
            <div class="campo">
                <label for="<?= $coluna ?>"><?= h($rotulo) ?></label>
                <?php if ($coluna === 'estado_id'): ?>
                    <select id="<?= $coluna ?>" name="<?= $coluna ?>" required>
                        <option value="">Selecione...</option>
                        <?= opcoes($estados, $dados[$coluna] ?? '') ?>
                    </select>
                <?php elseif ($coluna === 'prioridade'): ?>
                    <input type="number" min="1" id="<?= $coluna ?>" name="<?= $coluna ?>" value="<?= h($dados[$coluna] ?? '') ?>" required>
                <?php else: ?>
                    <input type="text" maxlength="80" id="<?= $coluna ?>" name="<?= $coluna ?>" value="<?= h($dados[$coluna] ?? '') ?>" required>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="acoes">
            <button class="botao">Salvar</button>
            <?php if ($id): ?><a class="botao secundario" href="<?= h($url) ?>">Cancelar</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="cartao">
    <h2>Cadastrados (<?= count($lista) ?>)</h2>
    <div class="tabela">
        <table>
            <thead>
                <tr>
                    <?php foreach ($campos as $rotulo): ?><th><?= h($rotulo) ?></th><?php endforeach; ?>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lista as $registro): ?>
                <tr>
                    <?php foreach ($colunas as $coluna): ?><td><?= h($registro[$coluna]) ?></td><?php endforeach; ?>
                    <td class="acoes-linha">
                        <a href="<?= h($url . '&id=' . $registro['id']) ?>">Editar</a>
                        <form method="post">
                            <?= csrf_campo() ?>
                            <button class="link-perigo" name="pedir_exclusao" value="<?= $registro['id'] ?>">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?>
                <tr><td colspan="<?= count($colunas) + 1 ?>" class="vazio">Nenhum registro cadastrado.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
