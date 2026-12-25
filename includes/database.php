<?php

function getDB() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dir = __DIR__ . '/../config';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }

    $path = $dir . '/mikreman.sqlite';
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        section TEXT NOT NULL,
        key TEXT NOT NULL,
        value TEXT,
        PRIMARY KEY (section, key)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        username TEXT PRIMARY KEY,
        password_hash TEXT NOT NULL,
        name TEXT NOT NULL,
        max_tunnels INTEGER NOT NULL DEFAULT 1,
        active INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tunnels (
        tunnel_name TEXT PRIMARY KEY,
        owner TEXT NOT NULL DEFAULT '',
        created_at TEXT NOT NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS meta (
        key TEXT PRIMARY KEY,
        value TEXT
    )");

    @chmod($path, 0600);

    return $pdo;
}

function getMeta($key) {
    $stmt = getDB()->prepare('SELECT value FROM meta WHERE key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

function setMeta($key, $value) {
    $stmt = getDB()->prepare('INSERT INTO meta (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    return $stmt->execute([$key, (string)$value]);
}

// Dekripsi format lama (config.json.enc / customers.json.enc) untuk migrasi satu kali.
function legacyDecryptPayload($encrypted_data) {
    $key_file = __DIR__ . '/../config/encryption.key';
    if (!file_exists($key_file) || $encrypted_data === false || trim($encrypted_data) === '') {
        return null;
    }

    $key = base64_decode(trim(file_get_contents($key_file)));
    $data = base64_decode($encrypted_data);
    if ($key === false || $data === false || strlen($data) <= 16) {
        return null;
    }

    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    if ($decrypted === false) {
        return null;
    }

    $result = json_decode($decrypted, true);
    return is_array($result) ? $result : null;
}
?>
