#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "$(realpath "$0")")/.."

exec 9>/run/lock/bootybayexchange-collector.lock

if flock -n 9; then
    echo "Market collection started: $(date -u)"
else
    echo "Another collection cycle is already running."
    exit 0
fi

check_disk() {
    local available

    available=$(df -Pk /var/lib/mysql | awk 'NR == 2 {print $4}')

    if (( available < 5242880 )); then
        echo "Collection stopped: less than 5 GiB available." >&2
        exit 1
    fi
}

check_disk

markets=$(docker compose exec -T --user www-data web php -r '
    require "/var/www/html/includes/db.php";

    $rows = db()->query(
        "SELECT ruleset_id, auction_house_id
         FROM markets
         ORDER BY market_id"
    );

    while ($row = $rows->fetch_assoc()) {
        echo $row["ruleset_id"], " ",
             $row["auction_house_id"], PHP_EOL;
    }
')

if [[ -z "$markets" ]]; then
    echo "No market mappings found." >&2
    exit 1
fi

successful=0
failed=0

while read -r ruleset auction_house; do
    for listing_type in commodity auction; do
        check_disk

        echo
        echo "Collecting: $ruleset/$auction_house/$listing_type"

        if docker compose exec -T --user www-data web \
            php /var/www/html/scripts/collect_market.php \
            "$ruleset" "$auction_house" "$listing_type"
        then
            successful=$((successful + 1))
        else
            failed=$((failed + 1))
        fi
    done
done <<< "$markets"

check_disk

echo
echo "Collecting pending item metadata."

if docker compose exec -T --user www-data web \
    php /var/www/html/scripts/collect_items.php 100
then
    echo "Metadata collection completed."
else
    failed=$((failed + 1))
fi

echo
echo "Successful market requests: $successful"
echo "Failed operations: $failed"
echo "Market collection finished: $(date -u)"

if (( failed > 0 )); then
    exit 1
fi
