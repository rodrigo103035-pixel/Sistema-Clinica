<?php
/* =====================================================================
   RF011 - Consulta médica (Médico)
   A fila é ordenada pela prioridade do risco e depois pela chegada.
   Ao escolher um atendimento (consulta.php?id=...), mostra a triagem
   e o formulário da consulta.
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Medico']);

// Atendimento selecionado, com os dados da triagem (só se estiver aguardando consulta).
// Atenção: t.* também traz uma coluna "id" (o id da triagem), que substitui a.id
// no resultado. Por isso a página usa $atendimento['atendimento_id'] para mostrar
// o número do atendimento e $id (da URL) para gravar.
$id = (int)($_GET['id'] ?? 0);
$atendimento = null;
if ($id) {
    $atendimento = consultar("SELECT a.id, a.data_abertura, p.id AS paciente_id, p.nome, p.data_nascimento, p.genero, p.cpf,
                                t.*, r.descricao AS risco, r.prioridade,
                                CONCAT(f.nome, ' ', f.sobrenome) AS enfermeiro
                         FROM atendimento a
                         JOIN paciente p ON p.id = a.paciente_id
                         JOIN triagem t ON t.atendimento_id = a.id
                         JOIN risco r ON r.id = t.risco_id
                         JOIN funcionario f ON f.id = t.enfermeiro_id
                         WHERE a.id = ? AND a.situacao = 'Aguardando consulta'", [$id])->fetch();
    if (!$atendimento) {
        avisar('Atendimento não encontrado ou já finalizado.', 'erro');
        redirecionar('consulta.php');
    }
}

$dados = [];   // valores que aparecem no formulário
$erro = '';

// Formulário da consulta enviado
if ($atendimento && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();
    $CAMPOS = ['queixa_principal', 'anamnese', 'cid', 'diagnostico', 'relato_diagnostico', 'medicamento'];
    $dados = ler_campos($CAMPOS);
    $dados['cid'] = strtoupper($dados['cid']);

    // Validação: todos os campos preenchidos e CID no formato letra + 2 números (ex.: J11, J45.9)
    if (in_array('', $dados, true)) {
        $erro = 'Preencha todos os campos (use "Nenhum" em medicamento se não houver).';
    } elseif (!preg_match('/^[A-Z][0-9]{2}(\.?[0-9A-Z]{1,2})?$/', $dados['cid'])) {
        $erro = 'CID inválido. Exemplos: J11, A09, J45.9';
    }

    // Sem erro: grava a consulta e finaliza o atendimento.
    // As duas gravações ficam numa transação: ou as duas acontecem, ou nenhuma.
    if (!$erro) {
        try {
            $pdo->beginTransaction();
            consultar('INSERT INTO consulta (atendimento_id, medico_id, queixa_principal, anamnese, cid, diagnostico,
                           relato_diagnostico, medicamento, data_atendimento, horario_final)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())',
                [$id, $_SESSION['usuario']['id'], $dados['queixa_principal'], $dados['anamnese'], $dados['cid'],
                 $dados['diagnostico'], $dados['relato_diagnostico'], $dados['medicamento']]);
            consultar("UPDATE atendimento SET situacao = 'Finalizado' WHERE id = ?", [$id]);
            $pdo->commit();
            avisar('Consulta registrada e atendimento finalizado.');
            redirecionar('consulta.php');
        } catch (PDOException $e) {
            $pdo->rollBack();   // desfaz o que já tinha sido gravado
            // Código 23000 = este atendimento já tem consulta
            $erro = $e->getCode() == 23000 ? 'Este atendimento já foi finalizado por outro médico.' : 'Erro ao salvar a consulta.';
        }
    }
}

// Fila por prioridade do risco e depois por ordem de chegada
$fila = consultar("SELECT a.id, a.data_abertura, p.nome, p.data_nascimento, r.descricao AS risco, r.prioridade
                     FROM atendimento a
                     JOIN paciente p ON p.id = a.paciente_id
                     JOIN triagem t ON t.atendimento_id = a.id
                     JOIN risco r ON r.id = t.risco_id
                     WHERE a.situacao = 'Aguardando consulta'
                     ORDER BY r.prioridade, a.data_abertura")->fetchAll();

// A partir daqui: HTML da página
$titulo = 'Consultas';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<?php if ($erro): ?><div class="aviso erro"><?= h($erro) ?></div><?php endif; ?>

<?php if ($atendimento): ?>
<section class="cartao">
    <div class="cabecalho-cartao">
        <h2>Atendimento nº <?= $atendimento['atendimento_id'] ?>
            <?= etiqueta_risco($atendimento['prioridade'], $atendimento['risco']) ?></h2>
        <a class="link" href="historico.php?paciente=<?= $atendimento['paciente_id'] ?>">Ver histórico do paciente</a>
    </div>
    <dl class="dados">
        <div><dt>Paciente</dt><dd><?= h($atendimento['nome']) ?></dd></div>
        <div><dt>Idade</dt><dd><?= idade($atendimento['data_nascimento']) ?> anos</dd></div>
        <div><dt>Gênero</dt><dd><?= h($atendimento['genero']) ?></dd></div>
        <div><dt>CPF</dt><dd><?= h(cpf_formatado($atendimento['cpf'])) ?></dd></div>
    </dl>

    <h3>Triagem (<?= h($atendimento['enfermeiro']) ?>, <?= data_hora_br($atendimento['data_triagem']) ?>)</h3>
    <dl class="dados">
        <div><dt>Temperatura</dt><dd><?= h($atendimento['temperatura']) ?> °C</dd></div>
        <div><dt>Pressão</dt><dd><?= h($atendimento['pressao_arterial']) ?> mmHg</dd></div>
        <div><dt>Freq. cardíaca</dt><dd><?= h($atendimento['frequencia_cardiaca']) ?> bpm</dd></div>
        <div><dt>Freq. respiratória</dt><dd><?= h($atendimento['frequencia_respiratoria']) ?> irpm</dd></div>
        <div><dt>Glicemia</dt><dd><?= h($atendimento['glicemia']) ?> mg/dL</dd></div>
        <div><dt>Peso / Altura</dt><dd><?= h($atendimento['peso']) ?> kg / <?= h($atendimento['altura']) ?> m</dd></div>
        <div><dt>IMC</dt><dd><?= h($atendimento['imc']) ?></dd></div>
        <div class="largo"><dt>Alergias</dt><dd><?= h($atendimento['alergias']) ?></dd></div>
        <div class="largo"><dt>Comorbidades</dt><dd><?= h($atendimento['comorbidades']) ?></dd></div>
        <div class="largo"><dt>Observações</dt><dd><?= h($atendimento['observacoes']) ?></dd></div>
    </dl>

    <h3>Consulta</h3>
    <form method="post" class="form-grade" autocomplete="off">
        <?= csrf_campo() ?>
        <div class="campo largo"><label for="queixa_principal">Queixa principal *</label>
            <textarea id="queixa_principal" name="queixa_principal" required><?= h($dados['queixa_principal'] ?? '') ?></textarea></div>
        <div class="campo largo"><label for="anamnese">Anamnese *</label>
            <textarea id="anamnese" name="anamnese" required><?= h($dados['anamnese'] ?? '') ?></textarea></div>
        <div class="campo"><label for="cid">CID-10 *</label>
            <input id="cid" name="cid" maxlength="10" placeholder="J11" value="<?= h($dados['cid'] ?? '') ?>" required></div>
        <div class="campo" style="grid-column: span 2"><label for="diagnostico">Diagnóstico *</label>
            <input id="diagnostico" name="diagnostico" maxlength="200" value="<?= h($dados['diagnostico'] ?? '') ?>" required></div>
        <div class="campo largo"><label for="relato_diagnostico">Relato do diagnóstico *</label>
            <textarea id="relato_diagnostico" name="relato_diagnostico" required><?= h($dados['relato_diagnostico'] ?? '') ?></textarea></div>
        <div class="campo largo"><label for="medicamento">Medicamentos / prescrição *</label>
            <textarea id="medicamento" name="medicamento" placeholder="Nenhum" required><?= h($dados['medicamento'] ?? '') ?></textarea></div>
        <div class="acoes">
            <button class="botao">Finalizar atendimento</button>
            <a class="botao secundario" href="consulta.php">Voltar à fila</a>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="cartao">
    <h2>Fila de consultas (<?= count($fila) ?>)</h2>
    <div class="tabela">
        <table>
            <thead><tr><th>Risco</th><th>Nº</th><th>Chegada</th><th>Paciente</th><th>Idade</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($fila as $item_fila): ?>
                <tr>
                    <td><?= etiqueta_risco($item_fila['prioridade'], $item_fila['risco']) ?></td>
                    <td><?= $item_fila['id'] ?></td>
                    <td><?= data_hora_br($item_fila['data_abertura']) ?></td>
                    <td><?= h($item_fila['nome']) ?></td>
                    <td><?= idade($item_fila['data_nascimento']) ?> anos</td>
                    <td class="acoes-linha"><a href="consulta.php?id=<?= $item_fila['id'] ?>">Atender</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fila): ?><tr><td colspan="6" class="vazio">Nenhum paciente aguardando consulta.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
