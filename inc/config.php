<?php
/* =====================================================================
   SGA - Configuração geral, conexão, sessão e permissões
   Este arquivo é incluído no início de todas as páginas (require).

   Blocos deste arquivo:
     1. Configurações (ajuste aqui o seu MySQL)
     2. Início: fuso horário, sessão e conexão com o banco
     3. Administrador inicial
     4. Menu de cada perfil (permissões)
     5. Funções do banco de dados
     6. Funções de formatação (datas, CPF, telefone)
     7. Funções de validação
     8. Funções de formulário e mensagens
     9. Segurança: CSRF, login e perfil
    10. Backup
   ===================================================================== */

/* ---------------------------------------------------------------------
   1. Configurações - ajuste aqui conforme o seu MySQL (padrão do XAMPP)
   --------------------------------------------------------------------- */
define('DB_HOST', 'localhost');
define('DB_NOME', 'sga');
define('DB_USUARIO', 'root');
define('DB_SENHA', '');

define('TEMPO_INATIVIDADE', 300);        // NF007 - 5 minutos sem uso = sai do sistema
define('INTERVALO_BACKUP', 7200);        // NF003 - backup automático a cada 2 horas
define('PASTA_BACKUP', __DIR__ . '/../backups');
define('ARQUIVO_ULTIMO_BACKUP', PASTA_BACKUP . '/.ultimo_backup');   // guarda a hora do último backup

/* ---------------------------------------------------------------------
   2. Início: fuso horário, sessão e conexão com o banco
   --------------------------------------------------------------------- */
date_default_timezone_set('America/Fortaleza');
session_start();

// $pdo é a conexão com o MySQL, usada pelas funções do bloco 5
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
        DB_USUARIO, DB_SENHA, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,         // erro no SQL vira exceção (try/catch)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,    // cada linha vem como ['coluna' => valor]
        ]);
} catch (PDOException $e) {
    die('<p style="font-family:Verdana">Erro ao conectar no MySQL. Importe o arquivo '
        . '<b>banco.sql</b> e confira usuário/senha em <b>inc/config.php</b>.</p>');
}

/* ---------------------------------------------------------------------
   3. Administrador inicial: se não existe nenhum funcionário, cria um
      (e-mail admin@gmail.com, senha admin123, criptografada - NF005).
      Obs.: o PHP deixa usar uma função antes do ponto do arquivo onde
      ela é escrita; consultar() está no bloco 5.
   --------------------------------------------------------------------- */
$total_funcionarios = (int)consultar('SELECT COUNT(*) FROM funcionario')->fetchColumn();
if ($total_funcionarios === 0) {
    consultar("INSERT INTO funcionario (nome, sobrenome, data_nascimento, genero, cpf, cargo_id,
        numero_conselho, cns, celular, email, senha, status, data_cadastro, perfil)
        VALUES ('Administrador','do Sistema','1990-01-01','Não informado','00000000000',1,
        'N/A','000000000000000','85999999999','admin@gmail.com',?, 'Ativo', CURDATE(), 'Administrador')",
        [password_hash('admin123', PASSWORD_DEFAULT)]);
}

/* ---------------------------------------------------------------------
   4. NF006 - Permissionamento: o que cada perfil pode acessar.
      Também é o menu que aparece no topo das páginas (inc/topo.php).
   --------------------------------------------------------------------- */
$MENU = [
    'Administrador' => [
        'funcionarios.php' => 'Funcionários',
        'auxiliares.php?t=cargo' => 'Cargos',
        'auxiliares.php?t=risco' => 'Riscos',
        'auxiliares.php?t=estado_civil' => 'Estado Civil',
        'auxiliares.php?t=estado' => 'Estados (UF)',
        'auxiliares.php?t=cidade' => 'Cidades',
        'backup.php' => 'Fazer backup agora',
    ],
    'Recepcionista' => [
        'pacientes.php' => 'Pacientes',
        'atendimentos.php' => 'Atendimentos',
    ],
    'Enfermeiro' => [
        'triagem.php' => 'Triagem',
        'historico.php' => 'Histórico do Paciente',
    ],
    'Medico' => [
        'consulta.php' => 'Consultas',
        'historico.php' => 'Histórico do Paciente',
    ],
];

/* ---------------------------------------------------------------------
   5. Funções do banco de dados
      Todas usam "?" no lugar dos valores (consulta preparada), o que
      protege contra SQL injection.
   --------------------------------------------------------------------- */

// Prepara e executa um SQL. Devolve o resultado, que pode ser lido com
// ->fetch() (uma linha), ->fetchAll() (todas) ou ->fetchColumn() (um valor).
// Exemplo: consultar('SELECT * FROM paciente WHERE id = ?', [$id])->fetch()
function consultar($sql, array $parametros = []) {
    global $pdo;
    $comando = $pdo->prepare($sql);
    $comando->execute($parametros);
    return $comando;
}

// Insere uma linha na tabela. $valores é ['coluna' => valor].
// $valores_sql (opcional) é para colunas que recebem um comando do MySQL,
// por exemplo ['data_cadastro' => 'CURDATE()'] (a data de hoje do MySQL).
function inserir_registro($tabela, array $valores, array $valores_sql = []) {
    $colunas = array_merge(array_keys($valores), array_keys($valores_sql));
    $marcas  = array_merge(array_fill(0, count($valores), '?'), array_values($valores_sql));

    $sql = "INSERT INTO `$tabela` (`" . implode('`, `', $colunas) . "`) VALUES (" . implode(', ', $marcas) . ")";
    consultar($sql, array_values($valores));
}

// Altera a linha com o id informado. $valores é ['coluna' => novo valor].
function atualizar_registro($tabela, array $valores, $id) {
    $partes = [];
    foreach (array_keys($valores) as $coluna) {
        $partes[] = "`$coluna` = ?";
    }
    $parametros = array_values($valores);
    $parametros[] = $id;

    consultar("UPDATE `$tabela` SET " . implode(', ', $partes) . " WHERE id = ?", $parametros);
}

// Exclui a linha com o id informado. Devolve true se excluiu e false se o
// banco recusou (por exemplo: o registro está sendo usado em outra tabela).
function excluir_registro($tabela, $id) {
    try {
        consultar("DELETE FROM `$tabela` WHERE id = ?", [$id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Valor usado nas buscas por CPF/CNS: só os números digitados, entre %.
// Se a busca não tiver nenhum número, devolve '-', que nunca é encontrado
// (CPF e CNS só têm números).
function busca_numeros($busca) {
    $numeros = so_numeros($busca);
    return $numeros === '' ? '-' : "%$numeros%";
}

/* ---------------------------------------------------------------------
   6. Funções de formatação (para mostrar na tela)
   --------------------------------------------------------------------- */

// h() = "HTML seguro": escapa < > " ' & antes de mostrar um texto na página,
// para que o que o usuário digitou não vire código HTML.
function h($texto) { return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'); }

// Remove tudo que não for número. Ex.: "123.456.789-00" vira "12345678900"
function so_numeros($texto) { return preg_replace('/\D/', '', (string)$texto); }

// "2026-12-01" vira "01/12/2026" (vazio continua vazio)
function data_br($data) { return $data ? date('d/m/Y', strtotime($data)) : ''; }

// "2026-12-01 14:30:00" vira "01/12/2026 14:30" (vazio continua vazio)
function data_hora_br($data_hora) { return $data_hora ? date('d/m/Y H:i', strtotime($data_hora)) : ''; }

// CPF com 11 números vira 000.000.000-00; qualquer outro valor fica como está
function cpf_formatado($cpf) {
    return strlen($cpf) == 11 ? substr($cpf,0,3).'.'.substr($cpf,3,3).'.'.substr($cpf,6,3).'-'.substr($cpf,9) : $cpf;
}

// Telefone com 11 números vira (XX) XXXXX-XXXX e com 10 vira (XX) XXXX-XXXX
function fone_formatado($telefone) {
    $telefone = so_numeros($telefone);
    if (strlen($telefone) == 11) return '(' . substr($telefone,0,2) . ') ' . substr($telefone,2,5) . '-' . substr($telefone,7);
    if (strlen($telefone) == 10) return '(' . substr($telefone,0,2) . ') ' . substr($telefone,2,4) . '-' . substr($telefone,6);
    return $telefone;
}

// Idade em anos completos a partir da data de nascimento
function idade($data_nascimento) { return $data_nascimento ? (new DateTime($data_nascimento))->diff(new DateTime())->y : ''; }

// Etiqueta colorida do risco. A cor vem da prioridade: risco-1, risco-2 ou
// risco-3 (prioridade 3 ou maior usa a mesma cor, risco-3).
function etiqueta_risco($prioridade, $descricao) {
    return '<span class="etiqueta risco-' . min(3, (int)$prioridade) . '">' . h($descricao) . '</span>';
}

/* ---------------------------------------------------------------------
   7. Funções de validação
   --------------------------------------------------------------------- */

// Aceita qualquer CPF com 11 dígitos (sem conferir dígitos verificadores)
function cpf_valido($cpf) {
    return strlen(so_numeros($cpf)) === 11;
}

// Data no formato AAAA-MM-DD, que existe no calendário e não é no futuro
function data_valida($data) {
    $data_lida = DateTime::createFromFormat('Y-m-d', (string)$data);
    return $data_lida && $data_lida->format('Y-m-d') === $data && $data <= date('Y-m-d');
}

// Converte "36,5" ou "36.5" em número e confere se está entre $min e $max.
// Devolve null quando o valor é inválido.
function numero_entre($valor, $min, $max) {
    $valor = str_replace(',', '.', trim((string)$valor));
    if (!is_numeric($valor) || $valor < $min || $valor > $max) return null;
    return (float)$valor;
}

/* ---------------------------------------------------------------------
   8. Funções de formulário e mensagens
   --------------------------------------------------------------------- */

// Lê do formulário ($_POST) os campos da lista, já sem espaços sobrando
// no começo e no fim. Campo que não veio fica ''.
// Devolve ['campo' => valor, ...]
function ler_campos(array $campos) {
    $valores = [];
    foreach ($campos as $campo) {
        $valores[$campo] = trim($_POST[$campo] ?? '');
    }
    return $valores;
}

// Monta as <option> de um <select> a partir de [valor => texto]
function opcoes(array $lista, $selecionado = '') {
    $html = '';
    foreach ($lista as $valor => $texto) {
        $marcado = (string)$valor === (string)$selecionado ? ' selected' : '';
        $html .= '<option value="' . h($valor) . '"' . $marcado . '>' . h($texto) . '</option>';
    }
    return $html;
}

// Guarda uma mensagem para mostrar na próxima página ('ok' = sucesso, 'erro' = erro)
function avisar($texto, $tipo = 'ok') { $_SESSION['aviso'] = [$texto, $tipo]; }

// Manda o navegador para outra página e para o código aqui
function redirecionar($url) { header('Location: ' . $url); exit; }

/* ---------------------------------------------------------------------
   9. Segurança: CSRF, login e perfil
   --------------------------------------------------------------------- */

// Proteção contra envio de formulário por outro site (CSRF):
// cada formulário leva um código secreto da sessão num campo escondido...
function csrf_campo() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

// ...e, ao receber o formulário, o código precisa ser o mesmo.
// Se não for, volta para a mesma página com aviso de erro.
function checar_csrf() {
    if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        avisar('O formulário expirou. Tente novamente.', 'erro');
        redirecionar($_SERVER['REQUEST_URI']);
    }
}

// Exige login, aplica o logoff por inatividade e confere o perfil.
// Toda página interna chama esta função logo no começo.
function exigir_perfil(array $perfis) {
    // Não está logado: vai para o login
    if (empty($_SESSION['usuario'])) redirecionar('index.php');

    // Ficou parado mais que TEMPO_INATIVIDADE: encerra a sessão (NF007)
    if (time() - ($_SESSION['ultima_acao'] ?? 0) > TEMPO_INATIVIDADE) {
        session_unset();
        redirecionar('index.php?expirou=1');
    }
    $_SESSION['ultima_acao'] = time();

    // Perfil sem permissão: mostra a página "Acesso negado" e para aqui
    if (!in_array($_SESSION['usuario']['perfil'], $perfis)) {
        global $MENU;   // o topo.php usa $MENU para montar o menu
        $titulo = 'Acesso negado';
        http_response_code(403);
        require __DIR__ . '/topo.php';
        echo '<div class="aviso erro">Acesso negado: seu perfil não tem permissão para esta funcionalidade.</div>';
        require __DIR__ . '/rodape.php';
        exit;
    }

    // Tudo certo: aproveita para fazer o backup automático, se já for a hora
    backup_automatico();
}

/* ---------------------------------------------------------------------
   10. Backup (NF003)
   --------------------------------------------------------------------- */

// Hora (timestamp) do último backup, ou 0 se ainda não houve nenhum
function hora_ultimo_backup() {
    return is_file(ARQUIVO_ULTIMO_BACKUP) ? (int)file_get_contents(ARQUIVO_ULTIMO_BACKUP) : 0;
}

// Gera o arquivo backups/AAAA-MM-DD_HH-MM-SS/sga.sql com todas as tabelas.
// Sem $forcar, só faz o backup se já passou INTERVALO_BACKUP desde o último.
// Devolve a pasta criada, ou null se não fez o backup.
function backup_automatico($forcar = false) {
    global $pdo;
    if (!$forcar && time() - hora_ultimo_backup() < INTERVALO_BACKUP) return null;

    $pasta = PASTA_BACKUP . '/' . date('Y-m-d_H-i-s');
    if (!is_dir($pasta) && !@mkdir($pasta, 0775, true)) return null;

    $sql = "-- Backup SGA gerado em " . date('d/m/Y H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tabela) {
        // Comando que recria a tabela
        $criar = $pdo->query("SHOW CREATE TABLE `$tabela`")->fetch(PDO::FETCH_NUM);
        $sql .= "DROP TABLE IF EXISTS `$tabela`;\n" . $criar[1] . ";\n\n";

        // Um INSERT para cada linha da tabela
        foreach ($pdo->query("SELECT * FROM `$tabela`", PDO::FETCH_NUM) as $linha) {
            $valores = [];
            foreach ($linha as $valor) {
                $valores[] = $valor === null ? 'NULL' : $pdo->quote($valor);
            }
            $sql .= "INSERT INTO `$tabela` VALUES (" . implode(',', $valores) . ");\n";
        }
        $sql .= "\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    file_put_contents($pasta . '/sga.sql', $sql);
    file_put_contents(ARQUIVO_ULTIMO_BACKUP, time());
    return $pasta;
}
