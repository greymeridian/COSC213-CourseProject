<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/attachments.php';

$accountId = requireLogin();

$attachmentId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$attachmentId || $attachmentId < 1) {
    http_response_code(400);
    exit('Invalid attachment.');
}

$attachment = getOwnedAttachment(
    $accountId,
    $attachmentId
);

if ($attachment === null) {
    http_response_code(404);
    exit('Attachment not found.');
}

$path = attachmentPath($attachment['file_path']);

if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('Attachment file not found.');
}

$allowedTypes = [
    'image/png',
    'image/jpeg',
    'image/webp'
];

if (!in_array($attachment['mime_type'], $allowedTypes, true)) {
    http_response_code(415);
    exit('Unsupported attachment type.');
}

$stream = fopen($path, 'rb');

if ($stream === false) {
    http_response_code(404);
    exit('Attachment file not found.');
}

session_write_close();

header('Content-Type: ' . $attachment['mime_type']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'none'");
header(
    "Content-Disposition: inline; filename*=UTF-8''"
    . rawurlencode($attachment['original_name'])
);

fpassthru($stream);

fclose($stream);

exit;
