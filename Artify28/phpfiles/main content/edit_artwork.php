<?php

require __DIR__ . '/db.php';

const FALLBACK_PAGE = 'dashboard.php';

const ALLOWED_CATEGORIES = ['Chibi', 'Pixel Art', 'Fullbody'];
const ALLOWED_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];
const MAX_SIZE = 10 * 1024 * 1024;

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
    error_log('edit_artwork.php: ' . $reason);
    back('error');
}

function artwork_file(string $path): ?string
{
    if (strpos($path, 'uploads/artworks/') !== 0) {
        return null;
    }

    return __DIR__ . '/uploads/artworks/' . basename($path);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('not a POST request');
}

$id          = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$title       = trim($_POST['title'] ?? '');
$category    = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');

if (!$id) {
    fail('invalid id');
}

if ($title === '' || mb_strlen($title) > 120) {
    fail('invalid title');
}

if (!in_array($category, ALLOWED_CATEGORIES, true)) {
    fail('invalid category: ' . $category);
}

$newFile = null;
$newPath = null;

try {
    $pdo = db();

    $stmt = $pdo->prepare('SELECT image_path FROM artworks WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        fail('artwork not found: ' . $id);
    }


    $hasNewImage = isset($_FILES['artwork'])
        && $_FILES['artwork']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($hasNewImage) {
        if ($_FILES['artwork']['error'] !== UPLOAD_ERR_OK) {
            fail('upload error code ' . $_FILES['artwork']['error']);
        }

        if ($_FILES['artwork']['size'] > MAX_SIZE) {
            fail('file larger than 10 MB');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['artwork']['tmp_name']);

        if (!isset(ALLOWED_TYPES[$mime])) {
            fail('file type not allowed: ' . $mime);
        }

        $folder = __DIR__ . '/uploads/artworks';

        if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
            fail('could not create uploads folder');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . ALLOWED_TYPES[$mime];
        $newFile  = $folder . '/' . $fileName;

        if (!move_uploaded_file($_FILES['artwork']['tmp_name'], $newFile)) {
            fail('could not save the new image');
        }

        $newPath = 'uploads/artworks/' . $fileName;
    }

    if ($newPath !== null) {
        $update = $pdo->prepare(
            'UPDATE artworks
            SET title = :title, category = :category,
                description = :description, image_path = :image_path
            WHERE id = :id'
        );
        $update->execute([
            ':title'       => $title,
            ':category'    => $category,
            ':description' => $description,
            ':image_path'  => $newPath,
            ':id'          => $id,
        ]);
    } else {
        $update = $pdo->prepare(
            'UPDATE artworks
            SET title = :title, category = :category, description = :description
            WHERE id = :id'
        );
        $update->execute([
            ':title'       => $title,
            ':category'    => $category,
            ':description' => $description,
            ':id'          => $id,
        ]);
    }

    // Remove the old image only after the database was updated
    if ($newPath !== null) {
        $old = artwork_file($row['image_path']);

        if ($old && is_file($old)) {
            @unlink($old);
        }
    }
} catch (Throwable $e) {
    if ($newFile && is_file($newFile)) {
        @unlink($newFile);
    }

    fail('database error: ' . $e->getMessage());
}

back('updated');