CREATE TABLE market_history (
    market_id INT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    listing_type ENUM('auction', 'commodity') NOT NULL,
    source_modified_at DATETIME NOT NULL,
    listing_count INT UNSIGNED NOT NULL,
    total_quantity BIGINT UNSIGNED NOT NULL,
    priced_quantity BIGINT UNSIGNED NOT NULL,
    min_price BIGINT UNSIGNED,
    max_price BIGINT UNSIGNED,
    median_price BIGINT UNSIGNED,
    average_price BIGINT UNSIGNED,
    PRIMARY KEY (
        market_id,
        variant_id,
        listing_type,
        source_modified_at
    ),
    FOREIGN KEY (market_id)
        REFERENCES markets(market_id)
        ON DELETE CASCADE,
    FOREIGN KEY (variant_id)
        REFERENCES item_variants(variant_id)
        ON DELETE RESTRICT,
    CHECK (priced_quantity <= total_quantity),
    CHECK (min_price <= max_price)
) ENGINE=InnoDB;
