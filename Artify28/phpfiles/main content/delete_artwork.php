<?php

require __DIR__ . '/db.php';

const FALLBACK_PAGE = 'dashboard.php';

function back(string $status): void
{
    $target  = FALLBACK_PAGE . '?upload=' . $status;
    $referer = $_SERVER['HTTP_REFERER'] ?? '';

    if ($referer !== '') {
        $parts    = parse_url($referer);
        $thisHost = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];

        if (($parts['host'] ?? '') === $thisHost) {
            $query = [];
            parse_str($parts['query'] ?? '', $query);
            $query['upload'] = $status;

            $target = ($parts['path'] ?? '/') . '?' . http_build_query($query);
        }
    }

    header('Location: ' . $target);
    exit;
}

function fail(string $reason): void
{
    error_log('delete_artwork.php: ' . $reason);
    back('error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('not a POST request');
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id) {
    fail('invalid id');
}

try {
    $pdo = db();

    $stmt = $pdo->prepare('SELECT image_path FROM artworks WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        fail('artwork not found: ' . $id);
    }

    $delete = $pdo->prepare('DELETE FROM artworks WHERE id = :id');
    $delete->execute([':id' => $id]);

    if (strpos($row['image_path'], 'uploads/artworks/') === 0) {
        $file = __DIR__ . '/uploads/artworks/' . basename($row['image_path']);

        if (is_file($file)) {
            @unlink($file);
        }
    }
} catch (Throwable $e) {
    fail('database error: ' . $e->getMessage());
}

back('deleted');