<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $dsn = getenv('FP360_DSN');
        $user = getenv('FP360_DB_USER');
        $pass = getenv('FP360_DB_PASSWORD');
        if (!$dsn || !$user || $pass === false) {
            throw new RuntimeException('Falta configuración de base de datos.');
        }
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function h(string|int|null $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function begin_session(): void {
    if(session_status()===PHP_SESSION_ACTIVE)return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('FP360SESSION');
    session_set_cookie_params(['path'=>'/', 'httponly'=>true, 'secure'=>getenv('FP360_DEV_HTTP') !== '1', 'samesite'=>'Lax']);
    session_start();
    if (isset($_SESSION['last_seen']) && time() - (int)$_SESSION['last_seen'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_valid(string $token, string $expected): bool {
    return $expected !== '' && hash_equals($expected, $token);
}
function csrf_check(): void {
    if (!csrf_valid((string)($_POST['csrf'] ?? ''), (string)($_SESSION['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Solicitud no autorizada.');
    }
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function workspace_url(string $path='/'):string {
    return defined('FP360_WORKER_APP')&&FP360_WORKER_APP?'/worker'.$path:$path;
}
function redirect_home(): never {
    header('Location: '.workspace_url(), true, 303);
    exit;
}
function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    return query('SELECT id,email,name,platform_admin FROM users WHERE id=? AND active=1', [$_SESSION['uid']])->fetch() ?: null;
}
function account_company(int $uid):?int {
    $r=query('SELECT u.company_scope_id,COUNT(m.company_id) AS n,MIN(m.company_id) AS only_id FROM users u LEFT JOIN memberships m ON m.user_id=u.id WHERE u.id=? AND u.active=1 AND u.platform_admin=0 GROUP BY u.id,u.company_scope_id',[$uid])->fetch();
    if(!$r)return null;
    return $r['company_scope_id']!==null?(int)$r['company_scope_id']:((int)$r['n']===1?(int)$r['only_id']:null);
}
function current_membership(int $uid, int $company): ?array {
    return query('SELECT m.role,c.id,c.name,c.timezone FROM memberships m JOIN companies c ON c.id=m.company_id JOIN users u ON u.id=m.user_id WHERE u.active=1 AND m.user_id=? AND m.company_id=? AND m.active=1 AND c.active=1 AND (u.platform_admin=1 OR u.company_scope_id=m.company_id OR (u.company_scope_id IS NULL AND (SELECT COUNT(*) FROM memberships z WHERE z.user_id=u.id)=1))', [$uid,$company])->fetch() ?: null;
}
function can_manage_people(?string $role): bool {
    return in_array($role, ['company_admin','hr'], true);
}
function audit(?int $company, int $actor, string $action, array $details): void {
    query('INSERT INTO audit_events(company_id,actor_id,action,details) VALUES(?,?,?,?)', [$company,$actor,$action,json_encode($details,JSON_THROW_ON_ERROR)]);
}
function checked_text(mixed $value, int $max): string {
    if (!is_string($value)) throw new DomainException('Dato no válido.');
    $value = trim($value);
    if ($value === '' || mb_strlen($value) > $max) throw new DomainException('Revise los campos obligatorios.');
    return $value;
}
function checked_email(mixed $value): string {
    $email = strtolower(checked_text($value,254));
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Correo no válido.');
    return $email;
}
function checked_password(mixed $value): string {
    if (!is_string($value) || strlen($value)<12 || strlen($value)>72) throw new DomainException('La contraseña debe tener entre 12 y 72 bytes.');
    return $value;
}
function hash_password(string $password): string {
    return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}
function throttle_login(string $email,string $peerScope='',int $peerLimit=80): bool {
    // Limit per account and per direct peer. Do not trust arbitrary forwarded headers.
    $keys = [hash('sha256','account:'.$email),hash('sha256','peer:'.($peerScope!==''?$peerScope:($_SERVER['REMOTE_ADDR'] ?? 'local')))];
    $allowed = true;
    db()->beginTransaction();
    try {
        foreach ($keys as $i=>$key) {
            query('INSERT IGNORE INTO login_throttle(bucket,attempts,window_started) VALUES(?,0,UTC_TIMESTAMP())',[$key]);
            $r=query('SELECT attempts, TIMESTAMPDIFF(SECOND,window_started,UTC_TIMESTAMP()) AS age FROM login_throttle WHERE bucket=? FOR UPDATE',[$key])->fetch();
            if ((int)$r['age']>=900) {
                query('UPDATE login_throttle SET attempts=1,window_started=UTC_TIMESTAMP() WHERE bucket=?',[$key]);
            } else {
                if ((int)$r['attempts']>=($i===0?8:$peerLimit)) $allowed=false;
                else query('UPDATE login_throttle SET attempts=attempts+1 WHERE bucket=?',[$key]);
            }
        }
        db()->commit();
        return $allowed;
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
}
