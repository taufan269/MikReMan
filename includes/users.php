<?php

require_once __DIR__ . '/database.php';

class CustomerStore {
    private $db;

    public function __construct() {
        $this->db = getDB();
        $this->migrateLegacyCustomers();
    }

    private function migrateLegacyCustomers() {
        if (getMeta('legacy_customers_imported')) {
            return;
        }

        $legacy_file = __DIR__ . '/../config/customers.json.enc';
        if (file_exists($legacy_file)) {
            $legacy = legacyDecryptPayload(file_get_contents($legacy_file));
            if (!is_array($legacy)) {
                return; // file ada tapi gagal didekripsi: coba lagi nanti, jangan tandai selesai
            }
            $this->db->beginTransaction();
            try {
                $insertCustomer = $this->db->prepare('INSERT OR IGNORE INTO customers
                    (username, password_hash, name, max_tunnels, active, created_at) VALUES (?, ?, ?, ?, ?, ?)');
                foreach (($legacy['customers'] ?? []) as $username => $customer) {
                    $insertCustomer->execute([
                        $username,
                        $customer['password_hash'] ?? '',
                        $customer['name'] ?? $username,
                        max(0, (int)($customer['max_tunnels'] ?? 1)),
                        !empty($customer['active']) ? 1 : 0,
                        $customer['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                }

                $insertTunnel = $this->db->prepare('INSERT OR IGNORE INTO tunnels
                    (tunnel_name, owner, created_at) VALUES (?, ?, ?)');
                foreach (($legacy['tunnels'] ?? []) as $tunnelName => $record) {
                    $insertTunnel->execute([
                        $tunnelName,
                        $record['owner'] ?? '',
                        $record['created_at'] ?? date('Y-m-d H:i:s'),
                    ]);
                }
                $this->db->commit();
            } catch (Exception $e) {
                $this->db->rollBack();
                return;
            }
        }

        setMeta('legacy_customers_imported', '1');
    }

    private function rowToCustomer($row) {
        if (!$row) return null;
        return [
            'username' => $row['username'],
            'password_hash' => $row['password_hash'],
            'name' => $row['name'],
            'max_tunnels' => (int)$row['max_tunnels'],
            'active' => (bool)$row['active'],
            'created_at' => $row['created_at'],
        ];
    }

    public function isValidUsername($username) {
        return is_string($username) && preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username) === 1;
    }

    public function getCustomers() {
        $rows = $this->db->query('SELECT username, password_hash, name, max_tunnels, active, created_at FROM customers ORDER BY created_at ASC')->fetchAll();
        $customers = [];
        foreach ($rows as $row) {
            $customers[$row['username']] = $this->rowToCustomer($row);
        }
        return $customers;
    }

    public function getCustomer($username) {
        $stmt = $this->db->prepare('SELECT username, password_hash, name, max_tunnels, active, created_at FROM customers WHERE username = ?');
        $stmt->execute([$username]);
        return $this->rowToCustomer($stmt->fetch());
    }

    public function createCustomer($username, $password, $name, $maxTunnels) {
        $username = trim($username);

        if (!$this->isValidUsername($username)) {
            throw new Exception('Username harus 3-32 karakter (huruf, angka, titik, minus, underscore)');
        }

        $adminUsername = getConfig('auth', 'username') ?? 'user1234';
        if (strcasecmp($username, $adminUsername) === 0) {
            throw new Exception('Username sudah dipakai akun admin');
        }

        if (strlen($password) < 6) {
            throw new Exception('Password minimal 6 karakter');
        }

        if ($this->getCustomer($username)) {
            throw new Exception('Username pelanggan sudah ada');
        }

        $customer = [
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'name' => trim($name) !== '' ? trim($name) : $username,
            'max_tunnels' => max(0, (int)$maxTunnels),
            'active' => true,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $stmt = $this->db->prepare('INSERT INTO customers (username, password_hash, name, max_tunnels, active, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        try {
            $stmt->execute([
                $customer['username'],
                $customer['password_hash'],
                $customer['name'],
                $customer['max_tunnels'],
                1,
                $customer['created_at'],
            ]);
        } catch (PDOException $e) {
            throw new Exception('Username pelanggan sudah ada');
        }

        return $this->publicCustomer($customer);
    }

    public function updateCustomer($username, $data) {
        $customer = $this->getCustomer($username);
        if (!$customer) {
            throw new Exception('Pelanggan tidak ditemukan');
        }

        if (array_key_exists('name', $data)) {
            $name = trim((string)$data['name']);
            $customer['name'] = $name !== '' ? $name : $username;
        }

        if (array_key_exists('max_tunnels', $data)) {
            $customer['max_tunnels'] = max(0, (int)$data['max_tunnels']);
        }

        if (array_key_exists('active', $data)) {
            $customer['active'] = (bool)$data['active'];
        }

        if (!empty($data['password'])) {
            if (strlen($data['password']) < 6) {
                throw new Exception('Password minimal 6 karakter');
            }
            $customer['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $stmt = $this->db->prepare('UPDATE customers SET password_hash = ?, name = ?, max_tunnels = ?, active = ? WHERE username = ?');
        $stmt->execute([
            $customer['password_hash'],
            $customer['name'],
            $customer['max_tunnels'],
            $customer['active'] ? 1 : 0,
            $username,
        ]);

        return $this->publicCustomer($customer);
    }

    public function deleteCustomer($username) {
        if (!$this->getCustomer($username)) {
            throw new Exception('Pelanggan tidak ditemukan');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM customers WHERE username = ?');
            $stmt->execute([$username]);
            // Tunnel yang masih ada di MikroTik kembali jadi milik admin.
            $stmt = $this->db->prepare("UPDATE tunnels SET owner = '' WHERE owner = ?");
            $stmt->execute([$username]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }

        return true;
    }

    public function publicCustomer($customer) {
        unset($customer['password_hash']);
        return $customer;
    }

    public function setTunnelOwner($tunnelName, $owner) {
        if ($tunnelName === '') return;

        if ($owner === '' || $owner === null) {
            $stmt = $this->db->prepare('DELETE FROM tunnels WHERE tunnel_name = ?');
            $stmt->execute([$tunnelName]);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO tunnels (tunnel_name, owner, created_at) VALUES (?, ?, ?)
            ON CONFLICT(tunnel_name) DO UPDATE SET owner = excluded.owner');
        $stmt->execute([$tunnelName, $owner, date('Y-m-d H:i:s')]);
    }

    public function removeTunnel($tunnelName) {
        $stmt = $this->db->prepare('DELETE FROM tunnels WHERE tunnel_name = ?');
        $stmt->execute([$tunnelName]);
    }

    public function renameTunnel($oldName, $newName) {
        if ($oldName === $newName) return;
        $stmt = $this->db->prepare('UPDATE tunnels SET tunnel_name = ? WHERE tunnel_name = ?');
        $stmt->execute([$newName, $oldName]);
    }

    public function getTunnelOwner($tunnelName) {
        $stmt = $this->db->prepare('SELECT owner FROM tunnels WHERE tunnel_name = ?');
        $stmt->execute([$tunnelName]);
        $owner = $stmt->fetchColumn();
        return $owner === false ? '' : $owner;
    }

    public function getTunnelOwners() {
        $rows = $this->db->query('SELECT tunnel_name, owner FROM tunnels')->fetchAll();
        $owners = [];
        foreach ($rows as $row) {
            $owners[$row['tunnel_name']] = $row['owner'];
        }
        return $owners;
    }

    public function getTunnelNamesByOwner($owner) {
        $stmt = $this->db->prepare('SELECT tunnel_name FROM tunnels WHERE owner = ?');
        $stmt->execute([$owner]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function countTunnelsByOwner($owner) {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tunnels WHERE owner = ?');
        $stmt->execute([$owner]);
        return (int)$stmt->fetchColumn();
    }
}

function getCustomerStore() {
    static $store = null;
    if ($store === null) {
        $store = new CustomerStore();
    }
    return $store;
}
?>
