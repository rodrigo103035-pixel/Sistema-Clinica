<?php
/* =====================================================================
   Recebe o e-mail e a senha do formulário de login (index.php)
   e confere no banco
   ===================================================================== */
require __DIR__ . '/inc/config.php';

// Volta para a tela de login mostrando a mensagem de erro
function voltar_ao_login($mensagem) {
    $_SESSION['erro_login'] = $mensagem;
    redirecionar('index.php');
}

// Só aceita envio pelo formulário
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirecionar('index.php');
checar_csrf();

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

if ($email === '' || $senha === '') {
    voltar_ao_login('Preencha o e-mail e a senha.');
}

// Busca o funcionário pelo e-mail
$funcionario = consultar('SELECT id, nome, sobrenome, email, senha, status, perfil
                       FROM funcionario WHERE email = ? LIMIT 1', [$email])->fetch();

// Confere a senha criptografada (password_hash / password_verify)
if (!$funcionario || !password_verify($senha, $funcionario['senha'])) {
    voltar_ao_login('E-mail ou senha inválidos.');
}

if ($funcionario['status'] !== 'Ativo') {
    voltar_ao_login('Seu usuário está inativo. Procure o administrador.');
}

// "Lembrar de mim": guarda só o e-mail por 30 dias (nunca a senha)
if (!empty($_POST['lembrar'])) {
    setcookie('lembrar_email', $funcionario['email'], time() + 60 * 60 * 24 * 30, '/', '', false, true);
} else {
    setcookie('lembrar_email', '', time() - 3600, '/');   // apaga o cookie
}

// Login OK: cria a sessão (um novo id de sessão, por segurança)
session_regenerate_id(true);
$_SESSION['usuario'] = [
    'id'     => $funcionario['id'],
    'nome'   => $funcionario['nome'] . ' ' . $funcionario['sobrenome'],
    'email'  => $funcionario['email'],
    'perfil' => $funcionario['perfil'],
];
$_SESSION['ultima_acao'] = time();   // usado no logoff por inatividade

redirecionar('painel.php');
