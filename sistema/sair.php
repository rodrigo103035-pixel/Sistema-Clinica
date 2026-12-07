<?php
/* =====================================================================
   Sair do sistema: apaga todos os dados da sessão e volta para o login
   ===================================================================== */
require __DIR__ . '/inc/config.php';

$_SESSION = [];
session_destroy();

redirecionar('index.php?saiu=1');
