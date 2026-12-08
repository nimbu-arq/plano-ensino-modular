<?php
// redefinir_senha.php: o administrador define uma senha nova para alguém que não consegue entrar
// e não tem e-mail de recuperação cadastrado. Preencha as duas linhas abaixo, envie ao servidor,
// abra uma vez no navegador (ou rode no terminal) e pronto: o script se apaga sozinho.
declare(strict_types=1);
define('PLANO_SEED', true);
require __DIR__ . '/api.php';
header('Content-Type: text/plain; charset=utf-8');

$login = '';        // usuário, ex.: 'admin'
$nova  = '';        // senha nova, com ao menos 8 caracteres

if ($login === '' || strlen($nova) < 8) { echo "Preencha \$login e \$nova (8+ caracteres) neste arquivo antes de rodar.\n"; exit; }
$p = db();
$s = $p->prepare('UPDATE users SET pass=?, pv=pv+1 WHERE email=?');
$s->execute([password_hash($nova, PASSWORD_DEFAULT), strtolower(trim($login))]);
echo $s->rowCount() ? "Senha de $login redefinida. As sessões abertas dessa conta foram encerradas.\n" : "Usuário $login não encontrado.\n";
echo @unlink(__FILE__) ? "Este script foi apagado.\n" : "APAGUE redefinir_senha.php do servidor agora.\n";
