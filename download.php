<?php
require_once __DIR__ . '/config.php';

$token = $_GET['token'] ?? '';
if (!$token) { http_response_code(400); die('Missing token'); }

$stmt = $db->prepare("SELECT * FROM files WHERE token = ?");
$stmt->execute([$token]);
$file = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$file) { http_response_code(404); die('File not found'); }
if ($file['expires_at'] && strtotime($file['expires_at']) < time()) { http_response_code(410); die('Link expired'); }

$path = UPLOAD_DIR . $file['stored_name'];
if (!file_exists($path)) { http_response_code(404); die('File missing from storage'); }

// Track download
$stmt = $db->prepare("UPDATE files SET downloads = downloads + 1 WHERE id = ?");
$stmt->execute([$file['id']]);

header('Content-Type: ' . $file['mime_type']);
header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
header('Content-Length: ' . $file['size']);
header('Cache-Control: no-cache');
readfile($path);
exit;
