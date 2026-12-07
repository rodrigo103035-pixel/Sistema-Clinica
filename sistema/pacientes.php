<?php
/* =====================================================================
   RF008 - Cadastro de pacientes (Recepcionista)
   A mesma página lista, cadastra, edita (?id=...) e exclui.
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Recepcionista']);

// Opções aceitas nos campos de escolha
$GENEROS = ['Feminino', 'Masculino', 'Outro', 'Não informado'];
$ESCOLARIDADES = ['Sem escolaridade', 'Ensino Fundamental', 'Ensino Médio', 'Ensino Técnico',
                  'Ensino Superior', 'Pós-graduação'];
$estados_civis = consultar('SELECT id, descricao FROM estado_civil ORDER BY descricao')->fetchAll(PDO::FETCH_KEY_PAIR);
$cidades = consultar("SELECT c.id, CONCAT(c.nome, ' / ', e.nome) FROM cidade c
                        JOIN estado e ON e.id = c.estado_id ORDER BY c.nome")->fetchAll(PDO::FETCH_KEY_PAIR);

// Campos do formulário (são também as colunas da tabela paciente)
$CAMPOS = ['nome', 'cns', 'data_nascimento', 'genero', 'cpf', 'endereco', 'estado_civil_id', 'telefone',
           'email', 'naturalidade_id', 'nome_mae', 'escolaridade', 'nome_escolaridade'];
$OPCIONAIS = ['escolaridade', 'nome_escolaridade'];   // podem ficar vazios (vão como NULL para o banco)

// Paciente em edição (pacientes.php?id=...)
$id = (int)($_GET['id'] ?? 0);
$dados = [];   // valores que aparecem no formulário
if ($id) {
    $dados = consultar('SELECT * FROM paciente WHERE id = ?', [$id])->fetch() ?: [];
    if (!$dados) redirecionar('pacientes.php');
}
$erro = '';

// Id marcado para excluir: vem de ?confirmar=... e faz aparecer a tela de confirmação
$confirmar_exclusao = (int)($_GET['confirmar'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();

    // Botão "Excluir" da lista: primeiro leva para a tela de confirmação (ainda não exclui)
    if (isset($_POST['pedir_exclusao'])) {
        redirecionar('pacientes.php?confirmar=' . (int)$_POST['pedir_exclusao']);
    }

    // Botão "Sim, excluir" da confirmação: agora exclui de verdade
    if (isset($_POST['excluir'])) {
        if (excluir_registro('paciente', (int)$_POST['excluir'])) {
            avisar('Paciente excluído.');
        } else {
            avisar('Este paciente já possui atendimentos e não pode ser excluído.', 'erro');
        }
        redirecionar('pacientes.php');
    }

    // Botão "Salvar": lê os campos e deixa CPF, CNS e telefone só com números
    $dados = ler_campos($CAMPOS);
    $dados['cpf']      = so_numeros($dados['cpf']);
    $dados['cns']      = so_numeros($dados['cns']);
    $dados['telefone'] = so_numeros($dados['telefone']);
    $dados['email']    = strtolower($dados['email']);

    // Validação: para no primeiro erro encontrado.
    // Primeiro: algum campo obrigatório ficou vazio?
    foreach ($CAMPOS as $campo) {
        if ($dados[$campo] === '' && !in_array($campo, $OPCIONAIS)) { $erro = 'Preencha todos os campos obrigatórios.'; break; }
    }
    if (!$erro) {
        if (strlen($dados['cns']) !== 15)                        $erro = 'O CNS deve ter 15 dígitos.';
        elseif (!data_valida($dados['data_nascimento']))         $erro = 'Data de nascimento inválida.';
        elseif (!in_array($dados['genero'], $GENEROS))           $erro = 'Selecione o gênero.';
        elseif (!cpf_valido($dados['cpf']))                      $erro = 'CPF inválido.';
        elseif (!isset($estados_civis[$dados['estado_civil_id']])) $erro = 'Selecione o estado civil.';
        elseif (strlen($dados['telefone']) < 10 || strlen($dados['telefone']) > 11) $erro = 'Telefone inválido (informe DDD + número).';
        elseif (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) $erro = 'E-mail inválido.';
        elseif (!isset($cidades[$dados['naturalidade_id']]))     $erro = 'Selecione a naturalidade.';
        elseif ($dados['escolaridade'] !== '' && !in_array($dados['escolaridade'], $ESCOLARIDADES)) $erro = 'Escolaridade inválida.';
    }

    // Sem erro: grava no banco
    if (!$erro) {
        // Campo opcional vazio vai para o banco como NULL (sem valor)
        $valores = $dados;
        foreach ($OPCIONAIS as $campo) {
            if ($valores[$campo] === '') $valores[$campo] = null;
        }
        try {
            if ($id) {
                atualizar_registro('paciente', $valores, $id);
                avisar('Paciente atualizado.');
            } else {
                inserir_registro('paciente', $valores);
                avisar('Paciente cadastrado.');
            }
            redirecionar('pacientes.php');
        } catch (PDOException $e) {
            // Código 23000 = valor repetido em coluna que não aceita repetição
            $erro = $e->getCode() == 23000 ? 'Já existe um paciente com este CPF ou CNS.' : 'Erro ao salvar o paciente.';
        }
    }
}

// Lista de pacientes (com busca por nome, CPF ou CNS; no máximo 200)
$busca = trim($_GET['busca'] ?? '');
$sql = 'SELECT id, nome, cpf, cns, data_nascimento, telefone FROM paciente';
$parametros = [];
if ($busca !== '') {
    $sql .= ' WHERE nome LIKE ? OR cpf LIKE ? OR cns LIKE ?';
    $parametros = ["%$busca%", busca_numeros($busca), busca_numeros($busca)];
}
$lista = consultar($sql . ' ORDER BY nome LIMIT 200', $parametros)->fetchAll();

// A partir daqui: HTML da página
$titulo = 'Pacientes';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<?php if ($erro): ?><div class="aviso erro"><?= h($erro) ?></div><?php endif; ?>

<?php if ($confirmar_exclusao): ?>
<section class="cartao">
    <h2>Confirmar exclusão</h2>
    <p>Tem certeza que deseja excluir este paciente? Esta ação não pode ser desfeita.</p>
    <form method="post">
        <?= csrf_campo() ?>
        <div class="acoes">
            <button class="botao" name="excluir" value="<?= $confirmar_exclusao ?>">Sim, excluir</button>
            <a class="botao secundario" href="pacientes.php">Cancelar</a>
        </div>
    </form>
</section>
<?php endif; ?>

<details class="cartao" <?= ($id || $erro) ? 'open' : '' ?>>
    <summary><?= $id ? 'Editar paciente' : '+ Novo paciente' ?></summary>
    <form method="post" class="form-grade" autocomplete="off">
        <?= csrf_campo() ?>
        <div class="campo largo"><label for="nome">Nome completo *</label>
            <input id="nome" name="nome" maxlength="120" value="<?= h($dados['nome'] ?? '') ?>" required></div>
        <div class="campo"><label for="cpf">CPF *</label>
            <input id="cpf" name="cpf" maxlength="14" placeholder="000.000.000-00" value="<?= h(cpf_formatado($dados['cpf'] ?? '')) ?>" required></div>
        <div class="campo"><label for="cns">CNS (Cartão SUS) *</label>
            <input id="cns" name="cns" maxlength="18" placeholder="15 dígitos" value="<?= h($dados['cns'] ?? '') ?>" required></div>
        <div class="campo"><label for="data_nascimento">Data de nascimento *</label>
            <input type="date" id="data_nascimento" name="data_nascimento" max="<?= date('Y-m-d') ?>" value="<?= h($dados['data_nascimento'] ?? '') ?>" required></div>
        <div class="campo"><label for="genero">Gênero *</label>
            <select id="genero" name="genero" required><option value="">Selecione...</option>
                <?= opcoes(array_combine($GENEROS, $GENEROS), $dados['genero'] ?? '') ?></select></div>
        <div class="campo"><label for="estado_civil_id">Estado civil *</label>
            <select id="estado_civil_id" name="estado_civil_id" required><option value="">Selecione...</option>
                <?= opcoes($estados_civis, $dados['estado_civil_id'] ?? '') ?></select></div>
        <div class="campo"><label for="naturalidade_id">Naturalidade *</label>
            <select id="naturalidade_id" name="naturalidade_id" required><option value="">Selecione...</option>
                <?= opcoes($cidades, $dados['naturalidade_id'] ?? '') ?></select></div>
        <div class="campo largo"><label for="endereco">Endereço *</label>
            <input id="endereco" name="endereco" maxlength="200" placeholder="Rua, número, bairro, cidade" value="<?= h($dados['endereco'] ?? '') ?>" required></div>
        <div class="campo"><label for="telefone">Telefone *</label>
            <input id="telefone" name="telefone" maxlength="15" placeholder="(85) 99999-9999" value="<?= h(fone_formatado($dados['telefone'] ?? '')) ?>" required></div>
        <div class="campo"><label for="email">E-mail *</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= h($dados['email'] ?? '') ?>" required></div>
        <div class="campo"><label for="nome_mae">Nome da mãe *</label>
            <input id="nome_mae" name="nome_mae" maxlength="120" value="<?= h($dados['nome_mae'] ?? '') ?>" required></div>
        <div class="campo"><label for="escolaridade">Escolaridade</label>
            <select id="escolaridade" name="escolaridade"><option value="">Não informada</option>
                <?= opcoes(array_combine($ESCOLARIDADES, $ESCOLARIDADES), $dados['escolaridade'] ?? '') ?></select></div>
        <div class="campo"><label for="nome_escolaridade">Curso / instituição</label>
            <input id="nome_escolaridade" name="nome_escolaridade" maxlength="120" value="<?= h($dados['nome_escolaridade'] ?? '') ?>"></div>
        <div class="acoes">
            <button class="botao">Salvar</button>
            <?php if ($id): ?><a class="botao secundario" href="pacientes.php">Cancelar</a><?php endif; ?>
        </div>
    </form>
</details>

<section class="cartao">
    <form method="get" class="busca">
        <input type="search" name="busca" placeholder="Buscar por nome, CPF ou CNS" value="<?= h($busca) ?>">
        <button class="botao secundario">Buscar</button>
    </form>
    <div class="tabela">
        <table>
            <thead><tr><th>Nome</th><th>CPF</th><th>CNS</th><th>Idade</th><th>Telefone</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lista as $paciente): ?>
                <tr>
                    <td><?= h($paciente['nome']) ?></td>
                    <td><?= h(cpf_formatado($paciente['cpf'])) ?></td>
                    <td><?= h($paciente['cns']) ?></td>
                    <td><?= idade($paciente['data_nascimento']) ?> anos</td>
                    <td><?= h(fone_formatado($paciente['telefone'])) ?></td>
                    <td class="acoes-linha">
                        <a href="atendimentos.php?paciente=<?= $paciente['id'] ?>">Abrir atendimento</a>
                        <a href="pacientes.php?id=<?= $paciente['id'] ?>">Editar</a>
                        <form method="post">
                            <?= csrf_campo() ?>
                            <button class="link-perigo" name="pedir_exclusao" value="<?= $paciente['id'] ?>">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?><tr><td colspan="6" class="vazio">Nenhum paciente encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
