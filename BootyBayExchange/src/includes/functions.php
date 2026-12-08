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

    $copper = is_int($amount)
        ? $amount
        : (is_string($amount) && preg_match('/^-?[0-9]+$/D', $amount)
            ? (int) $amount
            : (int) round((float) $amount));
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

/**
 * Converts submitted WoW denominations into integer copper.
 */
function parseMoneyFields(
    mixed $value,
    int $maximumGold,
    bool $optional = false
): ?int {
    if (is_array($value) === false) {
        throw new InvalidArgumentException(
            'Invalid monetary amount.'
        );
    }

    $gold = $value['gold'] ?? '';
    $silver = $value['silver'] ?? '';
    $copper = $value['copper'] ?? '';

    if (
        $optional &&
        $gold === '' &&
        $silver === '' &&
        $copper === ''
    ) {
        return null;
    }

    foreach ([$gold, $silver, $copper] as $part) {
        if (
            is_string($part) === false ||
            preg_match('/^[0-9]{0,10}$/D', $part) !== 1
        ) {
            throw new InvalidArgumentException(
                'Currency denominations must be whole numbers.'
            );
        }
    }

    if (
        (int) $gold > $maximumGold ||
        (int) $silver > 99 ||
        (int) $copper > 99
    ) {
        throw new InvalidArgumentException(
            'Currency denomination exceeds its supported limit.'
        );
    }

    return toCopper(
        (int) $gold,
        (int) $silver,
        (int) $copper
    );
}

/**
 * Renders editable gold, silver and copper denominations.
 */
function moneyFields(
    string $name,
    int|string|null $value,
    int $maximumGold
): void {
    $amount = (int) $value;

    $parts = [
        'gold' => intdiv($amount, 10000),
        'silver' => intdiv($amount % 10000, 100),
        'copper' => $amount % 100
    ];

    echo '<div class="money-fields">';

    foreach ($parts as $part => $number) {
        $maximum = $part === 'gold' ? $maximumGold : 99;

        echo '<label>';
        echo escape(ucfirst($part));
        echo '<input type="number" name="'
            . escape($name . '[' . $part . ']')
            . '" min="0" max="' . $maximum
            . '" step="1" value="'
            . escape($value === null ? '' : (string) $number)
            . '">';
        echo '</label>';
    }

    echo '</div>';
}
