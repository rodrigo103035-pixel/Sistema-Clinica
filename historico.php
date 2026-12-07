<?php
/* =====================================================================
   Histórico do paciente (Enfermeiro e Médico)
   1. Busca o paciente por nome, CPF ou CNS
   2. Mostra os dados do paciente escolhido e todos os atendimentos dele
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Enfermeiro', 'Medico']);

$busca = trim($_GET['busca'] ?? '');
$paciente_id = (int)($_GET['paciente'] ?? 0);

// 1. Resultado da busca
$encontrados = [];
if ($busca !== '') {
    $numeros_busca = busca_numeros($busca);
    $encontrados = consultar('SELECT id, nome, cpf, cns, data_nascimento FROM paciente
                         WHERE nome LIKE ? OR cpf LIKE ? OR cns LIKE ? ORDER BY nome LIMIT 50',
        ["%$busca%", $numeros_busca, $numeros_busca])->fetchAll();
}

// 2. Paciente escolhido + atendimentos (com triagem e consulta, se houver)
$paciente = null;
$atendimentos = [];
if ($paciente_id) {
    $paciente = consultar('SELECT p.*, ec.descricao AS estado_civil, CONCAT(c.nome, " / ", e.nome) AS naturalidade
                         FROM paciente p
                         JOIN estado_civil ec ON ec.id = p.estado_civil_id
                         JOIN cidade c ON c.id = p.naturalidade_id
                         JOIN estado e ON e.id = c.estado_id
                         WHERE p.id = ?', [$paciente_id])->fetch();

    if ($paciente) {
        $atendimentos = consultar("SELECT a.id, a.data_abertura, a.situacao,
                    t.temperatura, t.pressao_arterial, t.frequencia_cardiaca, t.frequencia_respiratoria, t.glicemia,
                    t.peso, t.altura, t.imc, t.alergias, t.comorbidades, t.observacoes, t.data_triagem,
                    r.descricao AS risco, r.prioridade,
                    c.queixa_principal, c.anamnese, c.cid, c.diagnostico, c.relato_diagnostico, c.medicamento,
                    c.data_atendimento, c.horario_final,
                    CONCAT(fe.nome, ' ', fe.sobrenome) AS enfermeiro,
                    CONCAT(fm.nome, ' ', fm.sobrenome) AS medico
                FROM atendimento a
                LEFT JOIN triagem t ON t.atendimento_id = a.id
                LEFT JOIN risco r ON r.id = t.risco_id
                LEFT JOIN consulta c ON c.atendimento_id = a.id
                LEFT JOIN funcionario fe ON fe.id = t.enfermeiro_id
                LEFT JOIN funcionario fm ON fm.id = c.medico_id
                WHERE a.paciente_id = ?
                ORDER BY a.data_abertura DESC", [$paciente_id])->fetchAll();
    }
}

// A partir daqui: HTML da página
$titulo = 'Histórico do Paciente';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<section class="cartao">
    <form method="get" class="busca" style="margin:0">
        <input type="search" name="busca" placeholder="Buscar paciente por nome, CPF ou CNS" value="<?= h($busca) ?>" required>
        <button class="botao secundario">Buscar</button>
    </form>

    <?php if ($busca !== ''): ?>
    <div class="tabela" style="margin-top:16px">
        <table>
            <thead><tr><th>Nome</th><th>CPF</th><th>CNS</th><th>Idade</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($encontrados as $encontrado): ?>
                <tr>
                    <td><?= h($encontrado['nome']) ?></td>
                    <td><?= h(cpf_formatado($encontrado['cpf'])) ?></td>
                    <td><?= h($encontrado['cns']) ?></td>
                    <td><?= idade($encontrado['data_nascimento']) ?> anos</td>
                    <td class="acoes-linha"><a href="historico.php?paciente=<?= $encontrado['id'] ?>">Ver histórico</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$encontrados): ?><tr><td colspan="5" class="vazio">Nenhum paciente encontrado.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php if ($paciente_id && !$paciente): ?>
    <div class="aviso erro">Paciente não encontrado.</div>
<?php elseif ($paciente): ?>
<section class="cartao">
    <h2><?= h($paciente['nome']) ?></h2>
    <dl class="dados">
        <div><dt>Idade</dt><dd><?= idade($paciente['data_nascimento']) ?> anos (<?= data_br($paciente['data_nascimento']) ?>)</dd></div>
        <div><dt>Gênero</dt><dd><?= h($paciente['genero']) ?></dd></div>
        <div><dt>CPF</dt><dd><?= h(cpf_formatado($paciente['cpf'])) ?></dd></div>
        <div><dt>CNS</dt><dd><?= h($paciente['cns']) ?></dd></div>
        <div><dt>Estado civil</dt><dd><?= h($paciente['estado_civil']) ?></dd></div>
        <div><dt>Naturalidade</dt><dd><?= h($paciente['naturalidade']) ?></dd></div>
        <div><dt>Telefone</dt><dd><?= h(fone_formatado($paciente['telefone'])) ?></dd></div>
        <div><dt>Nome da mãe</dt><dd><?= h($paciente['nome_mae']) ?></dd></div>
    </dl>
</section>

<?php if (!$atendimentos): ?>
    <div class="cartao vazio">Este paciente ainda não tem atendimentos.</div>
<?php endif; ?>

<?php foreach ($atendimentos as $atendimento): ?>
<section class="cartao">
    <div class="cabecalho-cartao">
        <h2>Atendimento nº <?= $atendimento['id'] ?> &middot; <?= data_hora_br($atendimento['data_abertura']) ?></h2>
        <span>
            <?= $atendimento['risco'] ? etiqueta_risco($atendimento['prioridade'], $atendimento['risco']) : '' ?>
            <span class="etiqueta <?= $atendimento['situacao'] === 'Finalizado' ? 'ok' : 'atencao' ?>"><?= h($atendimento['situacao']) ?></span>
        </span>
    </div>

    <?php if ($atendimento['data_triagem']): ?>
        <h3>Triagem (<?= h($atendimento['enfermeiro']) ?>, <?= data_hora_br($atendimento['data_triagem']) ?>)</h3>
        <dl class="dados">
            <div><dt>Temperatura</dt><dd><?= h($atendimento['temperatura']) ?> °C</dd></div>
            <div><dt>Pressão</dt><dd><?= h($atendimento['pressao_arterial']) ?> mmHg</dd></div>
            <div><dt>FC / FR</dt><dd><?= h($atendimento['frequencia_cardiaca']) ?> bpm / <?= h($atendimento['frequencia_respiratoria']) ?> irpm</dd></div>
            <div><dt>Glicemia</dt><dd><?= h($atendimento['glicemia']) ?> mg/dL</dd></div>
            <div><dt>Peso / Altura / IMC</dt><dd><?= h($atendimento['peso']) ?> kg / <?= h($atendimento['altura']) ?> m / <?= h($atendimento['imc']) ?></dd></div>
            <div class="largo"><dt>Alergias</dt><dd><?= h($atendimento['alergias']) ?></dd></div>
            <div class="largo"><dt>Comorbidades</dt><dd><?= h($atendimento['comorbidades']) ?></dd></div>
            <div class="largo"><dt>Observações</dt><dd><?= h($atendimento['observacoes']) ?></dd></div>
        </dl>
    <?php else: ?>
        <p class="dica">Aguardando triagem.</p>
    <?php endif; ?>

    <?php if ($atendimento['data_atendimento']): ?>
        <h3>Consulta (<?= h($atendimento['medico']) ?>, <?= data_br($atendimento['data_atendimento']) ?> às <?= substr($atendimento['horario_final'], 0, 5) ?>)</h3>
        <dl class="dados">
            <div class="largo"><dt>Queixa principal</dt><dd><?= h($atendimento['queixa_principal']) ?></dd></div>
            <div class="largo"><dt>Anamnese</dt><dd><?= h($atendimento['anamnese']) ?></dd></div>
            <div><dt>CID</dt><dd><?= h($atendimento['cid']) ?></dd></div>
            <div class="largo"><dt>Diagnóstico</dt><dd><?= h($atendimento['diagnostico']) ?></dd></div>
            <div class="largo"><dt>Relato do diagnóstico</dt><dd><?= h($atendimento['relato_diagnostico']) ?></dd></div>
            <div class="largo"><dt>Medicamentos</dt><dd><?= h($atendimento['medicamento']) ?></dd></div>
        </dl>
    <?php endif; ?>
</section>
<?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/inc/rodape.php'; ?>
