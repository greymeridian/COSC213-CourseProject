<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/blizzard.php';

$limit = filter_var(
    $argv[1] ?? '100',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 10000]]
);

if ($limit === false) {
    fwrite(STDERR, "Usage: php collect_items.php [1-10000]\n");
    exit(1);
}

$start = microtime(true);

try {
    $connection = db();
    $client = new BlizzardClient();

    $pending = $connection->prepare(
        "SELECT item_id
         FROM items
         WHERE metadata_status = 'pending'
            OR (
                metadata_status = 'error'
                AND metadata_checked_at <
                    UTC_TIMESTAMP() - INTERVAL 1 HOUR
            )
         ORDER BY item_id
         LIMIT ?"
    );

    $pending->bind_param('i', $limit);
    $pending->execute();

    $items = $pending->get_result()->fetch_all(MYSQLI_ASSOC);
    $pending->close();

    $class = $connection->prepare(
        'INSERT INTO item_classes (class_id, name)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE name = ?'
    );

    $subclass = $connection->prepare(
        'INSERT INTO item_subclasses (
            class_id, subclass_id, name
         ) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE name = ?'
    );

    $update = $connection->prepare(
        "UPDATE items SET
            name = ?,
            quality = ?,
            item_level = ?,
            required_level = ?,
            class_id = ?,
            subclass_id = ?,
            purchase_price = ?,
            sell_price = ?,
            is_equippable = ?,
            is_stackable = ?,
            description = ?,
            icon_url = ?,
            metadata_status = 'available',
            metadata_checked_at = UTC_TIMESTAMP(),
            media_checked_at = UTC_TIMESTAMP()
         WHERE item_id = ?"
    );

    $status = $connection->prepare(
        'UPDATE items SET
            metadata_status = ?,
            metadata_checked_at = UTC_TIMESTAMP()
         WHERE item_id = ?'
    );

    $available = 0;
    $unavailable = 0;
    $errors = 0;

    echo "Items selected: " . count($items) . PHP_EOL;

    foreach ($items as $row) {
        $itemId = (int) $row['item_id'];

        try {
            $response = $client->getJson(
                "/data/wow/item/$itemId",
                'static'
            );

            if ($response['status'] === 404) {
                $state = 'unavailable';
                $status->bind_param('si', $state, $itemId);
                $status->execute();

                $unavailable++;
                echo "$itemId: unavailable\n";
                continue;
            }

            if ($response['status'] !== 200) {
                throw new RuntimeException(
                    'Metadata HTTP ' . $response['status']
                );
            }

            $data = $response['data'];

            if (
                ($data['id'] ?? null) !== $itemId ||
                !isset(
                    $data['name'],
                    $data['item_class']['id'],
                    $data['item_class']['name'],
                    $data['item_subclass']['id'],
                    $data['item_subclass']['name']
                )
            ) {
                throw new RuntimeException(
                    'Invalid item metadata.'
                );
            }

            $name = $data['name'];
            $quality = $data['quality']['type'] ?? null;
            $itemLevel = $data['level'] ?? null;
            $requiredLevel = $data['required_level'] ?? null;

            $classId = $data['item_class']['id'];
            $className = $data['item_class']['name'];

            $subclassId = $data['item_subclass']['id'];
            $subclassName = $data['item_subclass']['name'];

            $purchasePrice = $data['purchase_price'] ?? null;
            $sellPrice = $data['sell_price'] ?? null;

            $equippable = isset($data['is_equippable'])
                ? (int) $data['is_equippable']
                : null;

            $stackable = isset($data['is_stackable'])
                ? (int) $data['is_stackable']
                : null;

            $description = $data['description'] ?? null;
            $icon = null;

            $mediaId = $data['media']['id'] ?? $itemId;

            $media = $client->getJson(
                "/data/wow/media/item/$mediaId",
                'static'
            );

            if ($media['status'] === 200) {
                foreach ($media['data']['assets'] ?? [] as $asset) {
                    if (($asset['key'] ?? '') === 'icon') {
                        $url = $asset['value'] ?? '';

                        if (
                            filter_var($url, FILTER_VALIDATE_URL) &&
                            parse_url($url, PHP_URL_SCHEME) === 'https' &&
                            parse_url($url, PHP_URL_HOST) ===
                                'render.worldofwarcraft.com'
                        ) {
                            $icon = $url;
                        }

                        break;
                    }
                }
            } elseif ($media['status'] !== 404) {
                throw new RuntimeException(
                    'Media HTTP ' . $media['status']
                );
            }

            $connection->begin_transaction();

            try {
                $class->bind_param(
                    'iss',
                    $classId,
                    $className,
                    $className
                );

                $class->execute();

                $subclass->bind_param(
                    'iiss',
                    $classId,
                    $subclassId,
                    $subclassName,
                    $subclassName
                );

                $subclass->execute();

                $update->bind_param(
                    'ssiiiiiiiissi',
                    $name,
                    $quality,
                    $itemLevel,
                    $requiredLevel,
                    $classId,
                    $subclassId,
                    $purchasePrice,
                    $sellPrice,
                    $equippable,
                    $stackable,
                    $description,
                    $icon,
                    $itemId
                );

                $update->execute();

                $connection->commit();
            } catch (Throwable $error) {
                $connection->rollback();
                throw $error;
            }

            $available++;

            echo "$itemId: $name\n";

        } catch (Throwable $error) {
            $state = 'error';

            $status->bind_param('si', $state, $itemId);
            $status->execute();

            $errors++;

            fwrite(
                STDERR,
                "$itemId: " . $error->getMessage() . PHP_EOL
            );

            if ($errors >= 5) {
                fwrite(STDERR, "Error threshold reached.\n");
                break;
            }
        } finally {
            // Limit sustained API request frequency.
            usleep(100000);
        }
    }

    echo "\nCollection summary\n";
    echo "Available: $available\n";
    echo "Unavailable: $unavailable\n";
    echo "Errors: $errors\n";

    printf(
        "Peak PHP memory: %.2f MiB\n",
        memory_get_peak_usage(true) / 1048576
    );

    printf(
        "Execution time: %.2f seconds\n",
        microtime(true) - $start
    );

    exit($errors > 0 ? 1 : 0);

} catch (Throwable $error) {
    fwrite(
        STDERR,
        'Collection failed: ' . $error->getMessage() . PHP_EOL
    );

    exit(1);
}
