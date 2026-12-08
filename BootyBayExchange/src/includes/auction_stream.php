<?php

declare(strict_types=1);

/**
 * Reads individual auction objects from a Blizzard JSON response
 * without decoding the entire inventory into memory.
 *
 * The verified API response contains a top-level auctions array.
 */
function streamAuctions($stream): Generator
{
    if (!is_resource($stream)) {
        throw new InvalidArgumentException(
            'Invalid auction response stream.'
        );
    }

    rewind($stream);

    $prefix = '';
    $found = false;

    // Locate the auctions array before processing its objects.
    while (!feof($stream)) {
        $chunk = fread($stream, 8192);

        if ($chunk === false) {
            throw new RuntimeException(
                'Unable to read auction response.'
            );
        }

        $prefix .= $chunk;

        if (preg_match(
            '/"auctions"\s*:\s*\[/',
            $prefix,
            $match,
            PREG_OFFSET_CAPTURE
        )) {
            $offset = $match[0][1] + strlen($match[0][0]);

            $buffer = substr($prefix, $offset);
            $found = true;
            break;
        }

        if (strlen($prefix) > 1048576) {
            throw new RuntimeException(
                'Auction array not found in response header.'
            );
        }
    }

    if (!$found) {
        throw new RuntimeException(
            'Auction array is missing.'
        );
    }

    unset($prefix);

    $object = '';
    $depth = 0;
    $inString = false;
    $escaped = false;
    $expectObject = true;
    $allowEnd = true;

    while (true) {
        $length = strlen($buffer);

        for ($i = 0; $i < $length; $i++) {
            $char = $buffer[$i];

            if ($depth === 0) {
                if (ctype_space($char)) {
                    continue;
                }

                if ($char === ']' && $allowEnd) {
                    return;
                }

                if ($char === ',' && !$expectObject) {
                    $expectObject = true;
                    $allowEnd = false;
                    continue;
                }

                if ($char !== '{' || !$expectObject) {
                    throw new RuntimeException(
                        'Unexpected auction array content.'
                    );
                }

                $object = '{';
                $depth = 1;
                $inString = false;
                $escaped = false;

                continue;
            }

            $object .= $char;

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;

                if ($depth === 0) {
                    $auction = json_decode(
                        $object,
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    $object = '';
                    $expectObject = false;
                    $allowEnd = true;

                    yield $auction;
                }
            }
        }

        if (feof($stream)) {
            break;
        }

        $buffer = fread($stream, 8192);

        if ($buffer === false) {
            throw new RuntimeException(
                'Unable to read auction response.'
            );
        }
    }

    throw new RuntimeException(
        'Auction response ended unexpectedly.'
    );
}
