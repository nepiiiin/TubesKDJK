<?php

require_once __DIR__ . '/storage.php';

function normalizeAddress($address) {
    $address = trim($address);

    if (strpos($address, 'http://') !== 0) {
        $address = 'http://' . $address;
    }

    $parts = parse_url($address);

    if ($parts === false) {
        throw new Exception('Alamat tidak valid.');
    }

    $ip = $parts['host'] ?? '';
    $port = $parts['port'] ?? 80;

    if (!filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_IPV4
    )) {
        throw new Exception('IPv4 tidak valid.');
    }

    $o = array_map('intval', explode('.', $ip));

    $local =
        $o[0] === 127 ||
        $o[0] === 10 ||
        ($o[0] === 192 && $o[1] === 168) ||
        ($o[0] === 172 &&
         $o[1] >= 16 && $o[1] <= 31);

    if (!$local || $port < 1 || $port > 65535) {
        throw new Exception(
            'Gunakan alamat IP lokal dan port yang valid.'
        );
    }

    if (
        ($parts['scheme'] ?? '') !== 'http' ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        isset($parts['query']) ||
        isset($parts['fragment']) ||
        !in_array($parts['path'] ?? '', ['', '/'], true)
    ) {
        throw new Exception('Format alamat tidak valid.');
    }

    return "http://$ip:$port";
}

function sendRequest($address, $action, $data) {
    $address = normalizeAddress($address);

    $url = $address . APP_PATH .
        '/api/index.php?action=' . $action;

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_POST => true,

        CURLOPT_POSTFIELDS => json_encode(
            $data,
            JSON_THROW_ON_ERROR
        ),

        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],

        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => REQUEST_TIMEOUT,
        CURLOPT_TIMEOUT => REQUEST_TIMEOUT,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROXY => ''
    ]);

    $response = curl_exec($curl);

    $status = curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );

    curl_close($curl);

    if ($response === false || $status !== 200) {
        return ['success' => false];
    }

    return json_decode($response, true)
        ?? ['success' => false];
}

function flushOutbox() {
    $lock = fopen(DATA_DIR . '/flush.lock', 'c+');

    if (!$lock) {
        return 0;
    }

    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        fclose($lock);
        return 0;
    }

    try {
        // Kirim satu antrean per request agar
        // server tidak terlalu lama terblokir.
        $jobs = array_slice(
            readData('outbox.json'),
            0,
            1
        );

        $completed = [];

        foreach ($jobs as $job) {
            try {
                $result = sendRequest(
                    $job['address'],
                    'message',
                    $job['payload']
                );

                if (!empty($result['success'])) {
                    $completed[] = $job['id'];
                }

            } catch (Throwable $e) {
                // Dicoba kembali pada polling berikutnya.
            }
        }

        updateData(
            'outbox.json',
            function (&$data) use ($completed, $jobs) {
                $attempted = array_column($jobs, 'id');

                $remaining = [];
                $retry = [];

                foreach ($data as $job) {
                    if (in_array(
                        $job['id'],
                        $completed,
                        true
                    )) {
                        continue;
                    }

                    if (in_array(
                        $job['id'],
                        $attempted,
                        true
                    )) {
                        $retry[] = $job;
                    } else {
                        $remaining[] = $job;
                    }
                }

                $data = array_merge($remaining, $retry);
            }
        );

        return count($completed);

    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}