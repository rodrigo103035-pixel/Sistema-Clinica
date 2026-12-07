==============================================================
  SGA - SISTEMA DE GESTÃO ADMINISTRATIVA
  Hospital Einstein
==============================================================

1. SOBRE O PROJETO
--------------------------------------------------------------
O SGA é o painel administrativo do Hospital Einstein. A equipe
entra com e-mail e senha e cada perfil vê apenas as telas
permitidas para ele:

  Administrador -> Funcionários, Cargos, Riscos, Estado Civil,
                   Estados, Cidades e Backup
  Recepcionista -> Pacientes e Atendimentos
  Enfermeiro    -> Triagem e Histórico do Paciente
  Médico        -> Consultas e Histórico do Paciente

Fluxo do atendimento:
  Recepção abre o atendimento -> "Aguardando triagem"
  Enfermeiro faz a triagem    -> "Aguardando consulta"
  Médico faz a consulta       -> "Finalizado"
A fila do médico é ordenada pelo risco (Emergência primeiro).


2. ESTRUTURA DO PROJETO
--------------------------------------------------------------
trabalho adalberto/
 |-- index.php          -> Tela de login
 |-- checar.php         -> Confere e-mail e senha no banco
 |-- sair.php           -> Logout
 |-- painel.php         -> Página inicial após o login
 |-- funcionarios.php   -> RF001 Cadastro de funcionários
 |-- auxiliares.php     -> RF002-RF006 Cargos, riscos, estado
 |                         civil, estados e cidades (?t=...)
 |-- pacientes.php      -> RF008 Cadastro de pacientes
 |-- atendimentos.php   -> RF009 Abertura de atendimento
 |-- triagem.php        -> RF010 Triagem
 |-- consulta.php       -> RF011 Consulta médica
 |-- historico.php      -> Histórico do paciente
 |-- backup.php         -> NF003 Backup do banco
 |-- inc/
 |    |-- config.php    -> Conexão, sessão, permissões e funções
 |    |-- topo.php      -> Cabeçalho e menu das páginas internas
 |    |-- rodape.php    -> Rodapé das páginas internas
 |-- CSS/
 |    |-- login.css     -> Estilo da tela de login
 |    |-- sistema.css   -> Estilo das páginas internas
 |-- backups/           -> Backups gerados (bloqueado na web)
 |-- sga/
      |-- README.txt    -> Este arquivo
      |-- banco.sql     -> Script de criação do banco de dados


3. REQUISITOS
--------------------------------------------------------------
- XAMPP (ou WAMP/LAMP) com:
    * Apache
    * PHP 7.4 ou superior
    * MySQL / MariaDB
- Navegador atualizado (Chrome, Edge, Firefox)


4. COMO INSTALAR O BANCO DE DADOS
--------------------------------------------------------------
1) Abra o XAMPP e inicie os serviços "Apache" e "MySQL".
2) No navegador, acesse: http://localhost/phpmyadmin
3) Clique em "Importar" (Import).
4) Selecione o arquivo "banco.sql" que está nesta pasta.
5) Clique em "Executar" (Go).
6) Confira se o banco "sga" apareceu na lista à esquerda.

ATENÇÃO: o banco.sql apaga e recria o banco "sga".


5. CONFIGURAÇÃO DA CONEXÃO
--------------------------------------------------------------
Os dados de conexão ficam em inc/config.php:

    Servidor (host): localhost
    Usuário:         root
    Senha:           (em branco no XAMPP)
    Banco:           sga


6. LOGIN E USUÁRIOS
--------------------------------------------------------------
Os usuários do sistema ficam na tabela "funcionario". O login
usa o campo "email" e o campo "senha" (criptografada com
password_hash do PHP e conferida com password_verify).

Na primeira vez que o sistema é aberto com a tabela vazia, é
criado automaticamente o administrador:

    E-mail: admin@gmail.com
    Senha:  admin123

Troque essa senha em "Funcionários" depois do primeiro acesso.
Só funcionários com status "Ativo" conseguem entrar.

Segurança:
- Logoff automático após 5 minutos sem uso (NF007).
- Cada perfil só acessa as suas telas (NF006).
- Formulários protegidos contra envio por outros sites (CSRF).


7. COMO EXECUTAR O SISTEMA
--------------------------------------------------------------
1) Com o Apache e o MySQL ligados, acesse no navegador:
       http://localhost/dashboard/tes2/trabalho adalberto/
2) Entre com o administrador (item 6).
3) Cadastre os funcionários de cada perfil e teste o fluxo:
   recepção -> triagem -> consulta.


8. BACKUP (NF003)
--------------------------------------------------------------
- Automático: a cada 2 horas, no primeiro acesso após esse
  tempo, é criada a pasta backups/AAAA-MM-DD_HH-MM-SS/sga.sql
- Manual: menu "Fazer backup agora" (Administrador).
- Pelo Agendador de Tarefas do Windows:
      C:\xampp\php\php.exe "C:\...\trabalho adalberto\backup.php"


9. POSSÍVEIS PROBLEMAS
--------------------------------------------------------------
- "Erro ao conectar no MySQL":
    MySQL desligado, banco não importado (item 4) ou
    usuário/senha errados (item 5).

- A página abre em branco ou mostra o código PHP:
    O Apache não está ligado, ou o arquivo foi aberto direto
    pelo explorador de arquivos em vez de pelo localhost.

- "Sua sessão expirou":
    Ficou mais de 5 minutos sem usar. Basta entrar de novo.


10. AUTORIA
--------------------------------------------------------------
Trabalho desenvolvido para a disciplina do professor Adalberto.

Aluno(s): ______________________________________________
Turma:    ______________________________________________
Data:     ____/____/________

==============================================================
