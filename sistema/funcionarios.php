<?php
/* =====================================================================
   RF001 - Cadastro de funcionários (somente Administrador)
   A mesma página lista, cadastra, edita (?id=...) e exclui.
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Administrador']);

// Opções aceitas nos campos de escolha
$GENEROS = ['Feminino', 'Masculino', 'Outro', 'Não informado'];
$PERFIS  = ['Administrador', 'Recepcionista', 'Enfermeiro', 'Medico'];
$STATUS  = ['Ativo', 'Inativo'];
$cargos  = consultar('SELECT id, nome FROM cargo ORDER BY nome')->fetchAll(PDO::FETCH_KEY_PAIR);

// id de quem está logado (ninguém pode excluir nem inativar a si mesmo)
$meu_id = (int)$_SESSION['usuario']['id'];

// Campos do formulário (são também as colunas da tabela funcionario)
$CAMPOS = ['nome', 'sobrenome', 'data_nascimento', 'genero', 'cpf', 'cargo_id', 'numero_conselho',
           'cns', 'celular', 'email', 'status', 'perfil'];

// Funcionário em edição (funcionarios.php?id=...)
$id = (int)($_GET['id'] ?? 0);
$funcionario_atual = null;
if ($id) {
    $funcionario_atual = consultar('SELECT * FROM funcionario WHERE id = ?', [$id])->fetch();
    if (!$funcionario_atual) redirecionar('funcionarios.php');
}
$dados = $funcionario_atual ?: ['status' => 'Ativo'];   // valores que aparecem no formulário
$erro = '';

// Id marcado para excluir: vem de ?confirmar=... e faz aparecer a tela de confirmação
$confirmar_exclusao = (int)($_GET['confirmar'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();

    // Botão "Excluir" da lista: primeiro leva para a tela de confirmação (ainda não exclui)
    if (isset($_POST['pedir_exclusao'])) {
        redirecionar('funcionarios.php?confirmar=' . (int)$_POST['pedir_exclusao']);
    }

    // Botão "Sim, excluir" da confirmação: agora exclui de verdade
    if (isset($_POST['excluir'])) {
        $id_excluir = (int)$_POST['excluir'];
        if ($id_excluir === $meu_id) {
            avisar('Você não pode excluir o seu próprio usuário.', 'erro');
        } elseif (excluir_registro('funcionario', $id_excluir)) {
            avisar('Funcionário excluído.');
        } else {
            avisar('Este funcionário já tem registros de atendimento e não pode ser excluído. Altere o status para "Inativo".', 'erro');
        }
        redirecionar('funcionarios.php');
    }

    // Botão "Salvar": lê os campos e deixa CPF, CNS e celular só com números
    $dados = ler_campos($CAMPOS);
    $dados['cpf']     = so_numeros($dados['cpf']);
    $dados['cns']     = so_numeros($dados['cns']);
    $dados['celular'] = so_numeros($dados['celular']);
    $dados['email']   = strtolower($dados['email']);
    $senha  = $_POST['senha'] ?? '';
    $senha2 = $_POST['senha2'] ?? '';

    // Validação: para no primeiro erro encontrado
    if (in_array('', $dados, true))                         $erro = 'Preencha todos os campos obrigatórios.';   // algum campo vazio
    elseif (!data_valida($dados['data_nascimento']))        $erro = 'Data de nascimento inválida.';
    elseif (!in_array($dados['genero'], $GENEROS))          $erro = 'Selecione o gênero.';
    elseif ($dados['cpf'] !== ($funcionario_atual['cpf'] ?? null) && !cpf_valido($dados['cpf'])) $erro = 'CPF inválido.';   // só confere se o CPF mudou
    elseif (!isset($cargos[$dados['cargo_id']]))            $erro = 'Selecione o cargo.';
    elseif (strlen($dados['cns']) !== 15)                   $erro = 'O CNS deve ter 15 dígitos.';
    elseif (strlen($dados['celular']) < 10 || strlen($dados['celular']) > 11) $erro = 'Celular inválido (informe DDD + número).';
    elseif (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) $erro = 'E-mail inválido.';
    elseif (!in_array($dados['status'], $STATUS))           $erro = 'Status inválido.';
    elseif (!in_array($dados['perfil'], $PERFIS))           $erro = 'Selecione o perfil de acesso.';
    elseif (!$id && $senha === '')                          $erro = 'Informe a senha do novo funcionário.';
    elseif ($senha !== '' && strlen($senha) < 6)            $erro = 'A senha deve ter pelo menos 6 caracteres.';
    elseif ($senha !== $senha2)                             $erro = 'As senhas não conferem.';
    elseif ($id === $meu_id && ($dados['status'] !== 'Ativo' || $dados['perfil'] !== 'Administrador'))
        $erro = 'Você não pode inativar nem tirar o perfil de Administrador do seu próprio usuário.';

    // Sem erro: grava no banco
    if (!$erro) {
        $valores = $dados;   // [coluna => valor] dos 12 campos
        try {
            if ($id) {
                // Edição: a senha só muda se uma nova foi digitada
                if ($senha !== '') $valores['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                atualizar_registro('funcionario', $valores, $id);

                // Editou a si mesmo: atualiza o nome que aparece no topo
                if ($id === $meu_id) {
                    $_SESSION['usuario']['nome']  = $dados['nome'] . ' ' . $dados['sobrenome'];
                    $_SESSION['usuario']['email'] = $dados['email'];
                }
                avisar('Funcionário atualizado.');
            } else {
                // Novo: senha criptografada e data de cadastro = hoje (data do MySQL)
                $valores['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                inserir_registro('funcionario', $valores, ['data_cadastro' => 'CURDATE()']);
                avisar('Funcionário cadastrado.');
            }
            redirecionar('funcionarios.php');
        } catch (PDOException $e) {
            // Código 23000 = valor repetido em coluna que não aceita repetição
            $erro = $e->getCode() == 23000 ? 'Já existe um funcionário com este CPF ou e-mail.' : 'Erro ao salvar o funcionário.';
        }
    }
}

// Lista de funcionários (com busca por nome, e-mail ou CPF)
$busca = trim($_GET['busca'] ?? '');
$sql = 'SELECT f.*, c.nome AS cargo FROM funcionario f JOIN cargo c ON c.id = f.cargo_id';
$parametros = [];
if ($busca !== '') {
    $sql .= " WHERE CONCAT(f.nome, ' ', f.sobrenome) LIKE ? OR f.email LIKE ? OR f.cpf LIKE ?";
    $parametros = ["%$busca%", "%$busca%", busca_numeros($busca)];
}
$lista = consultar($sql . ' ORDER BY f.nome, f.sobrenome', $parametros)->fetchAll();

// A partir daqui: HTML da página
$titulo = 'Funcionários';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<?php if ($erro): ?><div class="aviso erro"><?= h($erro) ?></div><?php endif; ?>

<?php if ($confirmar_exclusao): ?>
<section class="cartao">
    <h2>Confirmar exclusão</h2>
    <p>Tem certeza que deseja excluir este funcionário? Esta ação não pode ser desfeita.</p>
    <form method="post">
        <?= csrf_campo() ?>
        <div class="acoes">
            <button class="botao" name="excluir" value="<?= $confirmar_exclusao ?>">Sim, excluir</button>
            <a class="botao secundario" href="funcionarios.php">Cancelar</a>
        </div>
    </form>
</section>
<?php endif; ?>

<details class="cartao" <?= ($id || $erro) ? 'open' : '' ?>>
    <summary><?= $id ? 'Editar funcionário' : 'Novo funcionário' ?></summary>
    <form method="post" class="form-grade" autocomplete="off">
        <?= csrf_campo() ?>
        <div class="campo"><label for="nome">Nome *</label>
            <input id="nome" name="nome" maxlength="60" value="<?= h($dados['nome'] ?? '') ?>" required></div>
        <div class="campo"><label for="sobrenome">Sobrenome *</label>
            <input id="sobrenome" name="sobrenome" maxlength="80" value="<?= h($dados['sobrenome'] ?? '') ?>" required></div>
        <div class="campo"><label for="data_nascimento">Data de nascimento *</label>
            <input type="date" id="data_nascimento" name="data_nascimento" max="<?= date('Y-m-d') ?>" value="<?= h($dados['data_nascimento'] ?? '') ?>" required></div>
        <div class="campo"><label for="genero">Gênero *</label>
            <select id="genero" name="genero" required><option value="">Selecione...</option>
                <?= opcoes(array_combine($GENEROS, $GENEROS), $dados['genero'] ?? '') ?></select></div>
        <div class="campo"><label for="cpf">CPF *</label>
            <input id="cpf" name="cpf" maxlength="14" placeholder="000.000.000-00" value="<?= h(cpf_formatado($dados['cpf'] ?? '')) ?>" required></div>
        <div class="campo"><label for="cargo_id">Cargo *</label>
            <select id="cargo_id" name="cargo_id" required><option value="">Selecione...</option>
                <?= opcoes($cargos, $dados['cargo_id'] ?? '') ?></select></div>
        <div class="campo"><label for="numero_conselho">Nº do conselho (CRM/COREN) *</label>
            <input id="numero_conselho" name="numero_conselho" maxlength="30" placeholder="N/A se não tiver" value="<?= h($dados['numero_conselho'] ?? '') ?>" required></div>
        <div class="campo"><label for="cns">CNS *</label>
            <input id="cns" name="cns" maxlength="18" placeholder="15 dígitos" value="<?= h($dados['cns'] ?? '') ?>" required></div>
        <div class="campo"><label for="celular">Celular *</label>
            <input id="celular" name="celular" maxlength="15" placeholder="(85) 99999-9999" value="<?= h(fone_formatado($dados['celular'] ?? '')) ?>" required></div>
        <div class="campo"><label for="email">E-mail (login) *</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= h($dados['email'] ?? '') ?>" required></div>
        <div class="campo"><label for="perfil">Perfil de acesso *</label>
            <select id="perfil" name="perfil" required><option value="">Selecione...</option>
                <?= opcoes(array_combine($PERFIS, ['Administrador', 'Recepcionista', 'Enfermeiro', 'Médico']), $dados['perfil'] ?? '') ?></select></div>
        <div class="campo"><label for="status">Status *</label>
            <select id="status" name="status" required><?= opcoes(array_combine($STATUS, $STATUS), $dados['status'] ?? 'Ativo') ?></select></div>
        <div class="campo"><label for="senha">Senha <?= $id ? '' : '*' ?></label>
            <input type="password" id="senha" name="senha" minlength="6" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
            <?php if ($id): ?><span class="dica">Deixe em branco para manter a senha atual.</span><?php endif; ?></div>
        <div class="campo"><label for="senha2">Confirmar senha <?= $id ? '' : '*' ?></label>
            <input type="password" id="senha2" name="senha2" minlength="6" autocomplete="new-password" <?= $id ? '' : 'required' ?>></div>
        <div class="acoes">
            <button class="botao">Salvar</button>
            <?php if ($id): ?><a class="botao secundario" href="funcionarios.php">Cancelar</a><?php endif; ?>
        </div>
    </form>
</details>

<section class="cartao">
    <form method="get" class="busca">
        <input type="search" name="busca" placeholder="Buscar por nome, e-mail ou CPF" value="<?= h($busca) ?>">
        <button class="botao secundario">Buscar</button>
    </form>
    <div class="tabela">
        <table>
            <thead><tr><th>Nome</th><th>CPF</th><th>Cargo</th><th>Perfil</th><th>E-mail</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lista as $funcionario): ?>
                <tr>
                    <td><?= h($funcionario['nome'] . ' ' . $funcionario['sobrenome']) ?></td>
                    <td><?= h(cpf_formatado($funcionario['cpf'])) ?></td>
                    <td><?= h($funcionario['cargo']) ?></td>
                    <td><?= h($funcionario['perfil'] === 'Medico' ? 'Médico' : $funcionario['perfil']) ?></td>
                    <td><?= h($funcionario['email']) ?></td>
                    <td><span class="etiqueta <?= $funcionario['status'] === 'Ativo' ? 'ok' : '' ?>"><?= h($funcionario['status']) ?></span></td>
                    <td class="acoes-linha">
                        <a href="funcionarios.php?id=<?= $funcionario['id'] ?>">Editar</a>
                        <?php if ((int)$funcionario['id'] !== $meu_id): ?>
                        <form method="post">
                            <?= csrf_campo() ?>
                            <button class="link-perigo" name="pedir_exclusao" value="<?= $funcionario['id'] ?>">Excluir</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?><tr><td colspan="7" class="vazio">Nenhum funcionário encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
