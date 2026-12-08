<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function attachmentDirectory(): string
{
    return dirname(__DIR__, 2) . '/storage/uploads';
}

/**
 * Validates a stored attachment filename before resolving its path.
 */
function attachmentPath(string $filename): string
{
    if (!preg_match('/^[a-f0-9]{64}\.(png|jpg|webp)$/D', $filename)) {
        throw new InvalidArgumentException('Invalid attachment filename.');
    }

    return attachmentDirectory() . '/' . $filename;
}

/**
 * Stores a validated screenshot against an owned transaction.
 */
function storeAttachment(
    int $userId,
    int $tradeId,
    array $file
): void {
    $connection = db();

    $stmt = $connection->prepare(
        'SELECT trade_id
         FROM trades
         WHERE trade_id = ?
           AND user_id = ?'
    );

    $stmt->bind_param('ii', $tradeId, $userId);
    $stmt->execute();

    $owned = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($owned === null) {
        throw new InvalidArgumentException('Transaction not found.');
    }

    if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Screenshot upload failed.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';

    if (
        !is_string($temporaryPath) ||
        !is_uploaded_file($temporaryPath)
    ) {
        throw new InvalidArgumentException('Invalid uploaded file.');
    }

    $size = filesize($temporaryPath);

    if ($size === false || $size < 1 || $size > 2097152) {
        throw new InvalidArgumentException(
            'Screenshots must not exceed 2 MB.'
        );
    }

    $originalName = basename(
        str_replace('\\', '/', (string) ($file['name'] ?? ''))
    );

    if ($originalName === '' || strlen($originalName) > 255) {
        throw new InvalidArgumentException('Invalid screenshot name.');
    }

    $allowed = [
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp']
    ];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);

    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    if (
        !isset($allowed[$mime]) ||
        !in_array($extension, $allowed[$mime], true)
    ) {
        throw new InvalidArgumentException(
            'Only PNG, JPEG and WebP screenshots are accepted.'
        );
    }

    $image = @getimagesize($temporaryPath);

    if ($image === false || $image['mime'] !== $mime) {
        throw new InvalidArgumentException('Invalid screenshot image.');
    }

    $filename = bin2hex(random_bytes(32))
        . '.'
        . $allowed[$mime][0];

    $destination = attachmentPath($filename);

    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('Unable to store screenshot.');
    }

    try {
        if (!chmod($destination, 0600)) {
            throw new RuntimeException(
                'Unable to secure screenshot permissions.'
            );
        }

        $stmt = $connection->prepare(
            'INSERT INTO trade_attachments (
                trade_id,
                original_name,
                file_path,
                mime_type,
                file_size
             )
             SELECT trade_id, ?, ?, ?, ?
             FROM trades
             WHERE trade_id = ?
               AND user_id = ?'
        );

        $stmt->bind_param(
            'sssiii',
            $originalName,
            $filename,
            $mime,
            $size,
            $tradeId,
            $userId
        );

        $stmt->execute();

        $inserted = $stmt->affected_rows;

        $stmt->close();

        if ($inserted !== 1) {
            throw new RuntimeException('Unable to register screenshot.');
        }
    } catch (Throwable $error) {
        unlink($destination);

        throw $error;
    }
}

/**
 * Retrieves an attachment only when its transaction belongs to the user.
 */
function getOwnedAttachment(
    int $userId,
    int $attachmentId
): ?array {
    $stmt = db()->prepare(
        'SELECT a.*
         FROM trade_attachments a
         JOIN trades t ON a.trade_id = t.trade_id
         WHERE a.attachment_id = ?
           AND t.user_id = ?'
    );

    $stmt->bind_param('ii', $attachmentId, $userId);
    $stmt->execute();

    $attachment = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $attachment;
}

/**
 * Returns attachments belonging to an owned transaction.
 */
function getTradeAttachments(
    int $userId,
    int $tradeId
): array {
    $stmt = db()->prepare(
        'SELECT a.*
         FROM trade_attachments a
         JOIN trades t ON a.trade_id = t.trade_id
         WHERE t.trade_id = ?
           AND t.user_id = ?
         ORDER BY a.uploaded_at, a.attachment_id'
    );

    $stmt->bind_param('ii', $tradeId, $userId);
    $stmt->execute();

    $attachments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $attachments;
}

/**
 * Removes a private attachment file after its database record is deleted.
 */
function removeAttachmentFile(string $filename): void
{
    $path = attachmentPath($filename);

    if (is_file($path) && !unlink($path)) {
        error_log('Unable to remove attachment: ' . $filename);
    }
}

/**
 * Deletes an attachment belonging to an owned transaction.
 */
function deleteAttachment(
    int $userId,
    int $tradeId,
    int $attachmentId
): void {
    $attachment = getOwnedAttachment($userId, $attachmentId);

    if (
        $attachment === null ||
        (int) $attachment['trade_id'] !== $tradeId
    ) {
        throw new InvalidArgumentException('Attachment not found.');
    }

    $stmt = db()->prepare(
        'DELETE a
         FROM trade_attachments a
         JOIN trades t ON a.trade_id = t.trade_id
         WHERE a.attachment_id = ?
           AND t.trade_id = ?
           AND t.user_id = ?'
    );

    $stmt->bind_param(
        'iii',
        $attachmentId,
        $tradeId,
        $userId
    );

    $stmt->execute();

    $deleted = $stmt->affected_rows;

    $stmt->close();

    if ($deleted === 1) {
        removeAttachmentFile($attachment['file_path']);
    }
}
