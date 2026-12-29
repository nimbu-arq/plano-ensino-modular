<?php
// api.php: back-end do plano de ensino modular (PHP 7.4+ com pdo_sqlite)
// SPDX-License-Identifier: AGPL-3.0-or-later · © Erica Mattos e Diego Fagundes da Silva
declare(strict_types=1);

/* ==========================================================================
   AJUSTES DA INSTALAÇÃO
   Pode mudar os valores entre aspas e os números abaixo. Ao subir uma versão
   nova, copie de volta os valores que você mudou aqui. Passo a passo em
   docs/EDITAR-SEM-PROGRAMAR.md.
   ========================================================================== */
const ALLOW_REGISTER = false;                   // valor inicial do cadastro livre; depois quem é administrador liga e desliga em "minha conta"
const DB_FILE = __DIR__ . '/data/plano.sqlite'; // ideal: um caminho fora da pasta pública
const MAX_BYTES = 4000000;                      // tamanho máximo de um plano salvo, em bytes (4 MB)
const MAX_ARQUIVO_MB = 200;                     // tamanho máximo de um arquivo enviado por arrastar ou anexar, em MB (vai em partes de 1 MB, então não depende do limite do PHP)
const MAIL_FROM = '';                           // remetente dos e-mails de redefinição; vazio = noreply@<domínio>
const RESET_TTL = 3600;                         // validade do link de redefinição de senha, em segundos (1 hora)
const PRIVACY_CONTACT = '';                     // e-mail para pedidos sobre dados pessoais (LGPD), mostrado no aviso de privacidade; vazio = sem contato
const FUSO = 'America/Sao_Paulo';                // fuso horário dos nomes das cópias de segurança e das datas do servidor
// conta de administração criada sozinha quando não existe; a senha inicial é admin e deve ser trocada no primeiro acesso
const ADMIN_LOGIN = 'admin';
const ADMIN_HASH = '$2y$10$MRw239rvd.3XLhkRy2zSVu/JjA1CgZTEdsqgCOX9oeqQm6h9pHHQ2';   // senha inicial da conta admin: adminplano (troque logo depois em "minha conta")
const ADMIN_INICIAL = 'adminplano';   // usada só para avisar que a senha inicial ainda não foi trocada
/* ======================== fim dos ajustes ======================== */
@date_default_timezone_set(FUSO);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

set_exception_handler(function (Throwable $e) {
    error_log('plano api: ' . $e->getMessage());
    http_response_code(500);
    echo '{"error":"server"}';
});

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
// cada instalação tem o próprio cookie de sessão, preso à própria pasta: duas instalações no mesmo domínio não se misturam
$cpath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
session_name('plano_' . substr(md5(__DIR__), 0, 10));
session_set_cookie_params(['lifetime' => 2592000, 'path' => $cpath, 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

function out(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function fail(string $e, int $code): void { out(['error' => $e], $code); }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = dirname(DB_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
        file_put_contents($dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pdo->exec('PRAGMA busy_timeout=5000; PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON');
    $pdo->exec('CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, email TEXT UNIQUE NOT NULL, name TEXT, pass TEXT NOT NULL, created_at INTEGER NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS plans(user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE, json TEXT NOT NULL, version INTEGER NOT NULL, updated_at INTEGER NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS attempts(ip TEXT, at INTEGER)');
    // plano único e compartilhado por todas as contas
    $pdo->exec('CREATE TABLE IF NOT EXISTS shared(id INTEGER PRIMARY KEY CHECK(id=1), json TEXT NOT NULL, version INTEGER NOT NULL, updated_at INTEGER NOT NULL, updated_by TEXT)');
    // aproveita o plano mais recente das versões anteriores (um plano por conta)
    $pdo->exec("INSERT OR IGNORE INTO shared(id,json,version,updated_at,updated_by) SELECT 1, json, version, updated_at, '' FROM plans ORDER BY updated_at DESC LIMIT 1");
    // vários planos (uma disciplina num semestre cada); o plano compartilhado antigo vira o plano 1
    $pdo->exec('CREATE TABLE IF NOT EXISTS docs(id INTEGER PRIMARY KEY AUTOINCREMENT, json TEXT NOT NULL, version INTEGER NOT NULL, label TEXT NOT NULL DEFAULT \'\', updated_at INTEGER NOT NULL, updated_by TEXT)');
    $pdo->exec("INSERT INTO docs(id,json,version,label,updated_at,updated_by) SELECT 1, json, version, '', updated_at, updated_by FROM shared WHERE id=1 AND NOT EXISTS(SELECT 1 FROM docs)");
    // base comum de referências: dados bibliográficos únicos para todos os planos
    // coleções de blocos da instalação: itens são {d: id do plano, n: id do bloco}
    $pdo->exec('CREATE TABLE IF NOT EXISTS cols(id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, descr TEXT NOT NULL DEFAULT \'\', color TEXT NOT NULL DEFAULT \'#e63b27\', items TEXT NOT NULL DEFAULT \'[]\', by_id INTEGER, by_name TEXT, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL, shared INTEGER NOT NULL DEFAULT 0)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS refbase(id TEXT PRIMARY KEY, json TEXT NOT NULL, updated_at INTEGER NOT NULL, updated_by TEXT)');
    // conta: dados básicos, versão da senha (encerra sessões antigas) e links de redefinição
    $cols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    foreach (['mail' => 'TEXT', 'inst' => 'TEXT', 'role' => 'TEXT', 'affs' => 'TEXT', 'pv' => 'INTEGER NOT NULL DEFAULT 0', 'adm' => 'INTEGER NOT NULL DEFAULT 0', 'teach' => 'INTEGER NOT NULL DEFAULT 0'] as $c => $t)
        if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE users ADD COLUMN $c $t");
    $pdo->exec('CREATE TABLE IF NOT EXISTS resets(h TEXT PRIMARY KEY, uid INTEGER NOT NULL, exp INTEGER NOT NULL)');
    $ac = array_column($pdo->query('PRAGMA table_info(aval_r)')->fetchAll(), 'name');
    if ($ac && !in_array('ign', $ac, true)) $pdo->exec('ALTER TABLE aval_r ADD COLUMN ign INTEGER NOT NULL DEFAULT 0');   // resposta marcada como "não considerar"
    // lixeira de planos e histórico de versões
    $cc = array_column($pdo->query('PRAGMA table_info(cols)')->fetchAll(), 'name');
    if ($cc && !in_array('shared', $cc, true)) $pdo->exec('ALTER TABLE cols ADD COLUMN shared INTEGER NOT NULL DEFAULT 0');
    $dc = array_column($pdo->query('PRAGMA table_info(docs)')->fetchAll(), 'name');
    if (!in_array('deleted_at', $dc, true)) { $pdo->exec('ALTER TABLE docs ADD COLUMN deleted_at INTEGER'); $pdo->exec('ALTER TABLE docs ADD COLUMN deleted_by TEXT'); }
    if (!in_array('ics', $dc, true)) $pdo->exec('ALTER TABLE docs ADD COLUMN ics TEXT');   // agenda do plano em .ics, para assinar no calendário
    $pdo->exec('CREATE TABLE IF NOT EXISTS versions(id INTEGER PRIMARY KEY AUTOINCREMENT, doc_id INTEGER NOT NULL, json TEXT NOT NULL, version INTEGER NOT NULL, saved_at INTEGER NOT NULL, saved_by TEXT, note TEXT)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS versions_doc ON versions(doc_id, saved_at)');
    // ajustes do site, alterados pela administração sem mexer nos arquivos
    $pdo->exec('CREATE TABLE IF NOT EXISTS cfg(k TEXT PRIMARY KEY, v TEXT NOT NULL)');
    // presença: quem está em qual plano agora (uma linha por pessoa; dados efêmeros, sem histórico)
    $pdo->exec('CREATE TABLE IF NOT EXISTS presence(user_id INTEGER PRIMARY KEY, doc_id INTEGER NOT NULL, block TEXT, editing INTEGER NOT NULL DEFAULT 0, at INTEGER NOT NULL)');
    // 4.35 avaliação do semestre: um formulário por plano; respostas anônimas (uma por aparelho); decisões por bloco
    $pdo->exec('CREATE TABLE IF NOT EXISTS aval(doc_id INTEGER PRIMARY KEY, open INTEGER NOT NULL DEFAULT 0, w INTEGER NOT NULL DEFAULT 25, items TEXT NOT NULL DEFAULT \'[]\', intro TEXT NOT NULL DEFAULT \'\', dec TEXT NOT NULL DEFAULT \'{}\', opened_at INTEGER, updated_at INTEGER NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS aval_r(id INTEGER PRIMARY KEY AUTOINCREMENT, doc_id INTEGER NOT NULL, tok TEXT NOT NULL, at INTEGER NOT NULL, ans TEXT NOT NULL, UNIQUE(doc_id, tok))');
    $pdo->exec('CREATE TABLE IF NOT EXISTS files(id TEXT PRIMARY KEY, name TEXT NOT NULL, size INTEGER NOT NULL, by_id INTEGER, at INTEGER NOT NULL)');
    // 4.27: o espaço comum passou de "Oficina" para "Laboratório de criação" (nome e rótulo já gravados nos planos); roda uma vez
    try {
        if (cfg_get($pdo, 'mig_lab', '') !== '1') {
            $sel = $pdo->query("SELECT id, json, label FROM docs WHERE json LIKE '%\"oficina\"%'")->fetchAll();
            foreach ($sel as $r) {
                $j = str_replace(['"nome":"Oficina"', '"apel":"⚒ Oficina"', '"apel":"\u2692 Oficina"'], ['"nome":"Laboratório de criação"', '"apel":"⚒ Laboratório de criação"', '"apel":"\u2692 Laboratório de criação"'], (string)$r['json']);
                $lb = str_replace('Oficina', 'Laboratório de criação', (string)$r['label']);
                if ($j !== (string)$r['json'] || $lb !== (string)$r['label']) $pdo->prepare('UPDATE docs SET json=?, label=? WHERE id=?')->execute([$j, $lb, $r['id']]);
            }
            cfg_set($pdo, 'mig_lab', '1');
        }
    } catch (Throwable $e) { error_log('plano migração lab: ' . $e->getMessage()); }
    // a conta admin é fixa: sempre existe e sempre é administradora
    $s = $pdo->prepare('SELECT id FROM users WHERE email=?');
    $s->execute([ADMIN_LOGIN]);
    if ($s->fetchColumn()) {
        $pdo->prepare('UPDATE users SET adm=1 WHERE email=? AND adm<>1')->execute([ADMIN_LOGIN]);
        // instalações feitas com a senha inicial antiga (admin) passam para a nova (adminplano), se ainda não foi trocada
        $q = $pdo->prepare('SELECT pass FROM users WHERE email=?'); $q->execute([ADMIN_LOGIN]);
        if (password_verify('admin', (string)$q->fetchColumn())) $pdo->prepare('UPDATE users SET pass=? WHERE email=?')->execute([ADMIN_HASH, ADMIN_LOGIN]);
    }
    else $pdo->prepare('INSERT INTO users(email,name,pass,created_at,adm) VALUES(?,?,?,?,1)')->execute([ADMIN_LOGIN, 'Administração', ADMIN_HASH, time()]);
    return $pdo;
}

function need_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fail('method', 405);
    if (!hash_equals($_SESSION['csrf'], (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) fail('csrf', 403);
}
function body(): array {
    if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) fail('bad_request', 400);
    $raw = file_get_contents('php://input', false, null, 0, MAX_BYTES + 1);
    if ($raw === false || strlen($raw) > MAX_BYTES) fail('too_large', 413);
    $j = json_decode($raw, true);
    if (!is_array($j)) fail('bad_json', 400);
    return $j;
}
function uid(): int {
    $u = (int)($_SESSION['uid'] ?? 0);
    if (!$u) fail('unauthorized', 401);
    return $u;
}
function me(PDO $p): ?array {
    if (empty($_SESSION['uid'])) return null;
    $s = $p->prepare('SELECT email, name, pv, adm, teach FROM users WHERE id=?');
    $s->execute([$_SESSION['uid']]);
    $u = $s->fetch();
    // senha trocada em outro lugar: esta sessão deixa de valer
    if (!$u || (int)$u['pv'] !== (int)($_SESSION['pv'] ?? 0)) { unset($_SESSION['uid'], $_SESSION['pv']); return null; }
    return ['id' => (int)$_SESSION['uid'], 'email' => $u['email'], 'name' => $u['name'], 'adm' => (int)$u['adm'] === 1, 'teach' => (int)$u['teach'] === 1];
}
function login_as(PDO $p, int $id): void {
    session_regenerate_id(true);
    $s = $p->prepare('SELECT pv FROM users WHERE id=?');
    $s->execute([$id]);
    $_SESSION['uid'] = $id;
    $_SESSION['pv'] = (int)$s->fetchColumn();
    out(['user' => me($p), 'csrf' => $_SESSION['csrf']]);
}
function admin(PDO $p): int {
    $u = uid();
    $m = me($p);
    if (!$m) fail('unauthorized', 401);
    if (!$m['adm']) fail('forbidden', 403);
    return $u;
}
function reg_open(PDO $p): bool {
    $s = $p->prepare('SELECT v FROM cfg WHERE k=?');
    $s->execute(['register']);
    $v = $s->fetchColumn();
    return $v === false ? ALLOW_REGISTER : $v === '1';
}
function is_root(PDO $p, int $id): bool {
    $s = $p->prepare('SELECT email FROM users WHERE id=?');
    $s->execute([$id]);
    return $s->fetchColumn() === ADMIN_LOGIN;
}
function admins(PDO $p): int { return (int)$p->query('SELECT COUNT(*) FROM users WHERE adm=1')->fetchColumn(); }
function lc(string $v): string { $v = trim($v); return function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v); }
function cut(string $v, int $n): string { return (string)preg_replace('/^(.{0,' . $n . '}).*$/us', '$1', trim($v)); }
function throttle(PDO $p, int $max): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $p->exec('DELETE FROM attempts WHERE at < ' . (time() - 900));
    $s = $p->prepare('SELECT COUNT(*) FROM attempts WHERE ip=?');
    $s->execute([$ip]);
    if ((int)$s->fetchColumn() >= $max) fail('too_many', 429);
    return $ip;
}
function new_pass(string $pw): string {
    if (strlen($pw) < 8) fail('password_short', 422);
    if (strlen($pw) > 200) fail('password_long', 422);
    return password_hash($pw, PASSWORD_DEFAULT);
}
function send_reset(string $to, string $login, string $link): bool {
    $host = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $from = MAIL_FROM !== '' ? MAIL_FROM : 'noreply@' . preg_replace('/:\d+$/', '', $host);
    $subj = '=?UTF-8?B?' . base64_encode('Plano de ensino modular: redefinir senha') . '?=';
    $txt = "Olá,\n\nRecebemos um pedido para redefinir a senha do usuário \"$login\" no Plano de ensino modular.\n\n"
         . "Para criar uma senha nova, abra o link abaixo (vale por " . (int)(RESET_TTL / 60) . " minutos e só pode ser usado uma vez):\n\n$link\n\n"
         . "Se você não pediu, ignore este e-mail: sua senha continua a mesma.\n";
    $log = getenv('PLANO_MAIL_LOG');
    if ($log) { file_put_contents($log, "To: $to\n$txt\n----\n", FILE_APPEND); return true; }
    return @mail($to, $subj, $txt, "From: $from\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit");
}

if (defined('PLANO_SEED')) return; // usado por criar_usuarios.php

// nome do plano mostrado na lista: apelido ou nome da disciplina, e o período
function plabel(?array $d): string {
    $i = is_array($d['info'] ?? null) ? $d['info'] : [];
    $n = trim((string)($i['apel'] ?? '')) ?: trim((string)($i['nome'] ?? '')) ?: 'Sem nome';
    $per = trim((string)($i['per'] ?? ''));
    return (string)preg_replace('/^(.{0,120}).*$/us', '$1', $n . ($per !== '' ? ' · ' . $per : ''));
}
// plano pedido em ?p=; se não existir, o primeiro plano
function pid(PDO $p, bool $anon = false): int {
    $id = (int)($_GET['p'] ?? 0);
    if ($id > 0) {
        $s = $p->prepare('SELECT json FROM docs WHERE id=? AND deleted_at IS NULL');
        $s->execute([$id]);
        $j = $s->fetchColumn();
        if ($j !== false && !($anon && is_of((string)$j))) return $id;
    }
    // sem login, a Oficina fica de fora: vai para o primeiro plano que não seja ela
    foreach ($p->query('SELECT id, json FROM docs WHERE deleted_at IS NULL ORDER BY id')->fetchAll() as $r)
        if (!$anon || !is_of((string)$r['json'])) return (int)$r['id'];
    return 0;
}
// fica fora para quem não entrou: a Oficina (espaço comum de blocos) e as disciplinas marcadas como ocultas (info.priv)
function is_of(string $json): bool {
    $d = json_decode($json, true);
    return !empty($d['info']['oficina']) || !empty($d['info']['priv']);
}
// guarda a versão anterior de um plano: no máximo uma a cada 30 min; depois de 2 dias, uma por dia; some após 120 dias
function snap(PDO $p, int $id, string $json, int $ver, string $by, string $note = '', bool $force = false, int $at = 0): void {
    $s = $p->prepare('SELECT MAX(saved_at) FROM versions WHERE doc_id=?');
    $s->execute([$id]);
    $last = (int)$s->fetchColumn();
    if (!$force && $last > time() - 1800) return;
    $p->prepare('INSERT INTO versions(doc_id,json,version,saved_at,saved_by,note) VALUES(?,?,?,?,?,?)')->execute([$id, $json, $ver, $at ?: time(), $by, $note]);
    $p->prepare("DELETE FROM versions WHERE doc_id=? AND saved_at < ? AND id NOT IN (SELECT MAX(id) FROM versions WHERE doc_id=? GROUP BY date(saved_at,'unixepoch','localtime'))")->execute([$id, time() - 172800, $id]);
    $p->prepare('DELETE FROM versions WHERE saved_at < ?')->execute([time() - 120 * 86400]);
}
function vinfo(string $json): array {
    $d = json_decode($json, true);
    $n = is_array($d['nodes'] ?? null) ? count(array_filter($d['nodes'], fn($x) => is_array($x) && ($x['on'] ?? true) !== false)) : 0;
    return ['label' => plabel(is_array($d) ? $d : null), 'blocks' => $n, 'refs' => is_array($d['refs'] ?? null) ? count($d['refs']) : 0];
}
function valid_state(): string {
    $b = body();
    $st = $b['state'] ?? null;
    if (!is_string($st) || strlen($st) > MAX_BYTES) fail('bad_state', 422);
    $d = json_decode($st, true);
    if (!is_array($d) || !isset($d['nodes'], $d['edges']) || !is_array($d['nodes']) || !is_array($d['edges'])) fail('bad_state', 422);
    $GLOBALS['BODY'] = $b;
    $GLOBALS['STATE'] = $d;
    return $st;
}
// visitantes sem login não recebem mídias e anexos marcados como "só quem está logado"

// ===== quem pode editar um plano: todas as contas, só professores vinculados ou só a administração =====
function edit_mode(string $json): string {
    $d = json_decode($json, true);
    $m = is_array($d) && isset($d['info']) && is_array($d['info']) ? (string)($d['info']['edit'] ?? '') : '';
    return $m === 'prof' || $m === 'lock' ? $m : 'all';
}
function edit_pu(string $json): array {
    $d = json_decode($json, true);
    $o = [];
    if (is_array($d) && isset($d['info']['pu']) && is_array($d['info']['pu'])) foreach ($d['info']['pu'] as $x) if (is_array($x) && isset($x['u'])) $o[] = (int)$x['u'];
    return $o;
}
function can_edit(PDO $p, string $json): bool {
    $m = me($p);
    if (!$m) return false;
    if (!empty($m['adm'])) return true;
    $mode = edit_mode($json);
    if ($mode === 'all') return true;
    if ($mode === 'lock') return false;
    return in_array((int)$m['id'], edit_pu($json), true);
}
// ===== arquivos enviados (arrastar para a rede e anexos) =====
const ARQ_DIR = __DIR__ . '/data/arquivos';
const ARQ_CH = 1000000;   // tamanho de cada parte enviada pelo navegador (abaixo de 1 MB, o limite padrão do nginx)
const ARQ_INLINE = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
    'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4', 'txt' => 'text/plain; charset=utf-8'];
function arq_name(string $n): string {
    $n = basename(str_replace('\\', '/', $n));
    $n = preg_replace('~[\x00-\x1f\x7f"<>|?*]~u', '', $n) ?? '';
    $n = trim($n);
    if ($n === '' || $n[0] === '.') $n = 'arquivo' . $n;
    return mb_substr($n, 0, 150);
}
function arq_path(string $id): string { return ARQ_DIR . '/' . $id; }
function arq_ref(PDO $p, string $id): bool {   // algum plano, versão, coleção ou referência ainda usa este arquivo?
    $q = '%' . $id . '%';
    foreach ([['docs', 'json'], ['versions', 'json'], ['shared', 'json'], ['refbase', 'json'], ['cols', 'items'], ['plans', 'json']] as [$t, $c]) {
        try { $s = $p->prepare("SELECT 1 FROM $t WHERE $c LIKE ? LIMIT 1"); $s->execute([$q]); if ($s->fetchColumn()) return true; } catch (Throwable $e) {}
    }
    return false;
}
// ===== federação: troca de blocos entre instalações =====
function cfg_get(PDO $p, string $k, string $def = ''): string {
    $s = $p->prepare('SELECT v FROM cfg WHERE k=?'); $s->execute([$k]); $v = $s->fetchColumn();
    return $v === false ? $def : (string)$v;
}
function cfg_set(PDO $p, string $k, string $v): void {
    $p->prepare('INSERT INTO cfg(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v')->execute([$k, $v]);
}
function self_base(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/';
}
const FED_LICS = ['by', 'by-sa', 'by-nc', 'by-nc-sa', 'cc0'];
function fed_count($f): int { $n = 0; foreach ((is_array($f) ? ($f['nodes'] ?? []) : []) as $x) if (empty($x['su']) && ($x['type'] ?? '') !== 'ref') $n++; return $n; }
// parceira com blocos: cópia vale 10 minutos; desligada ou vazia: só 1 minuto, para aparecer logo quando ela ligar
function fed_ttl($f): int { return is_array($f) && ($f['on'] ?? true) !== false && fed_count($f) > 0 ? 600 : 60; }
function fed_partners(PDO $p): array { $l = json_decode(cfg_get($p, 'fed_partners', '[]'), true); return is_array($l) ? $l : []; }
function fed_url(string $u): string {
    $u = trim($u);
    if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    if (stripos($u, 'api.php') === false) $u = rtrim(preg_replace('~[?#].*$~', '', $u), '/') . '/api.php';
    $u = preg_replace('~\?.*$~', '', $u);
    return $u . '?a=feed';
}
// pede um endereço de outra instalação (GET, ou POST com JSON) e devolve a resposta em JSON
function fed_get(string $url, ?array $post = null): ?array {
    if (!preg_match('~^https?://~i', $url)) return null;
    $h = ['timeout' => 8, 'header' => "Accept: application/json\r\nUser-Agent: plano-ensino-modular\r\n", 'ignore_errors' => true];
    if ($post !== null) { $h['method'] = 'POST'; $h['header'] .= "Content-Type: application/json\r\n"; $h['content'] = json_encode($post, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    $raw = @file_get_contents($url, false, stream_context_create(['http' => $h, 'ssl' => ['verify_peer' => true]]), 0, 6000000);
    if ($raw === false) return null;
    $d = json_decode($raw, true);
    return is_array($d) ? $d : null;
}
// o feed de uma parceira; $k é a chave que ela nos deu ao aceitar o pedido de seguir
function fed_fetch(string $url, string $k = ''): ?array {
    $d = fed_get($url . ($k !== '' ? '&k=' . rawurlencode($k) : ''));
    return is_array($d) && ($d['fmt'] ?? '') === 'pem-feed' ? $d : null;
}
// ===== pedidos de seguir =====
// Quem quer seguir (A) cria uma chave secreta e manda um pedido para quem será seguida (B).
// B confere com A que o pedido saiu mesmo de lá (fed_check) e o guarda como "aguardando".
// Quem administra B aceita, recusa, bloqueia ou exclui. B só entrega os blocos a quem tem a chave e foi aceita.
function fed_base(string $u): string { return preg_replace('~api\.php.*$~', '', fed_url($u)); }
function fed_same(string $a, string $b): bool { return preg_replace('~^https?://~i', '', fed_url($a)) === preg_replace('~^https?://~i', '', fed_url($b)); }
function fed_in(PDO $p): array { $l = json_decode(cfg_get($p, 'fed_in', '[]'), true); return is_array($l) ? $l : []; }
function fed_in_set(PDO $p, array $l): void { cfg_set($p, 'fed_in', json_encode(array_values($l), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
function fed_partners_set(PDO $p, array $l): void { cfg_set($p, 'fed_partners', json_encode(array_values(array_slice($l, 0, 30)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
// situação de cada parceira vista daqui: ok (aceitou), pend (aguardando), no (recusou ou removeu), old (seguida antes da 2.99, sem chave)
function fed_acc(array $x): string { return empty($x['k']) ? 'old' : (string)($x['st'] ?? 'pend'); }
// manda o pedido de seguir; devolve '' se deu certo ou o código do erro
function fed_ask(PDO $p, string $u): string {
    $k = bin2hex(random_bytes(24));
    $l = fed_partners($p); $i = null; foreach ($l as $j => $x) if (fed_same($x['u'] ?? '', $u)) $i = $j;
    if ($i === null) return 'not_found';
    $l[$i]['k'] = $k; $l[$i]['st'] = 'pend'; $l[$i]['chk'] = time(); fed_partners_set($p, $l);   // guardada antes, para a outra conferir
    $r = fed_get(fed_base($u) . 'api.php?a=fed_req', ['from' => self_base(), 'name' => cfg_get($p, 'fed_name', $_SERVER['HTTP_HOST'] ?? ''), 'k' => $k]);
    if (!$r) return 'fed_unreachable';
    if (($r['error'] ?? '') === 'not_found') return 'fed_old';
    if (!empty($r['error'])) return (string)$r['error'];
    return '';
}
// confere as parceiras que estão aguardando: se a outra já aceitou, o feed passa a vir completo
function fed_refresh(PDO $p, int $max = 4): void {
    $l = fed_partners($p); $ch = false;
    foreach ($l as $j => $x) {
        if ($max <= 0) break;
        if (fed_acc($x) !== 'pend' || time() - (int)($x['chk'] ?? 0) < 30) continue;
        $max--; $f = fed_fetch($x['u'], (string)$x['k']); $l[$j]['chk'] = time(); $ch = true;
        if (!$f) continue;
        $l[$j]['st'] = empty($f['locked']) ? 'ok' : (($f['st'] ?? '') === 'pend' ? 'pend' : 'no');
        if (!empty($f['inst']['name'])) $l[$j]['n'] = cut((string)$f['inst']['name'], 80);
        if ($l[$j]['st'] === 'ok') cfg_set($p, 'fedc:' . md5($x['u']), json_encode(['at' => time(), 'feed' => $f], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    if ($ch) fed_partners_set($p, $l);
}
// blocos que esta instalação oferece: os marcados para o intercâmbio em qualquer plano e os da Oficina "na biblioteca",
// com suas etapas e referências, sem dados de pessoas; a licença de cada bloco é a do seu plano (ou a padrão da instalação)
function fed_feed(PDO $p): array {
    $name = cfg_get($p, 'fed_name', $_SERVER['HTTP_HOST'] ?? 'instalação');
    $lic = cfg_get($p, 'fed_lic', 'by-sa');
    $base = ['fmt' => 'pem-feed', 'v' => 2, 'inst' => ['name' => $name, 'url' => self_base(), 'lic' => $lic], 'at' => time()];
    $empty = ['nodes' => [], 'edges' => [], 'refs' => [], 'mods' => [], 'tags' => []];
    if (cfg_get($p, 'fed_on', '0') !== '1' || !in_array($lic, FED_LICS, true)) return $base + ['on' => false] + $empty;
    $nodes = []; $edges = []; $refs = []; $mods = []; $tags = []; $top = [];
    foreach ($p->query('SELECT id, json FROM docs WHERE deleted_at IS NULL ORDER BY id')->fetchAll() as $row) {
        $d = json_decode((string)$row['json'], true);
        if (!is_array($d)) continue;
        $of = !empty($d['info']['oficina']);
        $pl = (string)($d['info']['lic'] ?? '');
        if ($pl === 'res') continue;                              // todos os direitos reservados: nada sai
        $bl = in_array($pl, FED_LICS, true) ? $pl : $lic;
        $plan = trim((string)($d['info']['apel'] ?? $d['info']['nome'] ?? '')) . (!empty($d['info']['per']) ? ' · ' . $d['info']['per'] : '');
        $pre = 'd' . $row['id'] . ':';
        $all = []; foreach (($d['nodes'] ?? []) as $n) if (is_array($n) && isset($n['id'])) $all[$n['id']] = $n;
        $keep = [];
        foreach ($all as $id => $n) if (empty($n['su']) && ((int)($n['fx'] ?? 0) === 1 || ($of && ($n['ofs'] ?? '') === 'p'))) $keep[$id] = 1;
        if (!$keep) continue;
        do { $more = false; foreach ($all as $id => $n) if (!isset($keep[$id]) && !empty($n['su']) && isset($keep[$n['su']])) { $keep[$id] = 1; $more = true; } } while ($more);
        $seed = $keep; foreach (($d['edges'] ?? []) as $e) { $f = $e['from'] ?? ''; $t = $e['to'] ?? ''; if (isset($seed[$t]) && isset($all[$f]) && ($all[$f]['type'] ?? '') === 'ref') $keep[$f] = 1; if (isset($seed[$f]) && isset($all[$t]) && ($all[$t]['type'] ?? '') === 'ref') $keep[$t] = 1; }
        foreach ($keep as $id => $_) {
            $n = $all[$id];
            if (($n['type'] ?? '') === 'midia' && ($n['pub'] ?? true) === false) continue;
            foreach (['rv', 'ev', 'np', 'resp', 'conv', 'or', 'gx', 'gm', 'x0', 'y0', 'aulas', 'ofs', 'fx'] as $k) unset($n[$k]);
            if (isset($n['anx']) && is_array($n['anx'])) $n['anx'] = array_values(array_filter($n['anx'], fn($a) => is_array($a) && empty($a['priv'])));
            $n['id'] = $pre . $id;
            if (!empty($n['su'])) $n['su'] = $pre . $n['su'];
            if (!empty($n['refId'])) { foreach (($d['refs'] ?? []) as $r) if (($r['id'] ?? '') === $n['refId']) { $r['id'] = $pre . $r['id']; $refs[] = $r; } $n['refId'] = $pre . $n['refId']; }
            $n['lic'] = $bl; $n['src'] = $of ? 'Laboratório de criação' : $plan;
            $nodes[] = $n;
            if (empty($n['su'])) $top[$n['id']] = 1;
            if (!empty($n['mod'])) $mods[$n['mod']] = 1;
        }
        foreach (($d['edges'] ?? []) as $e) if (isset($keep[$e['from'] ?? '']) && isset($keep[$e['to'] ?? ''])) $edges[] = ['from' => $pre . $e['from'], 'to' => $pre . $e['to']];
        foreach (($d['info']['tags'] ?? []) as $t) if (is_array($t)) $tags[$t['id'] ?? ''] = $t;
    }
    // coleções marcadas como compartilhadas, só com os blocos que já saem na rede
    $cols = [];
    if ($top) foreach ($p->query('SELECT id, name, descr, color, items FROM cols WHERE shared=1 ORDER BY name COLLATE NOCASE')->fetchAll() as $c) {
        $it = [];
        foreach ((json_decode((string)$c['items'], true) ?: []) as $x) { $k = 'd' . ($x['d'] ?? '') . ':' . ($x['n'] ?? ''); if (isset($top[$k])) $it[] = $k; }
        if ($it) $cols[] = ['id' => (int)$c['id'], 'name' => $c['name'], 'descr' => $c['descr'], 'color' => $c['color'], 'items' => $it];
    }
    return $base + ['on' => true, 'nodes' => $nodes, 'edges' => $edges, 'refs' => $refs, 'mods' => array_keys($mods), 'tags' => array_values($tags), 'cols' => $cols];
}

function strip_private(string $json): string {
    $d = json_decode($json);
    if (!is_object($d) || !isset($d->nodes) || !is_array($d->nodes)) return $json;
    $gone = [];
    $d->nodes = array_values(array_filter($d->nodes, function ($n) use (&$gone) {
        if (is_object($n) && ($n->type ?? '') === 'midia' && ($n->pub ?? true) === false) { $gone[$n->id ?? ''] = 1; return false; }
        return true;
    }));
    if (isset($d->info) && is_object($d->info)) unset($d->info->pu);   // vínculos com contas não saem para quem não entrou
    // registros após a aula são da equipe: não saem para quem não entrou
    foreach ($d->nodes as $n) if (is_object($n)) { unset($n->rv, $n->ev, $n->np); }
    foreach ($d->nodes as $n) if (is_object($n) && isset($n->anx) && is_array($n->anx)) $n->anx = array_values(array_filter($n->anx, fn($a) => !(is_object($a) && !empty($a->priv))));
    if (isset($d->edges) && is_array($d->edges)) $d->edges = array_values(array_filter($d->edges, fn($e) => !(is_object($e) && (isset($gone[$e->from ?? '']) || isset($gone[$e->to ?? ''])))));
    return json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
// ===== cópias de segurança =====
// Uma cópia é o próprio banco SQLite: planos, contas, histórico, lixeira, referências e ajustes da rede.
const BAK_KEEP = 7;          // cópias diárias automáticas guardadas no servidor
const BAK_KEEP_BEFORE = 3;   // cópias "antes da restauração" guardadas
const BAK_NAME = '/^(diaria-\d{4}-\d{2}-\d{2}|antes-da-restauracao-\d{4}-\d{2}-\d{2}-\d{6})\.sqlite$/';
function bak_dir(): string {
    $d = dirname(DB_FILE) . '/copias';
    if (!is_dir($d)) @mkdir($d, 0750, true);
    return $d;
}
// grava uma cópia consistente do banco em $file (VACUUM INTO; se o SQLite for antigo, copia o arquivo)
function bak_snap(PDO $p, string $file): bool {
    $tmp = $file . '.tmp' . bin2hex(random_bytes(3));
    try { $p->exec('VACUUM INTO ' . $p->quote($tmp)); } catch (Throwable $e) {
        try { $p->exec('PRAGMA wal_checkpoint(FULL)'); } catch (Throwable $e2) {}
        if (!@copy(DB_FILE, $tmp)) return false;
    }
    if (!is_file($tmp)) return false;
    return @rename($tmp, $file) || (@copy($tmp, $file) && @unlink($tmp));
}
function bak_prune(string $glob, int $keep): void {
    $l = glob(bak_dir() . '/' . $glob) ?: [];
    rsort($l);
    foreach (array_slice($l, $keep) as $old) @unlink($old);
}
// uma cópia por dia, feita na primeira visita do dia
function bak_auto(PDO $p): void {
    $f = bak_dir() . '/diaria-' . date('Y-m-d') . '.sqlite';
    if (is_file($f)) return;
    if (bak_snap($p, $f)) bak_prune('diaria-*.sqlite', BAK_KEEP);
}
function bak_list(): array {
    $l = [];
    foreach (glob(bak_dir() . '/*.sqlite') ?: [] as $f) {
        $b = basename($f);
        if (!preg_match(BAK_NAME, $b)) continue;
        $l[] = ['f' => $b, 'size' => (int)filesize($f), 'at' => (int)filemtime($f), 'kind' => strpos($b, 'antes') === 0 ? 'antes' : 'diaria'];
    }
    usort($l, fn($x, $y) => $y['at'] <=> $x['at']);
    return $l;
}
// confere se um arquivo é um banco desta ferramenta, íntegro
function bak_valid(string $file): bool {
    if (@file_get_contents($file, false, null, 0, 16) !== "SQLite format 3\0") return false;
    try {
        $q = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $t = $q->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
        $ok = in_array('users', $t, true) && in_array('docs', $t, true) && $q->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
        $q = null;
        return $ok;
    } catch (Throwable $e) { return false; }
}
function bak_clean(string $file): void { foreach (['', '-wal', '-shm', '-journal'] as $x) @unlink($file . $x); }
// troca o banco atual por $src, guardando antes uma cópia do estado atual
function bak_restore(PDO $p, string $src): void {
    $safe = bak_dir() . '/antes-da-restauracao-' . date('Y-m-d-His') . '.sqlite';
    if (!bak_snap($p, $safe)) fail('backup_failed', 500);
    bak_prune('antes-da-restauracao-*.sqlite', BAK_KEEP_BEFORE);
    $tmp = dirname(DB_FILE) . '/restaurar-' . bin2hex(random_bytes(4)) . '.sqlite';
    if (!@copy($src, $tmp)) fail('backup_failed', 500);
    try { $p->exec('PRAGMA wal_checkpoint(TRUNCATE)'); } catch (Throwable $e) {}
    if (!@rename($tmp, DB_FILE)) { $ok = @copy($tmp, DB_FILE); bak_clean($tmp); if (!$ok) fail('backup_failed', 500); }
    @unlink(DB_FILE . '-wal'); @unlink(DB_FILE . '-shm');
}

// ===== pacote completo (banco + arquivos enviados) em .zip, sem depender da extensão zip do PHP =====
function zip_crc(string $path): int { return hexdec(hash_file('crc32b', $path)); }
function zip_send(string $nome, array $it): void {   // $it: [[nome no zip, caminho|null, texto|null]]
    $dt = getdate(); $tm = ($dt['hours'] << 11) | ($dt['minutes'] << 5) | ($dt['seconds'] >> 1); $dd = (($dt['year'] - 1980) << 9) | ($dt['mon'] << 5) | $dt['mday'];
    $meta = []; $total = 0;
    foreach ($it as [$n, $path, $txt]) {
        $sz = $path !== null ? (int)filesize($path) : strlen((string)$txt);
        $crc = $path !== null ? zip_crc($path) : hexdec(hash('crc32b', (string)$txt));
        if ($sz >= 0xFFFFFFFF) fail('too_large', 413);
        $meta[] = [$n, $path, $txt, $sz, $crc]; $total += $sz + 100 + strlen($n) * 2;
    }
    if ($total >= 0xFFFFFFFF) fail('too_large', 413);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    @set_time_limit(0);
    while (ob_get_level()) @ob_end_clean();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nome . '"');
    header('Cache-Control: no-store');
    $cd = ''; $off = 0;
    foreach ($meta as [$n, $path, $txt, $sz, $crc]) {
        $lh = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $tm, $dd, $crc, $sz, $sz, strlen($n), 0) . $n;
        echo $lh;
        if ($path !== null) { $f = fopen($path, 'rb'); while ($f && !feof($f)) { echo fread($f, 1048576); flush(); } if ($f) fclose($f); }
        else echo $txt;
        $cd .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $tm, $dd, $crc, $sz, $sz, strlen($n), 0, 0, 0, 0, 0, $off) . $n;
        $off += strlen($lh) + $sz;
    }
    echo $cd . pack('VvvvvVVv', 0x06054b50, 0, 0, count($meta), count($meta), strlen($cd), $off, 0);
    exit;
}
// depois de restaurar num servidor novo, os links dos arquivos enviados passam a apontar para este endereço
function arq_rebase(): int {
    $n_mud = 0;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/') . '/api.php?a=arq&id=';
    $esc = str_replace('/', '\\/', $base);
    try {
        $q = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        foreach ([['docs', 'id', 'json'], ['versions', 'id', 'json'], ['shared', 'id', 'json'], ['plans', 'user_id', 'json'], ['refbase', 'id', 'json'], ['cols', 'id', 'items']] as [$t, $k, $c]) {
            try { $rows = $q->query("SELECT $k AS k, $c AS v FROM $t WHERE $c LIKE '%a=arq&id=%'")->fetchAll(); } catch (Throwable $e) { continue; }
            $up = $q->prepare("UPDATE $t SET $c=? WHERE $k=?");
            foreach ($rows as $r) {
                $n = preg_replace_callback('~https?://[^"\s\\\\]*?/api\.php\?a=arq&id=~', function () use ($base) { return $base; }, (string)$r['v']);
                $n = preg_replace_callback('~https?:\\\\/\\\\/[^"\s]*?\\\\/api\.php\?a=arq&id=~', function () use ($esc) { return $esc; }, $n);
                if ($n !== null && $n !== $r['v']) { $up->execute([$n, $r['k']]); $n_mud++; }
            }
        }
    } catch (Throwable $e) {}
    return $n_mud;
}
function ini_bytes(string $k): int {
    $v = trim((string)ini_get($k)); $n = (float)$v; $u = strtolower(substr($v, -1));
    return (int)($n * ($u === 'g' ? 1073741824 : ($u === 'm' ? 1048576 : ($u === 'k' ? 1024 : 1))));
}

// ===== coleções de blocos =====
const COL_MAX_ITEMS = 500;
function cols_out(PDO $p): void {
    $u = me($p);
    $rows = $p->query('SELECT id, name, descr, color, items, by_id, by_name, updated_at, shared FROM cols ORDER BY name COLLATE NOCASE')->fetchAll();
    out(['cols' => array_map(fn($r) => [
        'id' => (int)$r['id'], 'name' => $r['name'], 'descr' => $r['descr'], 'color' => $r['color'],
        'items' => json_decode((string)$r['items'], true) ?: [], 'by' => (string)$r['by_name'], 'at' => (int)$r['updated_at'], 'shared' => (int)$r['shared'] === 1,
        'can' => ((int)$r['by_id'] === uid()) || !empty($u['adm']),
    ], $rows)]);
}
// a coleção, se quem pede pode renomear/excluir (quem criou ou quem administra)
function col_get(PDO $p, int $id, bool $own): array {
    $s = $p->prepare('SELECT * FROM cols WHERE id=?'); $s->execute([$id]); $r = $s->fetch();
    if (!$r) fail('not_found', 404);
    if ($own) { $u = me($p); if ((int)$r['by_id'] !== uid() && empty($u['adm'])) fail('forbidden', 403); }
    return $r;
}
function col_color($c): string { return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$c) ? strtolower((string)$c) : '#e63b27'; }
function col_item($x): ?array {
    if (!is_array($x)) return null;
    $d = cut((string)($x['d'] ?? ''), 40); $n = cut((string)($x['n'] ?? ''), 80);
    return ($d === '' || $n === '') ? null : ['d' => $d, 'n' => $n];
}

// ===== avaliação do semestre (4.35) =====
// Um formulário por plano. Quem responde não tem conta: a resposta é anônima e fica ligada só a um código do aparelho.
// Só professores do plano e a administração veem as respostas; nada disso sai na visão pública nem na troca entre instalações.
function av_can(PDO $p, int $doc): bool {
    $m = me($p);
    if (!$m) return false;
    if (!empty($m['adm'])) return true;
    $s = $p->prepare('SELECT json FROM docs WHERE id=? AND deleted_at IS NULL'); $s->execute([$doc]);
    $j = $s->fetchColumn();
    if ($j === false) return false;
    return can_edit($p, (string)$j) || in_array((int)$m['id'], edit_pu((string)$j), true);
}
// plano do formulário para quem pode ser anônimo: só vale se o plano pedido é visível sem login (aberto a todos); senão, fechado
function av_pub_id(PDO $p): int {
    $req = (int)($_GET['p'] ?? 0);
    $id = pid($p, !me($p));
    if (!me($p) && $req > 0 && $id !== $req) return 0;
    return $id;
}
function av_row(PDO $p, int $doc): array {
    $s = $p->prepare('SELECT * FROM aval WHERE doc_id=?'); $s->execute([$doc]);
    $r = $s->fetch();
    if (!$r) return ['open' => 0, 'w' => 25, 'items' => [], 'intro' => '', 'dec' => new stdClass(), 'opened_at' => null];
    return ['open' => (int)$r['open'], 'w' => (int)$r['w'], 'items' => json_decode((string)$r['items'], true) ?: [], 'intro' => (string)$r['intro'],
            'dec' => json_decode((string)$r['dec'], true) ?: new stdClass(), 'opened_at' => $r['opened_at'] === null ? null : (int)$r['opened_at']];
}
function av_items($in): array {
    $o = []; $seen = [];
    if (!is_array($in)) return $o;
    foreach ($in as $x) {
        if (!is_array($x)) continue;
        $k = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($x['k'] ?? '')), 0, 64);
        if ($k === '' || isset($seen[$k])) continue;
        $seen[$k] = 1;
        $o[] = ['k' => $k, 't' => cut((string)($x['t'] ?? ''), 160), 'g' => substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($x['g'] ?? '')), 0, 30), 'gl' => cut((string)($x['gl'] ?? ''), 40), 'comp' => !empty($x['comp'])];
        if (count($o) >= 300) break;
    }
    return $o;
}

// ===== agenda em .ics (assinatura no calendário) =====
// O navegador de quem edita gera o .ics a cada salvamento (ics_put); o calendário de quem assina lê em a=ics.
// Plano aberto a todos: o link dispensa chave. Plano só com login (ou Oficina): o link leva uma chave secreta.
function ics_key(PDO $p, int $id): string {
    $s = cfg_get($p, 'ics_secret', '');
    if ($s === '') { $s = bin2hex(random_bytes(16)); cfg_set($p, 'ics_secret', $s); }
    return substr(hash_hmac('sha256', 'ics:' . $id, $s), 0, 20);
}

function shared_out(PDO $p, bool $pub = false): void {
    $id = pid($p, $pub);
    $s = $p->prepare('SELECT json, version, updated_by FROM docs WHERE id=?');
    $s->execute([$id]);
    $r = $s->fetch();
    http_response_code(200);
    // o JSON salvo é devolvido sem recodificar, para preservar objetos vazios {}
    echo '{"state":' . ($r ? ($pub ? strip_private((string)$r['json']) : $r['json']) : 'null') . ',"version":' . ($r ? (int)$r['version'] : 'null')
       . ',"id":' . ($r ? $id : 'null') . ',"by":' . ($pub ? 'null' : json_encode($r['updated_by'] ?? null, JSON_UNESCAPED_UNICODE)) . '}';
    exit;
}

$p = db();
try { bak_auto($p); } catch (Throwable $e) {}   // cópia diária automática
switch ($_GET['a'] ?? '') {
    case 'me':
        $u = me($p); $weak = false;
        if ($u) { $s = $p->prepare('SELECT email, pass FROM users WHERE id=?'); $s->execute([uid()]); $r = $s->fetch(); $weak = $r && $r['email'] === ADMIN_LOGIN && password_verify(ADMIN_INICIAL, (string)$r['pass']); }
        out(['user' => $u, 'csrf' => $_SESSION['csrf'], 'allowRegister' => reg_open($p), 'site' => cfg_get($p, 'fed_name', ''), 'privacy' => PRIVACY_CONTACT, 'weakAdmin' => $weak, 'fedOn' => $u ? cfg_get($p, 'fed_on', '0') === '1' : false, 'maxFile' => MAX_ARQUIVO_MB * 1048576]
            + ($u && !empty($u['adm']) ? ['fedPend' => count(array_filter(fed_in($p), fn($x) => ($x['st'] ?? '') === 'pend'))] : []));

    case 'register':
        need_post();
        if (!reg_open($p)) fail('closed', 403);
        $b = body();
        $email = strtolower(trim((string)($b['email'] ?? '')));
        $name = preg_replace('/^(.{0,80}).*$/us', '$1', trim((string)($b['name'] ?? '')));
        $pass = (string)($b['pass'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) fail('email_invalid', 422);
        if (strlen($pass) < 8) fail('password_short', 422);
        try {
            $p->prepare('INSERT INTO users(email,name,pass,created_at) VALUES(?,?,?,?)')
              ->execute([$email, $name, password_hash($pass, PASSWORD_DEFAULT), time()]);
        } catch (PDOException $e) { fail('email_taken', 409); }
        login_as($p, (int)$p->lastInsertId());

    case 'login':
        need_post();
        $b = body();
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $p->exec('DELETE FROM attempts WHERE at < ' . (time() - 900));
        $s = $p->prepare('SELECT COUNT(*) FROM attempts WHERE ip=?');
        $s->execute([$ip]);
        if ((int)$s->fetchColumn() >= 10) fail('too_many', 429);
        $s = $p->prepare('SELECT id, pass FROM users WHERE email=?');
        $s->execute([lc((string)($b['email'] ?? ''))]);
        $u = $s->fetch();
        if (!$u || !password_verify((string)($b['pass'] ?? ''), $u['pass'])) {
            $p->prepare('INSERT INTO attempts(ip,at) VALUES(?,?)')->execute([$ip, time()]);
            fail('bad_login', 401);
        }
        $p->prepare('DELETE FROM attempts WHERE ip=?')->execute([$ip]);
        login_as($p, (int)$u['id']);

    case 'profile': // dados da própria conta
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $s = $p->prepare('SELECT email AS login, name, mail, inst, role, adm, teach, affs FROM users WHERE id=?');
        $s->execute([$u]);
        $f = $s->fetch();
        // filiações: lista de {inst, role, site, mail}; contas antigas partem da instituição e função
        $af = json_decode((string)($f['affs'] ?? ''), true);
        if (!is_array($af)) $af = [];
        if (!$af && (trim((string)$f['inst']) !== '' || trim((string)$f['role']) !== '')) $af = [['inst' => (string)$f['inst'], 'role' => (string)$f['role'], 'site' => '', 'mail' => '']];
        $f['affs'] = $af;
        if ((int)$f['adm'] === 1) $f['allowRegister'] = reg_open($p);
        $f['root'] = $f['login'] === ADMIN_LOGIN;
        $f['presHide'] = cfg_get($p, 'nopres_' . $u, '0') === '1';
        out(['profile' => $f]);

    case 'profile_save':
        need_post();
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $b = body();
        $mail = strtolower(trim((string)($b['mail'] ?? '')));
        if ($mail !== '' && (!filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($mail) > 200)) fail('email_invalid', 422);
        $affs = [];
        if (isset($b['affs']) && is_array($b['affs'])) {
            foreach (array_slice($b['affs'], 0, 10) as $k => $a) {
                if (!is_array($a)) continue;
                $r = ['inst' => cut((string)($a['inst'] ?? ''), 120), 'role' => cut((string)($a['role'] ?? ''), 80), 'site' => cut((string)($a['site'] ?? ''), 300), 'mail' => lc(cut((string)($a['mail'] ?? ''), 200))];
                if ($r['site'] !== '' && !preg_match('~^https?://[^\s/$.?#][^\s]*$~i', $r['site'])) out(['error' => 'aff_site', 'i' => $k], 422);
                if ($r['mail'] !== '' && !filter_var($r['mail'], FILTER_VALIDATE_EMAIL)) out(['error' => 'aff_mail', 'i' => $k], 422);
                if (implode('', $r) !== '') $affs[] = $r;
            }
            $inst = $affs[0]['inst'] ?? ''; $role = $affs[0]['role'] ?? '';
        } else { $inst = cut((string)($b['inst'] ?? ''), 120); $role = cut((string)($b['role'] ?? ''), 80); }
        if (array_key_exists('teach', $b)) $p->prepare('UPDATE users SET teach=? WHERE id=?')->execute([!empty($b['teach']) ? 1 : 0, $u]);
        $p->prepare('UPDATE users SET name=?, mail=?, inst=?, role=?, affs=? WHERE id=?')
          ->execute([cut((string)($b['name'] ?? ''), 80), $mail, $inst, $role, json_encode($affs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $u]);
        out(['ok' => true, 'user' => me($p)]);

    case 'passwd': // trocar a senha sabendo a atual
        need_post();
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $ip = throttle($p, 10);
        $b = body();
        $s = $p->prepare('SELECT pass FROM users WHERE id=?');
        $s->execute([$u]);
        if (!password_verify((string)($b['cur'] ?? ''), (string)$s->fetchColumn())) {
            $p->prepare('INSERT INTO attempts(ip,at) VALUES(?,?)')->execute([$ip, time()]);
            fail('bad_current', 401);
        }
        $h = new_pass((string)($b['pass'] ?? ''));
        $p->prepare('UPDATE users SET pass=?, pv=pv+1 WHERE id=?')->execute([$h, $u]);
        $p->prepare('DELETE FROM resets WHERE uid=?')->execute([$u]);
        login_as($p, $u); // continua conectado aqui; as outras sessões saem

    case 'delete_me': // a própria pessoa exclui a conta, confirmando a senha
        need_post();
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $ip = throttle($p, 10);
        $b = body();
        $s = $p->prepare('SELECT pass, adm FROM users WHERE id=?');
        $s->execute([$u]);
        $r = $s->fetch();
        if (!$r || !password_verify((string)($b['pass'] ?? ''), (string)$r['pass'])) {
            $p->prepare('INSERT INTO attempts(ip,at) VALUES(?,?)')->execute([$ip, time()]);
            fail('bad_current', 401);
        }
        if (is_root($p, $u)) fail('protected', 409);
        if ((int)$r['adm'] === 1 && admins($p) <= 1) fail('last_admin', 409);
        $p->prepare('DELETE FROM resets WHERE uid=?')->execute([$u]);
        $p->prepare('DELETE FROM users WHERE id=?')->execute([$u]);
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);

    case 'users': // administração: lista de contas
        admin($p);
        $rows = $p->query('SELECT id, email AS login, name, mail, inst, role, adm, created_at FROM users ORDER BY email')->fetchAll();
        foreach ($rows as &$r) { $r['root'] = $r['login'] === ADMIN_LOGIN; $r['id'] = (int)$r['id']; $r['adm'] = (int)$r['adm'] === 1; $r['created_at'] = (int)$r['created_at']; }
        unset($r);
        out(['users' => $rows, 'me' => (int)$_SESSION['uid']]);

    case 'arq_rebase': // administração: depois de mudar a ferramenta de pasta ou de endereço, ajusta os links dos arquivos enviados
        need_post(); admin($p);
        out(['ok' => true, 'changed' => arq_rebase()]);

    case 'plan_mode': // administração: muda quem pode editar um plano (all, prof ou lock)
        need_post(); admin($p);
        $b = body();
        $id = (int)($b['p'] ?? 0); $mode = (string)($b['mode'] ?? '');
        if (!in_array($mode, ['all', 'prof', 'lock'], true)) fail('bad_request', 400);
        $who = (string)(me($p)['email'] ?? '');
        $p->exec('BEGIN IMMEDIATE');
        $s = $p->prepare('SELECT json, version, updated_at, updated_by FROM docs WHERE id=? AND deleted_at IS NULL'); $s->execute([$id]); $r = $s->fetch();
        if (!$r) { $p->exec('ROLLBACK'); fail('not_found', 404); }
        $d = json_decode((string)$r['json']);
        if (!is_object($d) || !isset($d->info) || !is_object($d->info)) { $p->exec('ROLLBACK'); fail('bad_request', 400); }
        if ($mode === 'prof' && !edit_pu((string)$r['json'])) { $p->exec('ROLLBACK'); fail('no_teachers', 422); }
        if ($mode === 'all') unset($d->info->edit); else $d->info->edit = $mode;
        $st = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        snap($p, $id, (string)$r['json'], (int)$r['version'], (string)$r['updated_by'], '', false, (int)$r['updated_at']);
        $v = (int)$r['version'] + 1;
        $p->prepare('UPDATE docs SET json=?, version=?, updated_at=?, updated_by=? WHERE id=?')->execute([$st, $v, time(), $who, $id]);
        $p->exec('COMMIT');
        out(['ok' => true, 'version' => $v]);

    case 'teachers': // contas que podem ser vinculadas como professoras (administração só se marcou "também leciona")
        uid(); $m = me($p); if (!$m) fail('unauthorized', 401);
        $rows = $p->query('SELECT id, email, name FROM users WHERE adm=0 OR teach=1 ORDER BY name, email')->fetchAll();
        out(['teachers' => array_map(fn($r) => ['id' => (int)$r['id'], 'n' => trim((string)$r['name']) !== '' ? (string)$r['name'] : (string)strstr((string)$r['email'] . '@', '@', true), 'e' => !empty($m['adm']) ? (string)$r['email'] : ''], $rows)]);

    case 'user_create':
        need_post();
        admin($p);
        $b = body();
        // usuário livre (com ou sem e-mail): minúsculas, letras com acento, números, ponto, hífen, sublinhado e @; espaços viram ponto
        $login = lc((string)preg_replace('/\s+/u', '.', trim((string)($b['login'] ?? ''))));
        if (!preg_match('/^[\p{L}\p{N}._@-]{3,60}$/u', $login)) fail('login_invalid', 422);
        $h = new_pass((string)($b['pass'] ?? ''));
        try {
            $mail = (!empty($b['same']) && filter_var($login, FILTER_VALIDATE_EMAIL)) ? $login : '';
            $p->prepare('INSERT INTO users(email,name,pass,created_at,mail) VALUES(?,?,?,?,?)')->execute([$login, cut((string)($b['name'] ?? ''), 80) ?: $login, $h, time(), $mail]);
        } catch (PDOException $e) { fail('login_taken', 409); }
        out(['ok' => true, 'login' => $login, 'mail' => $mail]);

    case 'user_pass': // administração: define senha nova e encerra as sessões da conta
        need_post();
        admin($p);
        $b = body();
        $h = new_pass((string)($b['pass'] ?? ''));
        $id = (int)($b['id'] ?? 0);
        $p->prepare('UPDATE users SET pass=?, pv=pv+1 WHERE id=?')->execute([$h, $id]);
        $p->prepare('DELETE FROM resets WHERE uid=?')->execute([$id]);
        if ($id === (int)$_SESSION['uid']) login_as($p, $id);
        out(['ok' => true]);

    case 'feed': // o que esta instalação compartilha: completo só para seguidoras aceitas (com a chave)
        header('Cache-Control: private, no-store');
        $k = (string)($_GET['k'] ?? ''); $st = 'no';
        if ($k !== '') { $h = hash('sha256', $k); foreach (fed_in($p) as $x) if (hash_equals((string)($x['h'] ?? ''), $h)) { $st = ($x['st'] ?? '') === 'ok' ? 'ok' : (($x['st'] ?? '') === 'pend' ? 'pend' : 'no'); break; } }
        $f = fed_feed($p);
        if ($st !== 'ok') out(['fmt' => $f['fmt'], 'v' => $f['v'], 'inst' => $f['inst'], 'at' => $f['at'], 'on' => $f['on'] ?? true, 'locked' => true, 'st' => $st, 'nodes' => [], 'edges' => [], 'refs' => [], 'mods' => [], 'tags' => []]);
        out($f);

    case 'fed_req': // outra instalação pede para seguir esta (servidor a servidor)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('bad_request', 405);
        $ip = throttle($p, 30); $p->prepare('INSERT INTO attempts(ip,at) VALUES(?,?)')->execute([$ip, time()]);
        $b = body(); $k = (string)($b['k'] ?? ''); $from = fed_base((string)($b['from'] ?? ''));
        if (strlen($k) < 32 || strlen($k) > 128 || !preg_match('~^https?://[^/\s]+~i', $from)) fail('bad_request', 422);
        if (fed_same($from, self_base())) fail('fed_self', 422);
        $c = fed_get($from . 'api.php?a=fed_check&h=' . hash('sha256', $k) . '&to=' . rawurlencode(self_base()));
        if (!$c || empty($c['ok'])) fail('fed_unverified', 422);
        $l = fed_in($p); $i = null; foreach ($l as $j => $x) if (fed_same($x['u'] ?? '', $from)) $i = $j;
        if ($i !== null && ($l[$i]['st'] ?? '') === 'blk') out(['ok' => true, 'st' => 'pend']);   // bloqueada: o pedido some sem aviso
        if ($i === null && count(array_filter($l, fn($x) => ($x['st'] ?? '') === 'pend')) >= 50) fail('too_many', 429);
        $e = ['u' => $from, 'n' => cut((string)($b['name'] ?? ''), 80) ?: $from, 'h' => hash('sha256', $k), 'st' => 'pend', 'at' => time()];
        if ($i === null) $l[] = $e; else $l[$i] = $e;
        fed_in_set($p, array_slice($l, -200));
        out(['ok' => true, 'st' => 'pend']);

    case 'fed_check': // a outra instalação confere se o pedido de seguir saiu mesmo daqui
        $h = (string)($_GET['h'] ?? ''); $to = (string)($_GET['to'] ?? ''); $ok = false;
        foreach (fed_partners($p) as $x) if (!empty($x['k']) && fed_same($x['u'] ?? '', $to) && hash_equals(hash('sha256', (string)$x['k']), $h)) $ok = true;
        out(['ok' => $ok]);

    case 'fed_bye': // uma seguidora deixou de seguir: some da lista daqui
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('bad_request', 405);
        $b = body(); $h = hash('sha256', (string)($b['k'] ?? ''));
        fed_in_set($p, array_filter(fed_in($p), fn($x) => ($x['st'] ?? '') === 'blk' || !hash_equals((string)($x['h'] ?? ''), $h)));
        out(['ok' => true]);

    case 'fed_cfg': // administração: ajustes da federação
        admin($p);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            need_post();
            $b = body();
            if (isset($b['on'])) cfg_set($p, 'fed_on', !empty($b['on']) ? '1' : '0');
            if (isset($b['name'])) cfg_set($p, 'fed_name', cut((string)$b['name'], 80));
            if (isset($b['lic']) && in_array($b['lic'], FED_LICS, true)) cfg_set($p, 'fed_lic', $b['lic']);
            if (isset($b['add']) || isset($b['ask'])) {   // pedir para seguir (nova parceira ou pedir de novo)
                $u = fed_url((string)($b['add'] ?? $b['ask']));
                $f = fed_fetch($u);
                if (!$f) fail('fed_unreachable', 422);
                if (fed_same((string)($f['inst']['url'] ?? ''), self_base())) fail('fed_self', 422);
                $l = fed_partners($p); $old = null; foreach ($l as $j => $x) if (fed_same($x['u'] ?? '', $u)) $old = $j;
                if ($old === null && count($l) >= 30) fail('too_many', 429);
                $e = ['u' => $u, 'n' => cut((string)($f['inst']['name'] ?? $u), 80)];
                if ($old === null) $l[] = $e; else $l[$old] = $e + $l[$old];
                fed_partners_set($p, $l);
                $err = fed_ask($p, $u);
                if ($err !== '') {   // não deu: uma parceira nova sai da lista; uma antiga fica como estava
                    $l = fed_partners($p);
                    if ($old === null) $l = array_filter($l, fn($x) => !fed_same($x['u'] ?? '', $u)); else foreach ($l as $j => $x) if (fed_same($x['u'] ?? '', $u)) $l[$j]['st'] = 'no';
                    fed_partners_set($p, $l);
                    fail($err, 422);
                }
            }
            if (isset($b['del'])) {   // deixar de seguir: avisa a outra, que tira esta da lista de seguidoras
                foreach (fed_partners($p) as $x) if (fed_same($x['u'] ?? '', (string)$b['del']) && !empty($x['k'])) fed_get(fed_base($x['u']) . 'api.php?a=fed_bye', ['k' => $x['k']]);
                fed_partners_set($p, array_filter(fed_partners($p), fn($x) => !fed_same($x['u'] ?? '', (string)$b['del'])));
                cfg_set($p, 'fedc:' . md5(fed_url((string)$b['del'])), '');
            }
            // quem segue esta instalação: aceitar, recusar, bloquear, desbloquear, excluir
            foreach (['acc' => 'ok', 'blk' => 'blk', 'rej' => '', 'rm' => '', 'unblk' => ''] as $act => $to) if (isset($b[$act])) {
                $l = fed_in($p);
                foreach ($l as $j => $x) if (fed_same($x['u'] ?? '', (string)$b[$act])) {
                    if ($to === '') unset($l[$j]); else { $l[$j]['st'] = $to; $l[$j]['at2'] = time(); }
                }
                fed_in_set($p, $l);
            }
        }
        fed_refresh($p);
        $fi = fed_in($p); usort($fi, fn($a, $b) => (($a['st'] ?? '') !== 'pend') <=> (($b['st'] ?? '') !== 'pend') ?: ((int)($b['at'] ?? 0) <=> (int)($a['at'] ?? 0)));
        out(['on' => cfg_get($p, 'fed_on', '0') === '1', 'name' => cfg_get($p, 'fed_name', $_SERVER['HTTP_HOST'] ?? ''), 'lic' => cfg_get($p, 'fed_lic', 'by-sa'),
             'feed' => self_base(), 'count' => fed_count(fed_feed($p)),
             'followers' => array_map(fn($x) => ['u' => $x['u'] ?? '', 'n' => $x['n'] ?? '', 'st' => $x['st'] ?? 'pend', 'at' => (int)($x['at'] ?? 0)], $fi),
             'partners' => array_map(function ($x) use ($p) { $c = json_decode(cfg_get($p, 'fedc:' . md5($x['u'] ?? ''), ''), true); $f = is_array($c) ? ($c['feed'] ?? null) : null; $acc = fed_acc($x);
                 return ['u' => $x['u'] ?? '', 'n' => $x['n'] ?? '', 'acc' => $acc, 'st' => $acc !== 'ok' || !$f || !empty($f['locked']) ? '' : (($f['on'] ?? true) === false ? 'off' : (string)fed_count($f)), 'at' => is_array($c) ? (int)($c['at'] ?? 0) : 0]; }, fed_partners($p))]);

    case 'fed_list': // quem entrou: lista de parceiras (sem os blocos)
        if (!me($p)) fail('unauthorized', 401);
        fed_refresh($p, 3);
        $l = fed_partners($p);   // só as que aceitaram; o índice é o da lista completa
        out(['partners' => array_values(array_filter(array_map(fn($x, $i) => fed_acc($x) === 'ok' ? ['i' => $i, 'n' => $x['n'] ?? $x['u']] : null, $l, array_keys($l))))]);

    case 'fed_pull': // quem entrou: o servidor busca os blocos de uma parceira (o navegador não fala com o outro servidor)
        if (!me($p)) fail('unauthorized', 401);
        $l = fed_partners($p); $i = (int)($_GET['i'] ?? -1);
        if (!isset($l[$i]) || fed_acc($l[$i]) !== 'ok') fail('not_found', 404);
        // cópia local por 10 minutos: a Biblioteca abre rápido e funciona com a parceira fora do ar
        $ck = 'fedc:' . md5($l[$i]['u']);
        $c = json_decode(cfg_get($p, $ck, ''), true);
        if (empty($_GET['f']) && is_array($c) && time() - (int)($c['at'] ?? 0) < fed_ttl($c['feed'] ?? null)) out(['feed' => $c['feed'], 'at' => (int)$c['at'], 'cached' => true]);
        $f = fed_fetch($l[$i]['u'], (string)$l[$i]['k']);
        if ($f && !empty($f['locked'])) { $l[$i]['st'] = ($f['st'] ?? '') === 'pend' ? 'pend' : 'no'; fed_partners_set($p, $l); cfg_set($p, $ck, ''); out(['feed' => $f, 'at' => time()]); }
        if (!$f) { if (is_array($c) && isset($c['feed'])) out(['feed' => $c['feed'], 'at' => (int)$c['at'], 'cached' => true, 'stale' => true]); fail('fed_unreachable', 502); }
        if (!empty($f['inst']['name']) && ($l[$i]['n'] ?? '') !== $f['inst']['name']) { $l[$i]['n'] = cut((string)$f['inst']['name'], 80); fed_partners_set($p, $l); }
        cfg_set($p, $ck, json_encode(['at' => time(), 'feed' => $f], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        out(['feed' => $f, 'at' => time()]);

    case 'cfg_register': // administração: abre ou fecha a criação de contas pela tela de entrada
        need_post();
        admin($p);
        $b = body();
        $on = !empty($b['on']);
        $p->prepare('INSERT INTO cfg(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v')->execute(['register', $on ? '1' : '0']);
        out(['ok' => true, 'allowRegister' => $on]);

    case 'user_adm':
        need_post();
        $me = admin($p);
        $b = body();
        $id = (int)($b['id'] ?? 0);
        $on = !empty($b['adm']);
        if (!$on && is_root($p, $id)) fail('protected', 409);
        if (!$on && admins($p) <= 1) {
            $s = $p->prepare('SELECT adm FROM users WHERE id=?');
            $s->execute([$id]);
            if ((int)$s->fetchColumn() === 1) fail('last_admin', 409);
        }
        $p->prepare('UPDATE users SET adm=? WHERE id=?')->execute([$on ? 1 : 0, $id]);
        out(['ok' => true]);

    case 'user_del':
        need_post();
        $me = admin($p);
        $b = body();
        $id = (int)($b['id'] ?? 0);
        if ($id === $me) fail('self', 409);
        if (is_root($p, $id)) fail('protected', 409);
        $p->prepare('DELETE FROM resets WHERE uid=?')->execute([$id]);
        $p->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        out(['ok' => true]);

    case 'logout_all': // encerra as sessões em outros aparelhos
        need_post();
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $p->prepare('UPDATE users SET pv=pv+1 WHERE id=?')->execute([$u]);
        login_as($p, $u);

    case 'forgot': // pede o link de redefinição; a resposta é sempre a mesma
        need_post();
        $ip = throttle($p, 6);
        $p->prepare('INSERT INTO attempts(ip,at) VALUES(?,?)')->execute([$ip, time()]);
        $b = body();
        $who = lc((string)($b['who'] ?? ''));
        if ($who !== '') {
            $s = $p->prepare("SELECT id, email, mail FROM users WHERE email=? OR (mail<>'' AND mail=?)");
            $s->execute([$who, $who]);
            $https2 = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
            $p->exec('DELETE FROM resets WHERE exp < ' . time());
            foreach ($s->fetchAll() as $u) {
                if (!filter_var((string)$u['mail'], FILTER_VALIDATE_EMAIL)) continue;
                $tok = bin2hex(random_bytes(32));
                $p->prepare('INSERT INTO resets(h,uid,exp) VALUES(?,?,?)')->execute([hash('sha256', $tok), (int)$u['id'], time() + RESET_TTL]);
                $link = ($https2 ? 'https' : 'http') . '://' . preg_replace('/[^a-z0-9.:-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . $dir . '/?reset=' . $tok;
                if (!send_reset((string)$u['mail'], (string)$u['email'], $link)) error_log('plano api: falha ao enviar e-mail de redefinição');
            }
        }
        out(['ok' => true]);

    case 'reset_check':
        $s = $p->prepare('SELECT 1 FROM resets WHERE h=? AND exp>=?');
        $s->execute([hash('sha256', (string)($_GET['t'] ?? '')), time()]);
        out(['valid' => (bool)$s->fetchColumn()]);

    case 'reset': // define a senha nova a partir do link
        need_post();
        $ip = throttle($p, 10);
        $b = body();
        $hsh = hash('sha256', (string)($b['token'] ?? ''));
        $s = $p->prepare('SELECT uid FROM resets WHERE h=? AND exp>=?');
        $s->execute([$hsh, time()]);
        $u = (int)$s->fetchColumn();
        if (!$u) { $p->prepare('INSERT INTO attempts(ip,at) VALUES(?,?)')->execute([$ip, time()]); fail('bad_token', 410); }
        $h = new_pass((string)($b['pass'] ?? ''));
        $p->prepare('UPDATE users SET pass=?, pv=pv+1 WHERE id=?')->execute([$h, $u]);
        $p->prepare('DELETE FROM resets WHERE uid=?')->execute([$u]);
        login_as($p, $u);

    case 'logout':
        need_post();
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);

    case 'load':
        uid();
        shared_out($p);

    case 'public': // leitura sem login
        shared_out($p, !me($p) || !empty($_GET['est']));   // est=1: "ver como estudante" (sempre a versão pública)

    case 'aval_state': // público: só diz se o formulário deste plano está aberto (para o ícone do menu)
        $id = av_pub_id($p);
        $r = $id ? av_row($p, $id) : ['open' => 0];
        out(['open' => (int)$r['open'] === 1 && count($r['items'] ?? []) > 0, 'id' => $id]);

    case 'aval_form': // público: o formulário, se estiver aberto
        $id = av_pub_id($p);
        $r = $id ? av_row($p, $id) : ['open' => 0];
        if ((int)$r['open'] !== 1 || !$r['items']) out(['open' => false]);
        $s = $p->prepare('SELECT label FROM docs WHERE id=?'); $s->execute([$id]);
        out(['open' => true, 'id' => $id, 'label' => (string)$s->fetchColumn(), 'intro' => $r['intro'], 'items' => $r['items']]);

    case 'aval_send': // público: uma resposta por aparelho (reenviar substitui a anterior, enquanto o formulário estiver aberto)
        need_post();
        $id = av_pub_id($p);
        $r = $id ? av_row($p, $id) : ['open' => 0];
        if ((int)$r['open'] !== 1 || !$r['items']) fail('closed', 403);
        $b = body();
        $tok = (string)($b['tok'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $tok)) fail('bad_request', 422);
        $ok = []; foreach ($r['items'] as $it) $ok[$it['k']] = 1;
        $in = is_array($b['ans'] ?? null) ? $b['ans'] : [];
        $ans = [];
        foreach ($in as $k => $a) {
            if (!isset($ok[(string)$k]) || !is_array($a)) continue;
            $v = (int)($a['a'] ?? 0); if ($v < 0 || $v > 5) $v = 0;
            $c = (string)($a['c'] ?? ''); if (!in_array($c, ['l', 'a', 'p'], true)) $c = '';
            $t = cut((string)($a['t'] ?? ''), 400);
            if ($v || $c !== '' || $t !== '') $ans[(string)$k] = ['a' => $v, 'c' => $c, 't' => $t];
        }
        if (!$ans) fail('empty', 422);
        $n = $p->prepare('SELECT COUNT(*) FROM aval_r WHERE doc_id=?'); $n->execute([$id]);
        $ex = $p->prepare('SELECT id FROM aval_r WHERE doc_id=? AND tok=?'); $ex->execute([$id, $tok]);
        $eid = $ex->fetchColumn();
        if ($eid === false && (int)$n->fetchColumn() >= 3000) fail('too_many', 429);
        $js = json_encode($ans, JSON_UNESCAPED_UNICODE);
        if ($eid !== false) $p->prepare('UPDATE aval_r SET ans=?, at=? WHERE id=?')->execute([$js, time(), $eid]);
        else $p->prepare('INSERT INTO aval_r(doc_id,tok,at,ans) VALUES(?,?,?,?)')->execute([$id, $tok, time(), $js]);
        out(['ok' => true, 'replaced' => $eid !== false]);

    case 'aval_get': // professores do plano e administração: configuração, respostas e decisões
        $id = pid($p, false);
        if (!$id || !av_can($p, $id)) fail(me($p) ? 'forbidden' : 'unauthorized', me($p) ? 403 : 401);
        $r = av_row($p, $id);
        $s = $p->prepare('SELECT id, at, ans, ign FROM aval_r WHERE doc_id=? ORDER BY id'); $s->execute([$id]);
        $rs = array_map(fn($x) => ['id' => (int)$x['id'], 'at' => (int)$x['at'], 'ign' => (int)$x['ign'] === 1, 'ans' => json_decode((string)$x['ans'], true) ?: new stdClass()], $s->fetchAll());
        out(['open' => (int)$r['open'] === 1, 'w' => $r['w'], 'items' => $r['items'], 'intro' => $r['intro'], 'dec' => $r['dec'], 'opened_at' => $r['opened_at'], 'rs' => $rs, 'id' => $id]);

    case 'aval_cfg': // professores do plano e administração: itens, peso, texto de abertura e abrir/fechar
        need_post();
        $b = body();
        $id = pid($p, false);
        if (!$id || !av_can($p, $id)) fail('forbidden', 403);
        $r = av_row($p, $id);
        $items = array_key_exists('items', $b) ? av_items($b['items']) : $r['items'];
        $w = array_key_exists('w', $b) ? max(0, min(100, (int)$b['w'])) : $r['w'];
        $intro = array_key_exists('intro', $b) ? cut((string)$b['intro'], 600) : $r['intro'];
        $open = array_key_exists('open', $b) ? (empty($b['open']) ? 0 : 1) : $r['open'];
        if ($open === 1 && !$items) fail('no_items', 422);
        $oa = $open === 1 && (int)$r['open'] !== 1 ? time() : $r['opened_at'];
        $p->prepare('INSERT INTO aval(doc_id,open,w,items,intro,dec,opened_at,updated_at) VALUES(?,?,?,?,?,?,?,?) ON CONFLICT(doc_id) DO UPDATE SET open=excluded.open, w=excluded.w, items=excluded.items, intro=excluded.intro, opened_at=excluded.opened_at, updated_at=excluded.updated_at')
          ->execute([$id, $open, $w, json_encode($items, JSON_UNESCAPED_UNICODE), $intro, json_encode($r['dec'], JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), $oa, time()]);
        out(['ok' => true, 'open' => $open === 1, 'w' => $w, 'items' => $items, 'intro' => $intro]);

    case 'aval_dec': // decisão sobre um bloco: pend (volta à fila), guard, inc ou nao
        need_post();
        $b = body();
        $id = pid($p, false);
        if (!$id || !av_can($p, $id)) fail('forbidden', 403);
        $k = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($b['k'] ?? '')), 0, 64);
        $st = (string)($b['st'] ?? '');
        if ($k === '' || !in_array($st, ['pend', 'guard', 'inc', 'nao'], true)) fail('bad_request', 422);
        $r = av_row($p, $id);
        $d = is_array($r['dec']) ? $r['dec'] : [];
        if ($st === 'pend') unset($d[$k]);
        else $d[$k] = ['st' => $st, 'w' => max(0, min(100, (int)($b['w'] ?? $r['w']))), 'at' => time()];
        $p->prepare('INSERT INTO aval(doc_id,open,w,items,intro,dec,opened_at,updated_at) VALUES(?,?,?,?,?,?,?,?) ON CONFLICT(doc_id) DO UPDATE SET dec=excluded.dec, updated_at=excluded.updated_at')
          ->execute([$id, $r['open'], $r['w'], json_encode($r['items'], JSON_UNESCAPED_UNICODE), $r['intro'], json_encode($d, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), $r['opened_at'], time()]);
        out(['ok' => true, 'dec' => $d ?: new stdClass()]);

    case 'refproxy': // consulta de ISBN/DOI feita pelo servidor, para o navegador não falar com serviços externos
        need_post();
        if (!me($p)) fail('login', 401);
        $b = body();
        $u = (string)($b['url'] ?? '');
        $pu = parse_url($u);
        $ok = ['api.crossref.org', 'doi.org', 'brasilapi.com.br', 'openlibrary.org', 'www.googleapis.com'];
        if (!$pu || ($pu['scheme'] ?? '') !== 'https' || !in_array($pu['host'] ?? '', $ok, true) || isset($pu['port']) || isset($pu['user']) || strlen($u) > 400) fail('host', 400);
        $acc = ($b['accept'] ?? '') === 'application/vnd.citationstyles.csl+json' ? 'application/vnd.citationstyles.csl+json' : 'application/json';
        $rp = array_filter($_SESSION['rp'] ?? [], function ($t) { return $t > time() - 600; });   // 120 consultas por 10 minutos por sessão
        if (count($rp) >= 120) fail('too_many', 429);
        $rp[] = time(); $_SESSION['rp'] = array_values($rp);
        $txt = null; $code = 0;
        if (function_exists('curl_init')) {
            $c = curl_init($u);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_HTTPHEADER => ['Accept: ' . $acc, 'User-Agent: plano-ensino-modular (consulta bibliografica)'], CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS]);
            $txt = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
        } elseif (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'header' => "Accept: $acc\r\nUser-Agent: plano-ensino-modular\r\n"]]);
            $txt = @file_get_contents($u, false, $ctx);
            $code = ($txt !== false && isset($http_response_header[0]) && preg_match('~ (\d{3}) ~', $http_response_header[0], $m)) ? (int)$m[1] : 0;
        }
        $d = ($txt && $code >= 200 && $code < 300 && strlen($txt) < 1500000) ? json_decode($txt, true) : null;
        out(['ok' => $d !== null, 'data' => $d]);

    case 'aval_rign': // marca ou desmarca uma resposta como "não considerar" (testes)
        need_post();
        $b = body();
        $id = pid($p, false);
        if (!$id || !av_can($p, $id)) fail('forbidden', 403);
        $p->prepare('UPDATE aval_r SET ign=? WHERE id=? AND doc_id=?')->execute([!empty($b['ign']) ? 1 : 0, (int)($b['id'] ?? 0), $id]);
        out(['ok' => true]);

    case 'aval_rdel': // apaga uma resposta (abuso ou engano)
        need_post();
        $b = body();
        $id = pid($p, false);
        if (!$id || !av_can($p, $id)) fail('forbidden', 403);
        $p->prepare('DELETE FROM aval_r WHERE id=? AND doc_id=?')->execute([(int)($b['id'] ?? 0), $id]);
        out(['ok' => true]);

    case 'presence': // sinal de presença (a cada ~20 s): grava onde a pessoa está e devolve quem mais está no mesmo plano
        need_post();
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $b = body();
        $doc = pid($p, false);
        $hide = cfg_get($p, 'nopres_' . $u, '0') === '1';
        $now = time();
        if ($hide || $doc <= 0) {
            $p->prepare('DELETE FROM presence WHERE user_id=?')->execute([$u]);
        } else {
            $bl = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($b['bl'] ?? '')), 0, 64);
            $p->prepare('INSERT INTO presence(user_id,doc_id,block,editing,at) VALUES(?,?,?,?,?) ON CONFLICT(user_id) DO UPDATE SET doc_id=excluded.doc_id, block=excluded.block, editing=excluded.editing, at=excluded.at')
              ->execute([$u, $doc, $bl === '' ? null : $bl, !empty($b['ed']) ? 1 : 0, $now]);
        }
        if (mt_rand(1, 50) === 1) $p->prepare('DELETE FROM presence WHERE at<?')->execute([$now - 86400]);
        $s = $p->prepare('SELECT u.id, u.name, u.email, r.block, r.editing FROM presence r JOIN users u ON u.id=r.user_id WHERE r.doc_id=? AND r.user_id<>? AND r.at>=? ORDER BY r.editing DESC, u.name');
        $s->execute([$doc, $u, $now - 70]);
        $o = [];
        foreach ($s->fetchAll() as $r) {
            $n = trim((string)$r['name']) !== '' ? (string)$r['name'] : (string)strstr((string)$r['email'] . '@', '@', true);
            $w = preg_split('/\s+/u', trim($n)) ?: [$n];
            $ini = mb_strtoupper(mb_substr($w[0], 0, 1) . (count($w) > 1 ? mb_substr($w[count($w) - 1], 0, 1) : mb_substr($w[0], 1, 1)));
            $o[] = ['id' => (int)$r['id'], 'n' => $n, 'i' => $ini, 'ed' => (int)$r['editing'] === 1, 'bl' => $r['block']];
        }
        out(['others' => $o]);

    case 'presence_pref': // a pessoa escolhe não aparecer para os outros
        need_post();
        $u = uid();
        if (!me($p)) fail('unauthorized', 401);
        $b = body();
        $h = !empty($b['hide']);
        cfg_set($p, 'nopres_' . $u, $h ? '1' : '0');
        if ($h) $p->prepare('DELETE FROM presence WHERE user_id=?')->execute([$u]);
        out(['hide' => $h]);

    case 'presence_all': // administração: quem está ativo agora (ou esteve na última hora) e em qual plano
        admin($p);
        $now = time();
        $s = $p->prepare('SELECT u.id, u.name, u.email, r.doc_id, r.editing, r.at, d.label, d.json FROM presence r JOIN users u ON u.id=r.user_id LEFT JOIN docs d ON d.id=r.doc_id WHERE r.at>=? ORDER BY r.at DESC');
        $s->execute([$now - 3600]);
        $o = [];
        foreach ($s->fetchAll() as $r) {
            $lb = trim((string)$r['label']);
            if ($lb === '') $lb = plabel(json_decode((string)$r['json'], true));
            $o[] = ['id' => (int)$r['id'], 'doc' => (int)$r['doc_id'], 'lb' => $lb, 'ed' => (int)$r['editing'] === 1, 'age' => $now - (int)$r['at']];
        }
        out(['rows' => $o]);

    case 'version': // consulta leve, usada para saber se alguém alterou o plano
        $s = $p->prepare('SELECT version, updated_by FROM docs WHERE id=?');
        $anon = !me($p);
        $s->execute([pid($p, $anon)]);
        $r = $s->fetch();
        out(['version' => $r ? (int)$r['version'] : null, 'by' => $anon ? null : ($r['updated_by'] ?? null)]);

    case 'list': // lista de planos (pública, como a leitura)
        $rows = $p->query('SELECT id, label, updated_at, json FROM docs WHERE deleted_at IS NULL ORDER BY updated_at DESC')->fetchAll();
        if (!me($p)) $rows = array_values(array_filter($rows, function ($r) { return !is_of((string)$r['json']); }));
        foreach ($rows as &$row) {
            $d = json_decode((string)$row['json'], true);
            $cal = is_array($d['info']['cal'] ?? null) ? $d['info']['cal'] : [];
            $row['ini'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($cal['ini'] ?? '')) ? $cal['ini'] : '';
            $row['priv'] = !empty($d['info']['priv']);
            $row['prof'] = cut((string)($d['info']['prof'] ?? ''), 300);
            $row['edit'] = in_array($d['info']['edit'] ?? '', ['prof', 'lock'], true) ? $d['info']['edit'] : 'all';
            $row['pu'] = [];
            if (me($p) && is_array($d['info']['pu'] ?? null)) foreach ($d['info']['pu'] as $x) if (is_array($x) && isset($x['u'])) $row['pu'][] = (int)$x['u'];
            $row['fim'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($cal['fim'] ?? '')) ? $cal['fim'] : '';
            unset($row['json']);
            if ($row['label'] === '') {
                $s = $p->prepare('SELECT json FROM docs WHERE id=?');
                $s->execute([$row['id']]);
                $row['label'] = plabel(json_decode((string)$s->fetchColumn(), true));
                $p->prepare('UPDATE docs SET label=? WHERE id=?')->execute([$row['label'], $row['id']]);
            }
            $row['id'] = (int)$row['id'];
            $row['updated_at'] = (int)$row['updated_at'];
        }
        unset($row);
        out(['plans' => $rows]);

    case 'refs': // base comum (pública, como a leitura); na primeira vez é montada a partir dos planos
        if ((int)$p->query('SELECT COUNT(*) FROM refbase')->fetchColumn() === 0) {
            $ins = $p->prepare('INSERT OR IGNORE INTO refbase(id,json,updated_at,updated_by) VALUES(?,?,?,?)');
            foreach ($p->query('SELECT json FROM docs ORDER BY updated_at DESC')->fetchAll() as $row) {
                $d = json_decode((string)$row['json'], true);
                foreach ((is_array($d['refs'] ?? null) ? $d['refs'] : []) as $r) {
                    if (!is_array($r) || !is_string($r['id'] ?? null) || $r['id'] === '' || strlen($r['id']) > 80) continue;
                    unset($r['classe'], $r['nota'], $r['fp']);
                    $ins->execute([$r['id'], json_encode($r, JSON_UNESCAPED_UNICODE), time(), '']);
                }
            }
        }
        $js = $p->query('SELECT json FROM refbase')->fetchAll(PDO::FETCH_COLUMN);
        http_response_code(200);
        echo '{"refs":[' . implode(',', $js) . ']}';
        exit;

    case 'refsave':
        need_post();
        uid();
        $b = body();
        $rs = $b['refs'] ?? null;
        if (!is_array($rs) || count($rs) > 1000) fail('bad_refs', 422);
        $who = (string)(me($p)['email'] ?? '');
        $up = $p->prepare('INSERT OR REPLACE INTO refbase(id,json,updated_at,updated_by) VALUES(?,?,?,?)');
        $n = 0;
        $p->exec('BEGIN IMMEDIATE');
        foreach ($rs as $r) {
            if (!is_array($r) || !is_string($r['id'] ?? null) || $r['id'] === '' || strlen($r['id']) > 80) continue;
            unset($r['classe'], $r['nota'], $r['fp']);
            $clean = [];
            foreach ($r as $k => $v) if (is_string($k) && (is_string($v) || is_numeric($v))) $clean[$k] = (string)$v;
            $up->execute([$r['id'], json_encode($clean, JSON_UNESCAPED_UNICODE), time(), $who]);
            $n++;
        }
        $p->exec('COMMIT');
        out(['ok' => true, 'n' => $n]);

    case 'refdel':
        need_post();
        uid();
        $b = body();
        $p->prepare('DELETE FROM refbase WHERE id=?')->execute([(string)($b['id'] ?? '')]);
        out(['ok' => true]);

    case 'create':
        need_post();
        uid();
        $st = valid_state();
        $p->prepare('INSERT INTO docs(json,version,label,updated_at,updated_by) VALUES(?,?,?,?,?)')
          ->execute([$st, 1, plabel($GLOBALS['STATE']), time(), (string)(me($p)['email'] ?? '')]);
        out(['ok' => true, 'id' => (int)$p->lastInsertId(), 'version' => 1]);

    case 'delete':
        need_post();
        uid();
        $b = body();
        $id = (int)($b['p'] ?? 0);
        if ((int)$p->query('SELECT COUNT(*) FROM docs WHERE deleted_at IS NULL')->fetchColumn() <= 1) fail('last', 409);
        { $s = $p->prepare('SELECT json FROM docs WHERE id=?'); $s->execute([$id]); $j = $s->fetchColumn();
          if ($j !== false && edit_mode((string)$j) !== 'all' && empty(me($p)['adm'])) fail('locked', 403); }
        // vai para a lixeira; só a administração apaga de vez
        $p->prepare('UPDATE docs SET deleted_at=?, deleted_by=? WHERE id=? AND deleted_at IS NULL')->execute([time(), (string)(me($p)['email'] ?? ''), $id]);
        out(['ok' => true, 'trash' => true]);

    case 'trash': // administração: planos na lixeira
        admin($p);
        $rows = $p->query('SELECT id, json, deleted_at, deleted_by FROM docs WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll();
        out(['trash' => array_map(fn($r) => ['id' => (int)$r['id'], 'deleted_at' => (int)$r['deleted_at'], 'deleted_by' => $r['deleted_by']] + vinfo((string)$r['json']), $rows)]);

    case 'trash_restore':
        need_post();
        admin($p);
        $b = body();
        $p->prepare('UPDATE docs SET deleted_at=NULL, deleted_by=NULL WHERE id=?')->execute([(int)($b['id'] ?? 0)]);
        out(['ok' => true]);

    case 'trash_purge': // apaga de vez um plano da lixeira (ou todos), com o histórico
        need_post();
        admin($p);
        $b = body();
        $ids = !empty($b['all']) ? $p->query('SELECT id FROM docs WHERE deleted_at IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) : [(int)($b['id'] ?? 0)];
        $p->exec('BEGIN IMMEDIATE');
        foreach ($ids as $i) {
            $p->prepare('DELETE FROM versions WHERE doc_id=?')->execute([(int)$i]);
            $p->prepare('DELETE FROM docs WHERE id=? AND deleted_at IS NOT NULL')->execute([(int)$i]);
            if (!$p->query('SELECT 1 FROM docs WHERE id=' . (int)$i)->fetchColumn()) { $p->prepare('DELETE FROM aval WHERE doc_id=?')->execute([(int)$i]); $p->prepare('DELETE FROM aval_r WHERE doc_id=?')->execute([(int)$i]); }
        }
        $p->exec('COMMIT');
        out(['ok' => true, 'n' => count($ids)]);

    case 'backup': // administração: baixa uma cópia completa agora, ou uma cópia guardada (&f=)
        admin($p);
        $f = (string)($_GET['f'] ?? '');
        if ($f !== '') {
            if (!preg_match(BAK_NAME, $f) || !is_file(bak_dir() . '/' . $f)) fail('not_found', 404);
            $file = bak_dir() . '/' . $f; $name = 'plano-de-ensino-' . $f; $temp = false;
        } else {
            $file = dirname(DB_FILE) . '/baixar-' . bin2hex(random_bytes(4)) . '.sqlite';
            if (!bak_snap($p, $file)) fail('backup_failed', 500);
            $name = 'plano-de-ensino-copia-' . date('Y-m-d-Hi') . '.sqlite'; $temp = true;
        }
        header('Content-Type: application/vnd.sqlite3');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: no-store');
        readfile($file);
        if ($temp) bak_clean($file);
        exit;


    case 'backup_all': { // administração: pacote completo para migrar de servidor (banco + arquivos enviados)
        admin($p);
        $tmp = dirname(DB_FILE) . '/pacote-' . bin2hex(random_bytes(4)) . '.sqlite';
        if (!bak_snap($p, $tmp)) fail('backup_failed', 500);
        $it = []; $idx = [];
        $leia = "PACOTE COMPLETO · Plano de ensino modular\r\nGerado em " . date('d/m/Y H:i') . ".\r\n\r\n"
            . "banco.sqlite  planos, contas (com senhas já embaralhadas), histórico, lixeira, referências, coleções e ajustes da rede.\r\n"
            . "arquivos/     os arquivos enviados pelas pessoas (o nome de cada um está em arquivos/indice.json).\r\n\r\n"
            . "Para levar tudo a um servidor novo:\r\n"
            . "1. Instale a ferramenta no servidor novo (index.html, api.php e o config.js com o seu endereço).\r\n"
            . "2. Entre com a conta admin e abra: minha conta > instalação > cópias de segurança.\r\n"
            . "3. Em \"restaurar de um pacote completo\", escolha este .zip e confirme.\r\n"
            . "Os links dos arquivos são ajustados sozinhos para o endereço novo. O config.js não faz parte do pacote: copie-o à parte.\r\n";
        $it[] = ['LEIA-ME.txt', null, $leia];
        $it[] = ['banco.sqlite', $tmp, null];
        foreach ($p->query('SELECT id,name,size FROM files')->fetchAll() as $r) {
            $path = arq_path((string)$r['id']);
            if (!is_file($path)) continue;
            $it[] = ['arquivos/' . $r['id'], $path, null];
            $idx[] = ['id' => $r['id'], 'name' => $r['name'], 'size' => (int)filesize($path)];
        }
        $it[] = ['arquivos/indice.json', null, json_encode($idx, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];
        register_shutdown_function(function () use ($tmp) { bak_clean($tmp); });
        zip_send('plano-de-ensino-pacote-completo-' . date('Y-m-d-Hi') . '.zip', $it);
    }

    case 'export_me': { // cada pessoa: seu perfil e os planos de que participa
        $u = uid(); $m = me($p);
        $s = $p->prepare('SELECT email,name,mail,inst,role,affs,teach,adm,created_at FROM users WHERE id=?'); $s->execute([$u]); $r = $s->fetch() ?: [];
        $user = ['usuario' => $r['email'] ?? '', 'nome' => $r['name'] ?? '', 'email_de_recuperacao' => $r['mail'] ?? '', 'instituicao' => $r['inst'] ?? '', 'funcao' => $r['role'] ?? '',
                 'filiacoes' => json_decode((string)($r['affs'] ?? ''), true) ?: [], 'leciona' => (int)($r['teach'] ?? 0) === 1, 'administracao' => (int)($r['adm'] ?? 0) === 1, 'conta_criada_em' => (int)($r['created_at'] ?? 0) ? date('c', (int)$r['created_at']) : ''];
        $mail = strtolower((string)($m['email'] ?? '')); $plans = []; $ids = [];
        $vs = $p->prepare('SELECT 1 FROM versions WHERE doc_id=? AND lower(saved_by)=? LIMIT 1');
        foreach ($p->query('SELECT id,label,json,updated_at,updated_by FROM docs WHERE deleted_at IS NULL ORDER BY updated_at DESC')->fetchAll() as $d) {
            $j = json_decode((string)$d['json'], true); $why = '';
            foreach ((is_array($j['info']['pu'] ?? null) ? $j['info']['pu'] : []) as $x) if (is_array($x) && (int)($x['u'] ?? 0) === $u) $why = 'professor vinculado';
            if (!$why && strtolower((string)$d['updated_by']) === $mail) $why = 'editou';
            if (!$why) { $vs->execute([(int)$d['id'], $mail]); if ($vs->fetchColumn()) $why = 'editou'; }
            if (!$why) continue;
            $plans[] = ['id' => (int)$d['id'], 'label' => (string)$d['label'], 'why' => $why, 'updated_at' => (int)$d['updated_at'], 'json' => (string)$d['json']];
            if (preg_match_all('~a=arq&id=([a-f0-9]{32})~', (string)$d['json'], $mm)) foreach ($mm[1] as $i) $ids[$i] = 1;
        }
        $files = []; $fs = $p->prepare('SELECT id,name,size FROM files WHERE id=?');
        foreach (array_keys($ids) as $i) { $fs->execute([$i]); if ($f = $fs->fetch()) $files[] = ['id' => $f['id'], 'name' => $f['name'], 'size' => (int)$f['size']]; }
        $cs = $p->prepare('SELECT name,descr,color,items,created_at FROM cols WHERE by_id=?'); $cs->execute([$u]);
        out(['user' => $user, 'plans' => $plans, 'files' => $files, 'cols' => $cs->fetchAll()]);
    }

    case 'backup_list': // administração: cópias guardadas no servidor
        admin($p);
        $fb = (int)$p->query('SELECT COALESCE(SUM(size),0) FROM files')->fetchColumn();
        out(['copies' => bak_list(), 'pack' => (int)@filesize(DB_FILE) + $fb, 'size' => (int)@filesize(DB_FILE), 'max' => min(array_filter([ini_bytes('post_max_size'), 1 << 30])), 'keep' => BAK_KEEP]);

    case 'restore': // administração: troca tudo pelo conteúdo de uma cópia (guardada no servidor ou enviada)
        need_post();
        admin($p);
        if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === 0) {
            $f = (string)(body()['f'] ?? '');
            if (!preg_match(BAK_NAME, $f) || !is_file(bak_dir() . '/' . $f)) fail('not_found', 404);
            if (!bak_valid(bak_dir() . '/' . $f)) fail('backup_invalid', 422);
            bak_restore($p, bak_dir() . '/' . $f);
        } else {
            $tmp = dirname(DB_FILE) . '/enviado-' . bin2hex(random_bytes(4)) . '.sqlite';
            $in = fopen('php://input', 'rb'); $o = fopen($tmp, 'wb');
            $n = ($in && $o) ? stream_copy_to_stream($in, $o) : 0;
            if ($in) fclose($in); if ($o) fclose($o);
            if (!$n) { bak_clean($tmp); fail('backup_empty', 422); }
            if (!bak_valid($tmp)) { bak_clean($tmp); fail('backup_invalid', 422); }
            bak_restore($p, $tmp);
            bak_clean($tmp);
        }
        arq_rebase();
        // as contas podem ter mudado: todos entram de novo
        $_SESSION = [];
        session_destroy();
        out(['ok' => true]);

    case 'cols': // coleções de blocos da instalação
        if (!me($p)) fail('unauthorized', 401);
        cols_out($p);

    case 'col_save': // cria ou edita (nome, descrição, cor) uma coleção
        need_post();
        $u = me($p); if (!$u) fail('unauthorized', 401);
        $b = body();
        $name = trim(cut((string)($b['name'] ?? ''), 80)); if ($name === '') fail('name_empty', 422);
        $descr = cut((string)($b['descr'] ?? ''), 400); $color = col_color($b['color'] ?? ''); $shared = !empty($b['shared']) ? 1 : 0;
        $id = (int)($b['id'] ?? 0);
        if ($id) {
            col_get($p, $id, true);
            $p->prepare('UPDATE cols SET name=?, descr=?, color=?, shared=?, updated_at=? WHERE id=?')->execute([$name, $descr, $color, $shared, time(), $id]);
        } else {
            $items = array_values(array_filter(array_map('col_item', is_array($b['items'] ?? null) ? $b['items'] : [])));
            $p->prepare('INSERT INTO cols(name, descr, color, items, by_id, by_name, created_at, updated_at, shared) VALUES(?,?,?,?,?,?,?,?,?)')
              ->execute([$name, $descr, $color, json_encode(array_slice($items, 0, COL_MAX_ITEMS), JSON_UNESCAPED_UNICODE), uid(), (string)($u['name'] ?: $u['email']), time(), time(), $shared]);
        }
        cols_out($p);

    case 'col_del': // exclui uma coleção (os blocos continuam nos planos)
        need_post();
        if (!me($p)) fail('unauthorized', 401);
        $id = (int)(body()['id'] ?? 0);
        col_get($p, $id, true);
        $p->prepare('DELETE FROM cols WHERE id=?')->execute([$id]);
        cols_out($p);

    case 'col_items': // põe e tira blocos de uma coleção (qualquer pessoa que entrou)
        need_post();
        if (!me($p)) fail('unauthorized', 401);
        $b = body(); $id = (int)($b['id'] ?? 0);
        $r = col_get($p, $id, false);
        $l = json_decode((string)$r['items'], true) ?: [];
        $key = fn($x) => $x['d'] . '|' . $x['n'];
        $del = array_map($key, array_values(array_filter(array_map('col_item', is_array($b['del'] ?? null) ? $b['del'] : []))));
        $l = array_values(array_filter($l, fn($x) => !in_array($key($x), $del, true)));
        $have = array_map($key, $l);
        foreach (array_filter(array_map('col_item', is_array($b['add'] ?? null) ? $b['add'] : [])) as $x) if (!in_array($key($x), $have, true)) { $l[] = $x; $have[] = $key($x); }
        if (count($l) > COL_MAX_ITEMS) fail('col_full', 422);
        $p->prepare('UPDATE cols SET items=?, updated_at=? WHERE id=?')->execute([json_encode($l, JSON_UNESCAPED_UNICODE), time(), $id]);
        cols_out($p);

    case 'ics_put': // guarda a agenda .ics do plano (gerada pelo navegador de quem edita) e devolve a chave do link
        need_post();
        uid();
        $id = (int)($_GET['p'] ?? 0);
        $t = (string)(body()['ics'] ?? '');
        if (strpos($t, 'BEGIN:VCALENDAR') !== 0 || strlen($t) > 2000000) fail('bad_ics', 422);
        { $s = $p->prepare('SELECT json FROM docs WHERE id=?'); $s->execute([$id]); $j = $s->fetchColumn(); if ($j !== false && !can_edit($p, (string)$j)) fail('locked', 403); }
        $s = $p->prepare('UPDATE docs SET ics=? WHERE id=? AND deleted_at IS NULL'); $s->execute([$t, $id]);
        if (!$s->rowCount()) fail('not_found', 404);
        out(['ok' => true, 'k' => ics_key($p, $id)]);

    case 'ics': // agenda do plano para assinar no calendário (Google Agenda, Outlook, celular)
        $id = (int)($_GET['p'] ?? 0);
        $s = $p->prepare('SELECT json, ics FROM docs WHERE id=? AND deleted_at IS NULL'); $s->execute([$id]); $r = $s->fetch();
        if (!$r || !$r['ics']) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Agenda não encontrada.'; exit; }
        if (is_of((string)$r['json']) && !hash_equals(ics_key($p, $id), (string)($_GET['k'] ?? ''))) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'Link sem permissão.'; exit; }
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: inline; filename="agenda-' . $id . '.ics"');
        header('Cache-Control: max-age=300');
        echo $r['ics'];
        exit;

    case 'hist': // administração: versões guardadas de um plano
        admin($p);
        $id = (int)($_GET['d'] ?? 0);
        $s = $p->prepare('SELECT id, json, version, saved_at, saved_by, note FROM versions WHERE doc_id=? ORDER BY saved_at DESC, id DESC');
        $s->execute([$id]);
        out(['versions' => array_map(fn($r) => ['id' => (int)$r['id'], 'version' => (int)$r['version'], 'saved_at' => (int)$r['saved_at'], 'saved_by' => $r['saved_by'], 'note' => $r['note']] + vinfo((string)$r['json']), $s->fetchAll())]);

    case 'hist_restore': // administração: volta o plano a uma versão guardada (a atual também fica guardada)
        need_post();
        admin($p);
        $b = body();
        $who = (string)(me($p)['email'] ?? '');
        $s = $p->prepare('SELECT doc_id, json, saved_at FROM versions WHERE id=?');
        $s->execute([(int)($b['vid'] ?? 0)]);
        $v = $s->fetch();
        if (!$v) fail('not_found', 404);
        $id = (int)$v['doc_id'];
        $p->exec('BEGIN IMMEDIATE');
        $s = $p->prepare('SELECT json, version, updated_at, updated_by FROM docs WHERE id=?');
        $s->execute([$id]);
        $cur = $s->fetch();
        if (!$cur) { $p->exec('ROLLBACK'); fail('not_found', 404); }
        snap($p, $id, (string)$cur['json'], (int)$cur['version'], (string)$cur['updated_by'], 'antes da restauração', true, (int)$cur['updated_at']);
        $nv = (int)$cur['version'] + 1;
        $p->prepare('UPDATE docs SET json=?, version=?, label=?, updated_at=?, updated_by=?, deleted_at=NULL, deleted_by=NULL WHERE id=?')
          ->execute([$v['json'], $nv, vinfo((string)$v['json'])['label'], time(), $who . ' (restaurou a versão de ' . date('d/m H:i', (int)$v['saved_at']) . ')', $id]);
        $p->exec('COMMIT');
        out(['ok' => true, 'version' => $nv]);

    case 'up_part': { // envio de arquivo em partes (cada parte vai como corpo bruto)
        need_post();
        $u = uid();
        $id = (string)($_GET['id'] ?? ''); $i = (int)($_GET['i'] ?? -1); $n = (int)($_GET['n'] ?? 0); $sz = (int)($_GET['sz'] ?? -1);
        if (!preg_match('~^[a-f0-9]{32}$~', $id)) fail('bad_request', 400);
        if ($sz < 0 || $sz > MAX_ARQUIVO_MB * 1048576) fail('too_large', 413);
        $esp = max(1, intdiv($sz + ARQ_CH - 1, ARQ_CH));
        if ($n !== $esp || $i < 0 || $i >= $n) fail('bad_request', 400);
        if (!is_dir(ARQ_DIR)) @mkdir(ARQ_DIR, 0750, true);
        $in = fopen('php://input', 'rb'); $buf = $in ? stream_get_contents($in, ARQ_CH + 1) : false;
        if ($buf === false || strlen($buf) > ARQ_CH) fail('too_large', 413);
        $esperado = $i < $n - 1 ? ARQ_CH : $sz - ($n - 1) * ARQ_CH;
        if (strlen($buf) !== $esperado) fail('bad_chunk', 422);
        $tmp = arq_path($id) . '.part';
        $f = fopen($tmp, 'c+b'); if (!$f) fail('write_failed', 500);
        fseek($f, $i * ARQ_CH); $w = fwrite($f, $buf); fclose($f);
        if ($w !== strlen($buf)) fail('write_failed', 500);
        if ($i < $n - 1) out(['ok' => true, 'done' => false]);
        if ((int)@filesize($tmp) !== $sz) { @unlink($tmp); fail('bad_chunk', 422); }
        $nome = arq_name((string)($_GET['nm'] ?? 'arquivo'));
        rename($tmp, arq_path($id));
        $p->prepare('INSERT OR REPLACE INTO files(id,name,size,by_id,at) VALUES(?,?,?,?,?)')->execute([$id, $nome, $sz, $u, time()]);
        out(['ok' => true, 'done' => true, 'id' => $id, 'name' => $nome, 'size' => $sz, 'url' => 'api.php?a=arq&id=' . $id]);
    }

    case 'arq': { // entrega o arquivo (com suporte a vídeo que avança e retrocede)
        $id = (string)($_GET['id'] ?? '');
        if (!preg_match('~^[a-f0-9]{32}$~', $id)) fail('not_found', 404);
        $s = $p->prepare('SELECT name,size FROM files WHERE id=?'); $s->execute([$id]); $r = $s->fetch();
        $path = arq_path($id);
        if (!$r || !is_file($path)) fail('not_found', 404);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        $ext = strtolower(pathinfo((string)$r['name'], PATHINFO_EXTENSION));
        $mime = ARQ_INLINE[$ext] ?? 'application/octet-stream';
        $inline = isset(ARQ_INLINE[$ext]) && empty($_GET['dl']);
        $size = (int)$r['size']; $ini = 0; $fim = $size - 1; $code = 200;
        if (preg_match('~^bytes=(\d*)-(\d*)$~', (string)($_SERVER['HTTP_RANGE'] ?? ''), $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') { $ini = max(0, $size - (int)$m[2]); } else { $ini = (int)$m[1]; if ($m[2] !== '') $fim = min($fim, (int)$m[2]); }
            if ($ini > $fim || $ini >= $size) { header('Content-Range: bytes */' . $size); http_response_code(416); exit; }
            $code = 206;
        }
        header_remove('Cache-Control'); header_remove('Content-Type');
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=86400');
        header('Accept-Ranges: bytes');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode((string)$r['name']));
        if ($code === 206) header("Content-Range: bytes $ini-$fim/$size");
        http_response_code($code);
        header('Content-Length: ' . ($fim - $ini + 1));
        $f = fopen($path, 'rb'); fseek($f, $ini); $falta = $fim - $ini + 1;
        while ($falta > 0 && !feof($f)) { $d = fread($f, min(1048576, $falta)); if ($d === false || $d === '') break; echo $d; $falta -= strlen($d); flush(); }
        fclose($f); exit;
    }

    case 'arq_info': { // administração: quanto espaço os arquivos ocupam e quantos não são usados por nenhum plano
        admin($p);
        $tot = 0; $bytes = 0; $orf = 0; $obytes = 0;
        foreach ($p->query('SELECT id,size,at FROM files')->fetchAll() as $r) {
            $tot++; $bytes += (int)$r['size'];
            if (time() - (int)$r['at'] > 86400 && !arq_ref($p, (string)$r['id'])) { $orf++; $obytes += (int)$r['size']; }
        }
        out(['count' => $tot, 'bytes' => $bytes, 'orphans' => $orf, 'orphanBytes' => $obytes, 'maxMb' => MAX_ARQUIVO_MB]);
    }

    case 'arq_gc': { // administração: apaga arquivos que nenhum plano usa mais (com mais de 1 dia)
        need_post(); admin($p);
        $n = 0; $b = 0;
        foreach ($p->query('SELECT id,size,at FROM files')->fetchAll() as $r) {
            if (time() - (int)$r['at'] <= 86400 || arq_ref($p, (string)$r['id'])) continue;
            @unlink(arq_path((string)$r['id']));
            $p->prepare('DELETE FROM files WHERE id=?')->execute([$r['id']]);
            $n++; $b += (int)$r['size'];
        }
        // partes de envios interrompidos há mais de um dia
        foreach (glob(ARQ_DIR . '/*.part') ?: [] as $pf) if (time() - (int)@filemtime($pf) > 86400) @unlink($pf);
        out(['ok' => true, 'removed' => $n, 'bytes' => $b]);
    }


    case 'save':
        need_post();
        uid();
        $st = valid_state();
        $base = (int)($GLOBALS['BODY']['base'] ?? 0);
        $who = (string)(me($p)['email'] ?? '');
        $label = plabel($GLOBALS['STATE']);
        $id = (int)($_GET['p'] ?? 0);
        $p->exec('BEGIN IMMEDIATE');
        try {
            $s = $p->prepare('SELECT json, version, updated_at, updated_by FROM docs WHERE id=?');
            $s->execute([$id]);
            $r = $s->fetch();
            if ($r && (int)$r['version'] !== $base) {
                $p->exec('ROLLBACK');
                http_response_code(409);
                echo '{"error":"conflict","version":' . (int)$r['version'] . ',"state":' . $r['json'] . '}';
                exit;
            }
            if ($r) {
                $adm = !empty(me($p)['adm']);
                if (!can_edit($p, (string)$r['json'])) { $p->exec('ROLLBACK'); fail('locked', 403); }
                if (!$adm && edit_mode($st) !== edit_mode((string)$r['json'])) { $p->exec('ROLLBACK'); fail('mode_admin', 403); }
                if (edit_mode($st) === 'prof' && !edit_pu($st)) { $p->exec('ROLLBACK'); fail('no_teachers', 422); }
                snap($p, $id, (string)$r['json'], (int)$r['version'], (string)$r['updated_by'], '', false, (int)$r['updated_at']);
                $v = (int)$r['version'] + 1;
                $p->prepare('UPDATE docs SET json=?, version=?, label=?, updated_at=?, updated_by=? WHERE id=?')->execute([$st, $v, $label, time(), $who, $id]);
            } else { // plano ainda não existe (banco vazio ou plano excluído): cria
                $v = 1;
                $p->prepare('INSERT INTO docs(json,version,label,updated_at,updated_by) VALUES(?,?,?,?,?)')->execute([$st, $v, $label, time(), $who]);
                $id = (int)$p->lastInsertId();
            }
            $p->exec('COMMIT');
        } catch (Throwable $e) {
            if ($p->inTransaction()) $p->exec('ROLLBACK');
            throw $e;
        }
        out(['ok' => true, 'version' => $v, 'id' => $id]);

    default:
        fail('not_found', 404);
}
