<?php

declare(strict_types=1);

/**
 * Escapes values for safe HTML output.
 */
function escape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Redirects to an internal application page.
 */
function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

/**
 * Formats copper values as gold, silver and copper.
 */
function formatMoney(int|float|string|null $amount): string
{
    if ($amount === null) {
        return 'N/A';
    }

    $copper = (int) round((float) $amount);
    $negative = $copper < 0;

    $copper = abs($copper);

    $gold = intdiv($copper, 10000);
    $silver = intdiv($copper % 10000, 100);
    $remaining = $copper % 100;

    return ($negative ? '-' : '')
        . number_format($gold) . 'g '
        . $silver . 's '
        . $remaining . 'c';
}

/**
 * Converts gold, silver and copper into total copper.
 */
function toCopper(int $gold, int $silver, int $copper): int
{
    if (
        $gold < 0 ||
        $gold > 1000000000 ||
        $silver < 0 || $silver > 99 ||
        $copper < 0 || $copper > 99
    ) {
        throw new InvalidArgumentException(
            'Invalid currency amount.'
        );
    }

    return $gold * 10000 + $silver * 100 + $copper;
}
