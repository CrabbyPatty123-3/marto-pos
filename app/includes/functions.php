<?php
declare(strict_types=1);

function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int $cents): string {
    return ($cents < 0 ? '−' : '') . '₱' . number_format(abs($cents) / 100, 2);
}

// Convert decimal text directly to centavos; never calculate money with floats.
function parse_money(mixed $value, string $label = 'Amount'): int {
    if (!is_scalar($value) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', trim((string) $value))) {
        throw new DomainException("$label must be a nonnegative amount with at most two decimal places.");
    }
    $parts = explode('.', trim((string) $value));
    $cents = ((int) $parts[0]) * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    if ($cents > 1000000000) throw new DomainException("$label cannot exceed ₱10,000,000.");
    return $cents;
}

function number_input(mixed $value, string $label, int $min = 1, int $max = 1000000): int {
    if (!is_scalar($value) || !preg_match('/^\d{1,10}$/D', (string) $value)) {
        throw new DomainException("$label must be a whole number.");
    }
    $number = (int) $value;
    if ($number < $min || $number > $max) throw new DomainException("$label must be between $min and $max.");
    return $number;
}

function field(array $data, string $key, string $label, int $max, bool $required = true): string {
    $value = $data[$key] ?? '';
    if (!is_scalar($value)) throw new DomainException("$label is invalid.");
    $value = trim((string) $value);
    if (($required && $value === '') || mb_strlen($value) > $max) {
        throw new DomainException("$label " . ($value === '' ? 'is required.' : "must be $max characters or fewer."));
    }
    return $value;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c=connection_config();
    $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
    if(isset($c['ssl_ca'])){$options[PDO::MYSQL_ATTR_SSL_CA]=$c['ssl_ca'];$options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=true;}
    $pdo=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",$c['username'],$c['password'],$options);
    if(production()) {
        $ssl=$pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch();
        if(empty($ssl['Value']))throw new RuntimeException('Encrypted database connection required.');
    }
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement {
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function one(string $sql, array $params = []): ?array {
    return query($sql, $params)->fetch() ?: null;
}

// All related sale/stock changes use this wrapper, including rollback on failure.
function transaction(callable $operation): mixed {
    db()->beginTransaction();
    try {
        $result = $operation();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        if (db()->inTransaction()) db()->rollBack();
        throw $error;
    }
}

function log_error(Throwable $error): string {
    $reference = bin2hex(random_bytes(4));
    // SQL exception messages can contain credentials or input: record only safe metadata.
    $line=gmdate('c').' '.$reference.' '.get_class($error).' code='.(int)$error->getCode().' at '.basename($error->getFile()).':'.$error->getLine();
    error_log($line);
    return $reference;
}

function csrf(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}

function check_csrf(array $data): void {
    if (!is_string($data['csrf'] ?? null) || !hash_equals(csrf(), $data['csrf'])) {
        http_response_code(419);
        throw new DomainException('This form expired. Refresh the page and try again.');
    }
}

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $user=one("SELECT id,name,email,role,status,password_hash FROM users WHERE id=? AND status='active'",[$_SESSION['user_id']]);
    if(!$user || !hash_equals(hash('sha256',$user['password_hash']),$_SESSION['auth_fingerprint']??'')) {forget_presence();$_SESSION=[];return null;}
    unset($user['password_hash']);touch_presence($user);return $user;
}

function require_user(): array {
    $user = current_user();
    if (!$user) {
        if (str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) {
            http_response_code(401);
            throw new DomainException('Please sign in again. Your saved basket is retained.');
        }
        header('Location: index.php?page=login');
        exit;
    }
    return $user;
}

function require_admin(array $user): void {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        throw new DomainException('This action is available to administrators only.');
    }
}

function flash(string $text, string $type = 'success'): void { $_SESSION['flash'] = [$text, $type]; }

function go(string $page, array $params = []): never {
    header('Location: index.php?' . http_build_query(['page' => $page] + $params));
    exit;
}

function stamp(string $utc): string {
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Manila'))->format('M j, Y · g:i A');
}

function receipt_number(int $id): string { return 'MT-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT); }

function settings(): array { return one('SELECT * FROM settings WHERE id=1') ?? ['store_name'=>'marto.','address'=>'Barangay branch · Philippines']; }

function active_shift(int $userId, bool $lock = false): ?array {
    return one('SELECT * FROM shifts WHERE user_id=? AND closed_at IS NULL ORDER BY id DESC LIMIT 1' . ($lock ? ' FOR UPDATE' : ''), [$userId]);
}

function expected_cash(array $shift): int {
    $sold = one("SELECT COALESCE(SUM(p.applied_cents),0) AS n FROM sales s JOIN payments p ON p.sale_id=s.id WHERE s.shift_id=? AND p.method='Cash'", [$shift['id']]);
    $returned = one("SELECT COALESCE(SUM(refund_cents),0) AS n FROM returns WHERE shift_id=? AND method='Cash'", [$shift['id']]);
    return (int) $shift['opening_cents'] + (int) $sold['n'] - (int) $returned['n'];
}

function forget_presence(): void {
    if (session_id()!=='') query('DELETE FROM user_presence WHERE session_hash=?',[hash('sha256',session_id())]);
}

function touch_presence(array $user): void {
    if (PHP_SAPI==='cli' || session_status()!==PHP_SESSION_ACTIVE) return;
    query('INSERT INTO user_presence(session_hash,user_id,auth_fingerprint,last_seen) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE last_seen=?,auth_fingerprint=?',
        [hash('sha256',session_id()),$user['id'],$_SESSION['auth_fingerprint'],time(),time(),$_SESSION['auth_fingerprint']]);
    query('DELETE FROM user_presence WHERE last_seen<? LIMIT 100',[time()-90]);
}

function team_status(array $user): array {
    require_admin($user);
    $rows=query("SELECT u.id,u.name,u.email,u.role,u.status,
        EXISTS(SELECT 1 FROM user_presence p WHERE p.user_id=u.id AND p.last_seen>? AND p.auth_fingerprint=SHA2(u.password_hash,256)) AND u.status='active' AS online
        FROM users u WHERE NOT EXISTS(SELECT 1 FROM retired_users r WHERE r.user_id=u.id)
        ORDER BY u.status='pending' DESC,u.id",[time()-90])->fetchAll();
    foreach($rows as &$row) {
        $shift=active_shift((int)$row['id']);
        $row['drawer']=$shift?'Open · '.money(expected_cash($shift)).' expected':'Closed';
    }
    unset($row);
    return $rows;
}
