<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'POST only'], 405);

$action = $_POST['action'] ?? 'upload';

// === UPLOAD ===
if ($action === 'upload') {
    if (empty($_FILES['files'])) jsonResponse(['error' => 'No files'], 400);

    $results = [];
    $files = $_FILES['files'];
    $count = is_array($files['name']) ? count($files['name']) : 1;

    for ($i = 0; $i < $count; $i++) {
        $name = is_array($files['name']) ? $files['name'][$i] : $files['name'];
        $tmp = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
        $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];
        $err = is_array($files['error']) ? $files['error'][$i] : $files['error'];

        if ($err !== UPLOAD_ERR_OK) { $results[] = ['name' => $name, 'error' => 'Upload failed']; continue; }
        if ($size > MAX_FILE_SIZE) { $results[] = ['name' => $name, 'error' => 'File too large (max 10MB)']; continue; }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXT)) { $results[] = ['name' => $name, 'error' => 'Type not allowed']; continue; }

        $mime = mime_content_type($tmp);
        if (!in_array($mime, ALLOWED_TYPES)) { $results[] = ['name' => $name, 'error' => 'Invalid MIME type']; continue; }

        $token = generateToken();
        $stored = $token . '.' . $ext;
        $expiry = $_POST['expiry'] ?? '';

        if (move_uploaded_file($tmp, UPLOAD_DIR . $stored)) {
            $stmt = $db->prepare("INSERT INTO files (original_name, stored_name, mime_type, size, token, expires_at) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$name, $stored, $mime, $size, $token, $expiry ?: null]);
            $results[] = ['name' => $name, 'token' => $token, 'size' => formatSize($size), 'success' => true];
        } else {
            $results[] = ['name' => $name, 'error' => 'Move failed'];
        }
    }
    jsonResponse(['results' => $results]);
}

// === LIST FILES ===
if ($action === 'list') {
    $rows = [];
    $stmt = $db->query("SELECT id, original_name, mime_type, size, token, downloads, expires_at, created_at FROM files ORDER BY created_at DESC");
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $r['size_fmt'] = formatSize($r['size']);
        $r['expired'] = $r['expires_at'] && strtotime($r['expires_at']) < time();
        $rows[] = $r;
    }
    jsonResponse(['files' => $rows]);
}

// === DELETE ===
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare("SELECT stored_name FROM files WHERE id = ?");
    $stmt->execute([$id]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        @unlink(UPLOAD_DIR . $r['stored_name']);
        $stmt = $db->prepare("DELETE FROM files WHERE id = ?");
        $stmt->execute([$id]);
    }
    jsonResponse(['success' => true]);
}

// === UPDATE EXPIRY ===
if ($action === 'set_expiry') {
    $id = intval($_POST['id'] ?? 0);
    $expiry = $_POST['expires_at'] ?? '';
    $stmt = $db->prepare("UPDATE files SET expires_at = ? WHERE id = ?");
    $stmt->execute([$expiry ?: null, $id]);
    jsonResponse(['success' => true]);
}

jsonResponse(['error' => 'Unknown action'], 400);
