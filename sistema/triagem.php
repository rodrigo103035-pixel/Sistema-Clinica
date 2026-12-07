<?php
/* =====================================================================
   RF010 - Triagem (Enfermeiro)
   Mostra a fila de quem espera triagem; ao escolher um atendimento
   (triagem.php?id=...), mostra o formulário de sinais vitais.
   ===================================================================== */
require __DIR__ . '/inc/config.php';
exigir_perfil(['Enfermeiro']);

// Riscos para o <select>, do mais grave para o menos grave
$riscos = consultar('SELECT id, descricao FROM risco ORDER BY prioridade')->fetchAll(PDO::FETCH_KEY_PAIR);

// Atendimento selecionado (só se ainda estiver aguardando triagem)
$id = (int)($_GET['id'] ?? 0);
$atendimento = null;
if ($id) {
    $atendimento = consultar("SELECT a.id, a.data_abertura, p.id AS paciente_id, p.nome, p.data_nascimento, p.genero, p.cpf, p.cns
                         FROM atendimento a JOIN paciente p ON p.id = a.paciente_id
                         WHERE a.id = ? AND a.situacao = 'Aguardando triagem'", [$id])->fetch();
    if (!$atendimento) {
        avisar('Atendimento não encontrado ou já triado.', 'erro');
        redirecionar('triagem.php');
    }
}

$dados = [];   // valores que aparecem no formulário
$erro = '';

// Formulário de triagem enviado
if ($atendimento && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checar_csrf();
    $CAMPOS = ['temperatura', 'pressao_arterial', 'frequencia_cardiaca', 'frequencia_respiratoria', 'glicemia',
               'peso', 'altura', 'alergias', 'comorbidades', 'observacoes', 'risco_id'];
    $dados = ler_campos($CAMPOS);

    // Converte os números (aceita vírgula) e confere os limites; null = inválido
    $temperatura             = numero_entre($dados['temperatura'], 30, 45);
    $frequencia_cardiaca     = numero_entre($dados['frequencia_cardiaca'], 20, 250);
    $frequencia_respiratoria = numero_entre($dados['frequencia_respiratoria'], 4, 80);
    $glicemia                = numero_entre($dados['glicemia'], 10, 1000);
    $peso                    = numero_entre($dados['peso'], 0.5, 400);
    $altura                  = numero_entre($dados['altura'], 0.3, 2.5);

    // Validação: para no primeiro erro encontrado
    if (in_array('', $dados, true))                        $erro = 'Preencha todos os campos (use "Nenhuma" quando não houver).';   // algum campo vazio
    elseif ($temperatura === null)                         $erro = 'Temperatura inválida (30 a 45 °C).';
    elseif (!preg_match('/^\d{2,3}\/\d{2,3}$/', $dados['pressao_arterial'])) $erro = 'Pressão arterial no formato 120/80.';
    elseif ($frequencia_cardiaca === null)                 $erro = 'Frequência cardíaca inválida (20 a 250 bpm).';
    elseif ($frequencia_respiratoria === null)             $erro = 'Frequência respiratória inválida (4 a 80 irpm).';
    elseif ($glicemia === null)                            $erro = 'Glicemia inválida (10 a 1000 mg/dL).';
    elseif ($peso === null)                                $erro = 'Peso inválido (0,5 a 400 kg).';
    elseif ($altura === null)                              $erro = 'Altura inválida, informe em metros (ex.: 1,70).';
    elseif (!isset($riscos[$dados['risco_id']]))           $erro = 'Selecione a classificação de risco.';

    // Sem erro: grava a triagem e manda o paciente para a fila de consulta.
    // As duas gravações ficam numa transação: ou as duas acontecem, ou nenhuma.
    if (!$erro) {
        $imc = round($peso / ($altura * $altura), 2);
        try {
            $pdo->beginTransaction();
            consultar('INSERT INTO triagem (atendimento_id, enfermeiro_id, temperatura, pressao_arterial,
                    frequencia_cardiaca, frequencia_respiratoria, glicemia, peso, altura, imc, alergias,
                    comorbidades, observacoes, risco_id, data_triagem)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$id, $_SESSION['usuario']['id'], $temperatura, $dados['pressao_arterial'], (int)$frequencia_cardiaca,
                 (int)$frequencia_respiratoria, (int)$glicemia, $peso, $altura, $imc, $dados['alergias'],
                 $dados['comorbidades'], $dados['observacoes'], $dados['risco_id']]);
            consultar("UPDATE atendimento SET situacao = 'Aguardando consulta' WHERE id = ?", [$id]);
            $pdo->commit();
            avisar('Triagem registrada. O paciente foi encaminhado para consulta.');
            redirecionar('triagem.php');
        } catch (PDOException $e) {
            $pdo->rollBack();   // desfaz o que já tinha sido gravado
            // Código 23000 = este atendimento já tem triagem
            $erro = $e->getCode() == 23000 ? 'Este atendimento já foi triado por outro profissional.' : 'Erro ao salvar a triagem.';
        }
    }
}

// Fila: quem está aguardando triagem, por ordem de chegada
$fila = consultar("SELECT a.id, a.data_abertura, p.nome, p.data_nascimento, p.genero
                     FROM atendimento a JOIN paciente p ON p.id = a.paciente_id
                     WHERE a.situacao = 'Aguardando triagem' ORDER BY a.data_abertura")->fetchAll();

// IMC para mostrar na tela, calculado em PHP a partir do peso e da altura digitados.
// (Antes essa prévia era feita em JavaScript; agora é só PHP.) O valor que vai para
// o banco continua sendo o calculado lá em cima, dentro do POST.
$imc_exibir = '';
$peso_imc   = (float)str_replace(',', '.', $dados['peso'] ?? '');
$altura_imc = (float)str_replace(',', '.', $dados['altura'] ?? '');
if ($peso_imc > 0 && $altura_imc > 0) {
    $imc_exibir = number_format($peso_imc / ($altura_imc * $altura_imc), 2, ',', '');
}

// A partir daqui: HTML da página
$titulo = 'Triagem';
require __DIR__ . '/inc/topo.php';   // cabeçalho e menu, iguais em todas as páginas
?>
<?php if ($erro): ?><div class="aviso erro"><?= h($erro) ?></div><?php endif; ?>

<?php if ($atendimento): ?>
<section class="cartao">
    <div class="cabecalho-cartao">
        <h2>Atendimento nº <?= $atendimento['id'] ?></h2>
        <a class="link" href="historico.php?paciente=<?= $atendimento['paciente_id'] ?>">Ver histórico do paciente</a>
    </div>
    <dl class="dados">
        <div><dt>Paciente</dt><dd><?= h($atendimento['nome']) ?></dd></div>
        <div><dt>Idade</dt><dd><?= idade($atendimento['data_nascimento']) ?> anos</dd></div>
        <div><dt>Gênero</dt><dd><?= h($atendimento['genero']) ?></dd></div>
        <div><dt>CPF</dt><dd><?= h(cpf_formatado($atendimento['cpf'])) ?></dd></div>
        <div><dt>Chegada</dt><dd><?= data_hora_br($atendimento['data_abertura']) ?></dd></div>
    </dl>

    <h3>Sinais vitais e avaliação</h3>
    <form method="post" class="form-grade" autocomplete="off">
        <?= csrf_campo() ?>
        <div class="campo"><label for="temperatura">Temperatura (°C) *</label>
            <input id="temperatura" name="temperatura" inputmode="decimal" placeholder="36,5" value="<?= h($dados['temperatura'] ?? '') ?>" required></div>
        <div class="campo"><label for="pressao_arterial">Pressão arterial (mmHg) *</label>
            <input id="pressao_arterial" name="pressao_arterial" maxlength="7" placeholder="120/80" value="<?= h($dados['pressao_arterial'] ?? '') ?>" required></div>
        <div class="campo"><label for="frequencia_cardiaca">Frequência cardíaca (bpm) *</label>
            <input type="number" id="frequencia_cardiaca" name="frequencia_cardiaca" min="20" max="250" value="<?= h($dados['frequencia_cardiaca'] ?? '') ?>" required></div>
        <div class="campo"><label for="frequencia_respiratoria">Frequência respiratória (irpm) *</label>
            <input type="number" id="frequencia_respiratoria" name="frequencia_respiratoria" min="4" max="80" value="<?= h($dados['frequencia_respiratoria'] ?? '') ?>" required></div>
        <div class="campo"><label for="glicemia">Glicemia (mg/dL) *</label>
            <input type="number" id="glicemia" name="glicemia" min="10" max="1000" value="<?= h($dados['glicemia'] ?? '') ?>" required></div>
        <div class="campo"><label for="peso">Peso (kg) *</label>
            <input id="peso" name="peso" inputmode="decimal" placeholder="70,5" value="<?= h($dados['peso'] ?? '') ?>" required></div>
        <div class="campo"><label for="altura">Altura (m) *</label>
            <input id="altura" name="altura" inputmode="decimal" placeholder="1,70" value="<?= h($dados['altura'] ?? '') ?>" required></div>
        <div class="campo"><label for="imc">IMC (calculado)</label>
            <input id="imc" value="<?= h($imc_exibir) ?>" readonly tabindex="-1"></div>
        <div class="campo largo"><label for="alergias">Alergias *</label>
            <input id="alergias" name="alergias" maxlength="255" placeholder="Nenhuma" value="<?= h($dados['alergias'] ?? '') ?>" required></div>
        <div class="campo largo"><label for="comorbidades">Comorbidades *</label>
            <input id="comorbidades" name="comorbidades" maxlength="255" placeholder="Nenhuma" value="<?= h($dados['comorbidades'] ?? '') ?>" required></div>
        <div class="campo largo"><label for="observacoes">Observações *</label>
            <textarea id="observacoes" name="observacoes" required><?= h($dados['observacoes'] ?? '') ?></textarea></div>
        <div class="campo"><label for="risco_id">Classificação de risco *</label>
            <select id="risco_id" name="risco_id" required><option value="">Selecione...</option>
                <?= opcoes($riscos, $dados['risco_id'] ?? '') ?></select></div>
        <div class="acoes">
            <button class="botao">Concluir triagem</button>
            <a class="botao secundario" href="triagem.php">Voltar à fila</a>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="cartao">
    <h2>Fila de triagem (<?= count($fila) ?>)</h2>
    <div class="tabela">
        <table>
            <thead><tr><th>Nº</th><th>Chegada</th><th>Paciente</th><th>Idade</th><th>Gênero</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($fila as $item_fila): ?>
                <tr>
                    <td><?= $item_fila['id'] ?></td>
                    <td><?= data_hora_br($item_fila['data_abertura']) ?></td>
                    <td><?= h($item_fila['nome']) ?></td>
                    <td><?= idade($item_fila['data_nascimento']) ?> anos</td>
                    <td><?= h($item_fila['genero']) ?></td>
                    <td class="acoes-linha"><a href="triagem.php?id=<?= $item_fila['id'] ?>">Iniciar triagem</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fila): ?><tr><td colspan="6" class="vazio">Nenhum paciente aguardando triagem.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/inc/rodape.php'; ?>
