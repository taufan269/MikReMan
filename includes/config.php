<?php

require_once __DIR__ . '/database.php';

class ConfigManager {
    private $db;

    public function __construct() {
        $this->db = getDB();
        $this->migrateLegacyConfig();

        if (empty($this->loadConfig())) {
            $this->createDefaultConfig();
        }
    }

    private function migrateLegacyConfig() {
        if (getMeta('legacy_config_imported')) {
            return;
        }

        $legacy_file = __DIR__ . '/../config/config.json.enc';
        if (file_exists($legacy_file)) {
            $legacy = legacyDecryptPayload(file_get_contents($legacy_file));
            if (!is_array($legacy)) {
                return; // file ada tapi gagal didekripsi: coba lagi nanti, jangan tandai selesai
            }
            foreach ($legacy as $section => $values) {
                if (is_array($values)) {
                    foreach ($values as $key => $value) {
                        $this->updateConfig($section, $key, $value);
                    }
                }
            }
        }

        setMeta('legacy_config_imported', '1');
    }

    public function createDefaultConfig() {
        $default_config = [
            'auth' => [
                'username' => 'user1234',
                'password' => 'mostech', // Store plaintext for admin retrieval
                'password_hash' => password_hash('mostech', PASSWORD_DEFAULT) // Keep hash for verification
            ],
            'mikrotik' => [
                'host' => '',
                'username' => '',
                'password' => '',
                'port' => '443',
                'use_ssl' => true,
                'max_tunnel_ports' => 3
            ],
            'telegram' => [
                'bot_token' => '',
                'chat_id' => '',
                'enabled' => false
            ],
            'system' => [
                'session_timeout' => 3600, // 60 minutes
                'app_version' => '1.69',
                'app_name' => 'MikReMan'
            ],
            'services' => [
                'l2tp' => false,
                'pptp' => false,
                'sstp' => false
            ]
        ];

        if (!$this->saveConfig($default_config)) {
            throw new Exception('Failed to create default configuration');
        }

        return $default_config;
    }

    public function loadConfig() {
        $rows = $this->db->query('SELECT section, key, value FROM settings')->fetchAll();
        $config = [];

        foreach ($rows as $row) {
            $config[$row['section']][$row['key']] = json_decode($row['value'], true);
        }

        return $config;
    }

    public function saveConfig($config) {
        $this->db->beginTransaction();
        try {
            $this->db->exec('DELETE FROM settings');
            $stmt = $this->db->prepare('INSERT INTO settings (section, key, value) VALUES (?, ?, ?)');
            foreach ($config as $section => $values) {
                if (!is_array($values)) continue;
                foreach ($values as $key => $value) {
                    $stmt->execute([$section, $key, json_encode($value)]);
                }
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getConfig($section = null, $key = null) {
        if ($section === null) {
            return $this->loadConfig();
        }

        $stmt = $this->db->prepare('SELECT key, value FROM settings WHERE section = ?');
        $stmt->execute([$section]);
        $rows = $stmt->fetchAll();

        if (!$rows) {
            return null;
        }

        $values = [];
        foreach ($rows as $row) {
            $values[$row['key']] = json_decode($row['value'], true);
        }

        if ($key === null) {
            return $values;
        }

        return array_key_exists($key, $values) ? $values[$key] : null;
    }

    public function updateConfig($section, $key, $value) {
        $stmt = $this->db->prepare('INSERT INTO settings (section, key, value) VALUES (?, ?, ?)
            ON CONFLICT(section, key) DO UPDATE SET value = excluded.value');
        return $stmt->execute([$section, $key, json_encode($value)]);
    }

    public function updateSection($section, $data) {
        $existing = $this->getConfig($section);
        if (!is_array($existing)) {
            $existing = [];
        }
        $merged = array_merge($existing, $data);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('INSERT INTO settings (section, key, value) VALUES (?, ?, ?)
                ON CONFLICT(section, key) DO UPDATE SET value = excluded.value');
            foreach ($merged as $key => $value) {
                $stmt->execute([$section, $key, json_encode($value)]);
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}

// Global config instance
$config_manager = new ConfigManager();

// Helper functions
function getConfig($section = null, $key = null) {
    global $config_manager;
    return $config_manager->getConfig($section, $key);
}

function updateConfig($section, $key, $value) {
    global $config_manager;
    return $config_manager->updateConfig($section, $key, $value);
}

function updateConfigSection($section, $data) {
    global $config_manager;
    return $config_manager->updateSection($section, $data);
}

function getMaxTunnelPorts() {
    $raw = getConfig('mikrotik', 'max_tunnel_ports');
    $max = (int)($raw === null ? 3 : $raw);
    if ($max < 1) {
        $max = 3;
    }
    return min($max, 100);
}

function getDefaultTunnelPorts($applyLimit = true) {
    $defaults = ['8291', '8728', '80'];
    if (!$applyLimit) {
        return $defaults;
    }
    return array_slice($defaults, 0, getMaxTunnelPorts());
}
?>
