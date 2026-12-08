<?php
// criar_usuarios.exemplo.php: modelo para criar contas iniciais de uma instalação.
// Copie para criar_usuarios.php, troque os logins e senhas, suba ao servidor e abra uma vez no navegador.
// O script se apaga ao terminar. NÃO publique o criar_usuarios.php com senhas reais.
// SPDX-License-Identifier: AGPL-3.0-or-later
declare(strict_types=1);
define('PLANO_SEED', true);
require __DIR__ . '/api.php';
header('Content-Type: text/plain; charset=utf-8');

$users = [
    // 'login' => 'senha',   (a conta admin já é criada sozinha pelo api.php)
];

$p = db();
foreach ($users as $login => $pass) {
    $s = $p->prepare('SELECT id FROM users WHERE email=?');
    $s->execute([$login]);
    if ($s->fetch()) { echo "ja existe: $login (senha mantida)\n"; continue; }
    $p->prepare('INSERT INTO users(email,name,pass,created_at) VALUES(?,?,?,?)')
      ->execute([$login, $login, password_hash($pass, PASSWORD_DEFAULT), time()]);
    echo "criado: $login\n";
}
echo "\nPronto. ";
echo @unlink(__FILE__) ? "Este script foi apagado.\n" : "APAGUE criar_usuarios.php do servidor agora.\n";
