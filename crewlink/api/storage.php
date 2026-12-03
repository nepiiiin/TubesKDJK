<?php

require_once __DIR__ . '/../config.php';

function readData($file) {
    $fp = fopen(DATA_DIR . '/' . $file, 'c+');

    if (!$fp) {
        throw new Exception('Gagal membuka file.');
    }

    try {
        if (!flock($fp, LOCK_SH)) {
            throw new Exception('File gagal dikunci.');
        }

        rewind($fp);

        $raw = stream_get_contents($fp);

        return trim($raw) === ''
            ? []
            : json_decode(
                $raw,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function updateData($file, $callback) {
    $fp = fopen(DATA_DIR . '/' . $file, 'c+');

    if (!$fp) {
        throw new Exception('Gagal membuka file.');
    }

    try {
        if (!flock($fp, LOCK_EX)) {
            throw new Exception('File gagal dikunci.');
        }

        rewind($fp);

        $raw = stream_get_contents($fp);

        $data = trim($raw) === ''
            ? []
            : json_decode(
                $raw,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

        $result = $callback($data);

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_THROW_ON_ERROR
        );

        rewind($fp);

        if (!ftruncate($fp, 0)) {
            throw new Exception('Gagal memperbarui file.');
        }

        if (fwrite($fp, $json) !== strlen($json)) {
            throw new Exception('Gagal menyimpan data.');
        }

        fflush($fp);

        return $result;

    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function saveData($file, $data) {
    return updateData(
        $file,
        function (&$old) use ($data) {
            $old = $data;
            return true;
        }
    );
}