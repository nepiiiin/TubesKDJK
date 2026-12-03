<?php

require_once __DIR__ . '/messages.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$action = $_GET['action'] ?? 'state';
$method = $_SERVER['REQUEST_METHOD'];

try {
    $raw = file_get_contents('php://input');

    $input = $raw === ''
        ? []
        : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    if (!is_array($input)) {
        throw new Exception('Input tidak valid.');
    }

    // Endpoint selain hello dan message
    // hanya dapat diakses dari perangkat sendiri.
    $remoteActions = ['hello', 'message'];

    if (
        !in_array($action, $remoteActions, true) &&
        !in_array(
            $_SERVER['REMOTE_ADDR'] ?? '',
            ['127.0.0.1', '::1'],
            true
        )
    ) {
        http_response_code(403);

        echo json_encode([
            'success' => false,
            'error' => 'Buka aplikasi melalui localhost.'
        ]);

        exit;
    }

    $getActions = ['state', 'device'];

    if (
        (in_array($action, $getActions, true) &&
         $method !== 'GET') ||

        (!in_array($action, $getActions, true) &&
         $method !== 'POST')
    ) {
        http_response_code(405);

        echo json_encode([
            'success' => false,
            'error' => 'HTTP method tidak sesuai.'
        ]);

        exit;
    }

    switch ($action) {

        case 'device':
            $result = [
                'address' => detectAddress()
            ];
            break;

        case 'profile':
            $result = [
                'profile' => setProfile($input)
            ];
            break;

        case 'add_peer':
            $result = [
                'peer' => addPeer($input['address'] ?? '')
            ];
            break;

        case 'hello':
            $profile = getProfile();

            if (empty($profile['id'])) {
                throw new Exception('Peer belum membuat profil.');
            }

            registerPeer($input);

            $result = [
                'profile' => $profile
            ];
            break;

        case 'send':
            $result = [
                'message' => createMessage($input)
            ];
            break;

        case 'message':
            $result = [
                'stored' => receiveMessage($input)
            ];
            break;

        case 'flush':
            $result = [
                'sent' => flushOutbox()
            ];
            break;

        case 'state':
            $result = [
                'profile' => getProfile(),
                'peers' => getPeers(),
                'messages' => getMessages(),
                'pending' => count(readData('outbox.json'))
            ];
            break;

        default:
            throw new Exception('Action tidak ditemukan.');
    }

    echo json_encode(
        array_merge(['success' => true], $result),
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}