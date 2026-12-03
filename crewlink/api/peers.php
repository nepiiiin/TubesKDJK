<?php

require_once __DIR__ . '/transport.php';

function detectAddress() {
    if (MANUAL_ADDRESS !== '') {
        return normalizeAddress(MANUAL_ADDRESS);
    }

    $port = (int) ($_SERVER['SERVER_PORT'] ?? 80);

    // Untuk testing beberapa instance di satu laptop.
    if (PHP_SAPI === 'cli-server') {
        return normalizeAddress('127.0.0.1:' . $port);
    }

    $serverIp = $_SERVER['SERVER_ADDR'] ?? '';

    if (
        filter_var(
            $serverIp,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4
        ) &&
        strpos($serverIp, '127.') !== 0
    ) {
        try {
            return normalizeAddress($serverIp . ':' . $port);
        } catch (Throwable $e) {
            // Coba alamat lain.
        }
    }

    $addresses = gethostbynamel(gethostname()) ?: [];

    foreach ($addresses as $ip) {
        if (strpos($ip, '127.') === 0) {
            continue;
        }

        try {
            return normalizeAddress($ip . ':' . $port);
        } catch (Throwable $e) {
            continue;
        }
    }

    return normalizeAddress('127.0.0.1:' . $port);
}

function getProfile() {
    return readData('profile.json');
}

function setProfile($data) {
    $name = trim($data['name'] ?? '');
    $division = trim($data['division'] ?? '');

    if ($name === '' || $division === '') {
        throw new Exception('Nama dan divisi wajib diisi.');
    }

    if (strlen($name) > 100 || strlen($division) > 100) {
        throw new Exception('Nama atau divisi terlalu panjang.');
    }

    $address = trim($data['address'] ?? '');

    if ($address === '') {
        $address = detectAddress();
    }

    $old = getProfile();

    $profile = [
        'id' => $old['id'] ?? bin2hex(random_bytes(16)),
        'name' => $name,
        'division' => $division,
        'address' => normalizeAddress($address)
    ];

    saveData('profile.json', $profile);

    return $profile;
}

function getPeers() {
    return readData('peers.json');
}

function registerPeer($peer) {
    $profile = getProfile();

    if (
        empty($peer['id']) ||
        empty($peer['name']) ||
        empty($peer['division'])
    ) {
        throw new Exception('Identitas peer tidak lengkap.');
    }

    $peer = [
        'id' => (string) $peer['id'],
        'name' => (string) $peer['name'],
        'division' => (string) $peer['division'],
        'address' => normalizeAddress($peer['address'] ?? '')
    ];

    if (
        $peer['id'] === ($profile['id'] ?? null) ||
        $peer['address'] === ($profile['address'] ?? null)
    ) {
        throw new Exception('Tidak dapat menambahkan diri sendiri.');
    }

    updateData(
        'peers.json',

        function (&$peers) use ($peer) {

            // Hilangkan data lama dengan ID atau alamat sama.
            $peers = array_values(array_filter(
                $peers,
                function ($existing) use ($peer) {
                    return
                        $existing['id'] !== $peer['id'] &&
                        $existing['address'] !== $peer['address'];
                }
            ));

            $peers[] = $peer;
        }
    );

    return $peer;
}

function addPeer($address) {
    $profile = getProfile();

    if (empty($profile['id'])) {
        throw new Exception('Buat profil terlebih dahulu.');
    }

    $address = normalizeAddress($address);

    if ($address === $profile['address']) {
        throw new Exception('Alamat tersebut adalah alamat sendiri.');
    }

    $response = sendRequest(
        $address,
        'hello',
        $profile
    );

    if (
        empty($response['success']) ||
        empty($response['profile'])
    ) {
        throw new Exception(
            'Peer tidak dapat dihubungi atau belum membuat profil.'
        );
    }

    $peer = $response['profile'];

    $peer['address'] = $address;

    return registerPeer($peer);
}