<?php
require_once __DIR__ . '/../config.php';
date_default_timezone_set(TIMEZONE);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('POSSESS');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
const RANK = ['cashier' => 1, 'manager' => 2, 'admin' => 3];

function db(): PDO {
    static $p = null;
    if ($p === null) {
        $p = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $p->exec("SET time_zone='" . date('P') . "'");
    }
    return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function setting(string $k, string $d = ''): string {
    static $c = null;
    if ($c === null) { try { $c = q('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR); } catch (Throwable $x) { $c = []; } }
    return $c[$k] ?? $d;
}
function money($n): string { return setting('currency', 'Rs.') . ' ' . number_format((float)$n, 2); }
function qty($n): string { $s = rtrim(rtrim(number_format((float)$n, 3, '.', ''), '0'), '.'); return $s === '' ? '0' : $s; }
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function redirect(string $u): void { header('Location: ' . $u); exit; }
function flash(string $m, string $t = 'ok'): void { $_SESSION['flash'][] = [$t, $m]; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['_t'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
        if (!hash_equals(csrf(), (string)$t)) { http_response_code(419); exit('Session expired. Please go back and reload the page.'); }
    }
}
function json_out(array $d, int $code = 200): void {
    http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit;
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function rank(): int { return RANK[user()['role'] ?? ''] ?? 0; }
function need(string $role = 'cashier'): void {
    $u = $_SESSION['user'] ?? null;
    if ($u) {
        $r = q('SELECT id,name,username,role,active FROM users WHERE id=?', [$u['id']])->fetch();
        if (!$r || !$r['active']) { unset($_SESSION['user']); $u = null; } else { $_SESSION['user'] = $r; }
    }
    if (!$u) { if (defined('API_MODE')) json_out(['ok' => false, 'err' => 'Please log in again'], 401); redirect('index.php'); }
    if (rank() < (RANK[$role] ?? 9)) {
        if (defined('API_MODE')) json_out(['ok' => false, 'err' => 'Not allowed'], 403);
        http_response_code(403); exit('Access denied');
    }
    check_csrf();
}
function audit(string $action, string $detail = ''): void {
    q('INSERT INTO audit_log(user_id,action,detail,ip) VALUES(?,?,?,?)', [user()['id'] ?? null, $action, mb_substr($detail, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '']);
}
function move_stock(int $pid, float $delta, string $type, ?int $ref = null, string $note = ''): void {
    q('UPDATE products SET stock=stock+? WHERE id=?', [$delta, $pid]);
    $after = (float)q('SELECT stock FROM products WHERE id=?', [$pid])->fetchColumn();
    q('INSERT INTO stock_moves(product_id,change_qty,balance,type,ref_id,note,user_id) VALUES(?,?,?,?,?,?,?)', [$pid, $delta, $after, $type, $ref, $note, user()['id'] ?? null]);
}
// Totals for completed (non-void) sales between two dates (inclusive)
function summary(string $a, string $b): array {
    $s = q("SELECT COUNT(*) n, COALESCE(SUM(subtotal),0) sub, COALESCE(SUM(discount),0) dc, COALESCE(SUM(tax),0) tax, COALESCE(SUM(total),0) total
            FROM sales WHERE status='done' AND DATE(created_at) BETWEEN ? AND ?", [$a, $b])->fetch();
    $s['cogs'] = (float)q("SELECT COALESCE(SUM(si.qty*si.cost),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id
            WHERE s.status='done' AND DATE(s.created_at) BETWEEN ? AND ?", [$a, $b])->fetchColumn();
    $s['profit'] = (float)$s['sub'] - (float)$s['dc'] - $s['cogs'];
    $s['exp'] = (float)q('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE spent_on BETWEEN ? AND ?', [$a, $b])->fetchColumn();
    return $s;
}
function csv_out(string $name, array $header, array $rows): void {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $name . '"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, $header);
    foreach ($rows as $r) fputcsv($o, array_values($r));
    fclose($o); exit;
}
