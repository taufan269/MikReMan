<?php

require_once __DIR__ . '/config.php';

class CustomerStore {
    private $file;

    public function __construct() {
        $this->file = __DIR__ . '/../config/customers.json.enc';
    }

    private function emptyData() {
        return ['customers' => [], 'tunnels' => []];
    }

    private function load() {
        global $config_manager;

        if (!file_exists($this->file)) {
            return $this->emptyData();
        }

        $raw = file_get_contents($this->file);
        if ($raw === false || trim($raw) === '') {
            return $this->emptyData();
        }

        $data = $config_manager->decrypt($raw);
        if (!is_array($data)) {
            return $this->emptyData();
        }

        $data += $this->emptyData();
        if (!is_array($data['customers'])) $data['customers'] = [];
        if (!is_array($data['tunnels'])) $data['tunnels'] = [];

        return $data;
    }

    private function save($data) {
        global $config_manager;

        $encrypted = $config_manager->encrypt($data);
        $result = file_put_contents($this->file, $encrypted, LOCK_EX);
        if ($result !== false) {
            @chmod($this->file, 0600);
        }
        return $result !== false;
    }

    public function isValidUsername($username) {
        return is_string($username) && preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username) === 1;
    }

    public function getCustomers() {
        return $this->load()['customers'];
    }

    public function getCustomer($username) {
        $customers = $this->load()['customers'];
        return $customers[$username] ?? null;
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

        $data = $this->load();
        if (isset($data['customers'][$username])) {
            throw new Exception('Username pelanggan sudah ada');
        }

        $data['customers'][$username] = [
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'name' => trim($name) !== '' ? trim($name) : $username,
            'max_tunnels' => max(0, (int)$maxTunnels),
            'active' => true,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        if (!$this->save($data)) {
            throw new Exception('Gagal menyimpan data pelanggan');
        }

        return $this->publicCustomer($data['customers'][$username]);
    }

    public function updateCustomer($username, $data) {
        $store = $this->load();
        if (!isset($store['customers'][$username])) {
            throw new Exception('Pelanggan tidak ditemukan');
        }

        $customer = $store['customers'][$username];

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

        $store['customers'][$username] = $customer;

        if (!$this->save($store)) {
            throw new Exception('Gagal menyimpan data pelanggan');
        }

        return $this->publicCustomer($customer);
    }

    public function deleteCustomer($username) {
        $store = $this->load();
        if (!isset($store['customers'][$username])) {
            throw new Exception('Pelanggan tidak ditemukan');
        }

        unset($store['customers'][$username]);

        // Tunnel yang masih ada di MikroTik kembali jadi milik admin.
        foreach ($store['tunnels'] as $tunnelName => $record) {
            if (isset($record['owner']) && $record['owner'] === $username) {
                $store['tunnels'][$tunnelName]['owner'] = '';
            }
        }

        return $this->save($store);
    }

    public function publicCustomer($customer) {
        unset($customer['password_hash']);
        return $customer;
    }

    public function setTunnelOwner($tunnelName, $owner) {
        if ($tunnelName === '') return;
        $store = $this->load();

        if ($owner === '' || $owner === null) {
            unset($store['tunnels'][$tunnelName]);
        } else {
            $store['tunnels'][$tunnelName] = [
                'owner' => $owner,
                'created_at' => $store['tunnels'][$tunnelName]['created_at'] ?? date('Y-m-d H:i:s'),
            ];
        }

        if (!$this->save($store)) {
            throw new Exception('Gagal menyimpan kepemilikan tunnel');
        }
    }

    public function removeTunnel($tunnelName) {
        $store = $this->load();
        if (isset($store['tunnels'][$tunnelName])) {
            unset($store['tunnels'][$tunnelName]);
            $this->save($store);
        }
    }

    public function renameTunnel($oldName, $newName) {
        if ($oldName === $newName) return;
        $store = $this->load();
        if (isset($store['tunnels'][$oldName])) {
            $store['tunnels'][$newName] = $store['tunnels'][$oldName];
            unset($store['tunnels'][$oldName]);
            $this->save($store);
        }
    }

    public function getTunnelOwner($tunnelName) {
        $tunnels = $this->load()['tunnels'];
        return $tunnels[$tunnelName]['owner'] ?? '';
    }

    public function getTunnelOwners() {
        $owners = [];
        foreach ($this->load()['tunnels'] as $name => $record) {
            $owners[$name] = $record['owner'] ?? '';
        }
        return $owners;
    }

    public function getTunnelNamesByOwner($owner) {
        $names = [];
        foreach ($this->load()['tunnels'] as $name => $record) {
            if (($record['owner'] ?? '') === $owner) {
                $names[] = $name;
            }
        }
        return $names;
    }

    public function countTunnelsByOwner($owner) {
        return count($this->getTunnelNamesByOwner($owner));
    }
}

function getCustomerStore() {
    static $store = null;
    if ($store === null) {
        $store = new CustomerStore();
    }
    return $store;
}
