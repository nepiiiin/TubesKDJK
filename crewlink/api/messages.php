<?php

require_once __DIR__ . '/peers.php';

function getMessages() {
    return readData('messages.json');
}

function storeMessage($message) {
    return updateData(
        'messages.json',

        function (&$messages) use ($message) {

            foreach ($messages as $existing) {
                if ($existing['id'] === $message['id']) {
                    return false;
                }
            }

            $messages[] = $message;

            return true;
        }
    );
}

function queueMessage($message, $exceptId = null) {
    $profile = getProfile();
    $peers = getPeers();

    updateData(
        'outbox.json',

        function (&$outbox) use (
            $message,
            $exceptId,
            $profile,
            $peers
        ) {

            foreach ($peers as $peer) {

                if (
                    $peer['id'] === $exceptId ||
                    $peer['id'] === $message['sender_id']
                ) {
                    continue;
                }

                $outbox[] = [
                    'id' => bin2hex(random_bytes(16)),
                    'address' => $peer['address'],

                    'payload' => [
                        'message' => $message,
                        'from_peer' => $profile['id']
                    ]
                ];
            }
        }
    );
}

function createMessage($data) {
    $profile = getProfile();

    if (empty($profile['id'])) {
        throw new Exception('Buat profil terlebih dahulu.');
    }

    if (empty(getPeers())) {
        throw new Exception('Tambahkan peer terlebih dahulu.');
    }

    $text = trim($data['message'] ?? '');
    $type = $data['type'] ?? 'normal';

    if ($text === '' || strlen($text) > 2000) {
        throw new Exception('Isi pesan tidak valid.');
    }

    if (!in_array(
        $type,
        ['normal', 'urgent', 'announcement'],
        true
    )) {
        throw new Exception('Tipe pesan tidak valid.');
    }

    $message = [
        'id' => bin2hex(random_bytes(16)),
        'sender_id' => $profile['id'],
        'sender' => $profile['name'],
        'division' => $profile['division'],
        'message' => $text,
        'type' => $type,
        'timestamp' => date('c')
    ];

    storeMessage($message);

    queueMessage($message);

    return $message;
}

function receiveMessage($data) {
    $message = $data['message'] ?? [];

    $required = [
        'id',
        'sender_id',
        'sender',
        'division',
        'message',
        'type',
        'timestamp'
    ];

    foreach ($required as $field) {
        if (
            !isset($message[$field]) ||
            !is_string($message[$field]) ||
            $message[$field] === ''
        ) {
            throw new Exception('Format pesan tidak lengkap.');
        }
    }

    if (
        !in_array(
            $message['type'],
            ['normal', 'urgent', 'announcement'],
            true
        ) ||
        strlen($message['message']) > 2000 ||
        !preg_match('/^[a-f0-9]{32}$/', $message['id']) ||
        strtotime($message['timestamp']) === false
    ) {
        throw new Exception('Pesan tidak valid.');
    }

    $fromPeer = $data['from_peer'] ?? '';

    $known = false;

    foreach (getPeers() as $peer) {
        if ($peer['id'] === $fromPeer) {
            $known = true;
            break;
        }
    }

    if (!$known) {
        throw new Exception('Peer pengirim belum terdaftar.');
    }

    // Hentikan proses jika ID sudah pernah diterima.
    if (!storeMessage($message)) {
        return false;
    }

    // Teruskan pesan ke peer lainnya.
    queueMessage($message, $fromPeer);

    return true;
}