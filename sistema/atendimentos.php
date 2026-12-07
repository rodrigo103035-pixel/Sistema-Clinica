<?php
/* =====================================================================
   RF009 - Abertura de atendimentos (Recepcionista)
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Recepcionista']);

// Pacientes para o <select>: [id => "Nome - CPF 000.000.000-00"]
$pacientes = consultar('SELECT id, nome, cpf FROM paciente ORDER BY nome')->fetchAll();
$opcoes_pacientes = [];
foreach ($pacientes as $paciente) {
    $opcoes_pacientes[$paciente['id']] = $paciente['nome'] . ' - CPF ' . cpf_formatado($paciente['cpf']);
}

// Formulário enviado: abre um novo atendimento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();
    $paciente_id = (int)($_POST['paciente_id'] ?? 0);

    if (!isset($opcoes_pacientes[$paciente_id])) {
        avisar('Selecione um paciente.', 'erro');
        redirecionar('atendimentos.php');
    }

    // O paciente não pode ter outro atendimento ainda não finalizado
    $em_andamento = consultar("SELECT COUNT(*) FROM atendimento WHERE paciente_id = ? AND situacao <> 'Finalizado'", [$paciente_id])->fetchColumn();
    if ($em_andamento > 0) {
        avisar('Este paciente já possui um atendimento em andamento.', 'erro');
        redirecionar('atendimentos.php');
    }

    consultar('INSERT INTO atendimento (paciente_id, recepcionista_id, data_abertura) VALUES (?, ?, NOW())',
        [$paciente_id, $_SESSION['usuario']['id']]);
    avisar('Atendimento aberto. O paciente está aguardando triagem.');
    redirecionar('atendimentos.php');
}

// Lista: atendimentos em andamento + finalizados hoje
$lista = consultar("SELECT a.id, a.data_abertura, a.situacao, p.nome, p.cpf, r.descricao AS risco, r.prioridade
                      FROM atendimento a
                      JOIN paciente p ON p.id = a.paciente_id
                      LEFT JOIN triagem t ON t.atendimento_id = a.id
                      LEFT JOIN risco r ON r.id = t.risco_id
                      WHERE a.situacao <> 'Finalizado' OR DATE(a.data_abertura) = CURDATE()
                      ORDER BY a.data_abertura DESC")->fetchAll();

// Classe CSS da etiqueta de cada situação
$CLASSE_SITUACAO = ['Aguardando triagem' => 'atencao', 'Aguardando consulta' => 'atencao', 'Finalizado' => 'ok'];

// A partir daqui: HTML da página
$titulo = 'Atendimentos';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<section class="cartao">
    <h2>Abrir novo atendimento</h2>
    <?php if (!$pacientes): ?>
        <p class="dica">Nenhum paciente cadastrado. <a class="link" href="pacientes.php">Cadastrar paciente</a></p>
    <?php else: ?>
    <form method="post" class="form-grade">
        <?= csrf_campo() ?>
        <div class="campo largo">
            <label for="paciente_id">Paciente</label>
            <select id="paciente_id" name="paciente_id" required>
                <option value="">Selecione o paciente...</option>
                <?= opcoes($opcoes_pacientes, $_GET['paciente'] ?? '') ?>
            </select>
            <span class="dica">Não encontrou? <a class="link" style="margin:0" href="pacientes.php">Cadastre o paciente</a> primeiro.</span>
        </div>
        <div class="acoes"><button class="botao">Abrir atendimento</button></div>
    </form>
    <?php endif; ?>
</section>

<section class="cartao">
    <h2>Em andamento e finalizados hoje</h2>
    <div class="tabela">
        <table>
            <thead><tr><th>Nº</th><th>Abertura</th><th>Paciente</th><th>CPF</th><th>Risco</th><th>Situação</th></tr></thead>
            <tbody>
            <?php foreach ($lista as $atendimento): ?>
                <tr>
                    <td><?= $atendimento['id'] ?></td>
                    <td><?= data_hora_br($atendimento['data_abertura']) ?></td>
                    <td><?= h($atendimento['nome']) ?></td>
                    <td><?= h(cpf_formatado($atendimento['cpf'])) ?></td>
                    <td><?= $atendimento['risco'] ? etiqueta_risco($atendimento['prioridade'], $atendimento['risco']) : '-' ?></td>
                    <td><span class="etiqueta <?= $CLASSE_SITUACAO[$atendimento['situacao']] ?? '' ?>"><?= h($atendimento['situacao']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?><tr><td colspan="6" class="vazio">Nenhum atendimento em andamento.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
