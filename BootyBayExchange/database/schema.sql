USE booty_bay_exchange;

CREATE TABLE rulesets (
    ruleset_id INT UNSIGNED PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE auction_houses (
    auction_house_id INT UNSIGNED PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE markets (
    market_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ruleset_id INT UNSIGNED NOT NULL,
    auction_house_id INT UNSIGNED NOT NULL,
    UNIQUE (ruleset_id, auction_house_id),
    FOREIGN KEY (ruleset_id)
        REFERENCES rulesets(ruleset_id)
        ON DELETE RESTRICT,
    FOREIGN KEY (auction_house_id)
        REFERENCES auction_houses(auction_house_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE item_classes (
    class_id INT UNSIGNED PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE item_subclasses (
    class_id INT UNSIGNED NOT NULL,
    subclass_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (class_id, subclass_id),
    FOREIGN KEY (class_id)
        REFERENCES item_classes(class_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE items (
    item_id INT UNSIGNED PRIMARY KEY,
    name VARCHAR(255),
    quality VARCHAR(30),
    item_level INT UNSIGNED,
    required_level INT UNSIGNED,
    class_id INT UNSIGNED,
    subclass_id INT UNSIGNED,
    purchase_price BIGINT UNSIGNED,
    sell_price BIGINT UNSIGNED,
    is_equippable BOOLEAN,
    is_stackable BOOLEAN,
    description TEXT,
    icon_url VARCHAR(512),
    metadata_status ENUM(
        'pending', 'available', 'unavailable', 'error'
    ) NOT NULL DEFAULT 'pending',
    metadata_checked_at DATETIME,
    media_checked_at DATETIME,
    INDEX idx_item_name (name),
    INDEX idx_item_quality (quality),
    FOREIGN KEY (class_id)
        REFERENCES item_classes(class_id)
        ON DELETE RESTRICT,
    FOREIGN KEY (class_id, subclass_id)
        REFERENCES item_subclasses(class_id, subclass_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE item_variants (
    variant_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    variant_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    item_context INT UNSIGNED,
    bonus_lists JSON,
    modifiers JSON,
    UNIQUE (item_id, variant_hash),
    FOREIGN KEY (item_id)
        REFERENCES items(item_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE market_snapshots (
    snapshot_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    market_id INT UNSIGNED NOT NULL,
    listing_type ENUM('auction', 'commodity') NOT NULL,
    source_modified_at DATETIME NOT NULL,
    collected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    listing_count INT UNSIGNED NOT NULL DEFAULT 0,
    unique_item_count INT UNSIGNED NOT NULL DEFAULT 0,
    inventory_hash CHAR(64) CHARACTER SET ascii,
    UNIQUE (market_id, listing_type, source_modified_at),
    INDEX idx_snapshot_retention (source_modified_at),
    FOREIGN KEY (market_id)
        REFERENCES markets(market_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE market_statistics (
    snapshot_id BIGINT UNSIGNED NOT NULL,
    variant_id BIGINT UNSIGNED NOT NULL,
    listing_count INT UNSIGNED NOT NULL,
    total_quantity BIGINT UNSIGNED NOT NULL,
    priced_listing_count INT UNSIGNED NOT NULL,
    priced_quantity BIGINT UNSIGNED NOT NULL,
    min_price BIGINT UNSIGNED,
    max_price BIGINT UNSIGNED,
    median_price BIGINT UNSIGNED,
    average_price BIGINT UNSIGNED,
    PRIMARY KEY (snapshot_id, variant_id),
    INDEX idx_statistics_variant (variant_id, snapshot_id),
    FOREIGN KEY (snapshot_id)
        REFERENCES market_snapshots(snapshot_id)
        ON DELETE CASCADE,
    FOREIGN KEY (variant_id)
        REFERENCES item_variants(variant_id)
        ON DELETE RESTRICT,
    CHECK (priced_listing_count <= listing_count),
    CHECK (priced_quantity <= total_quantity),
    CHECK (min_price <= max_price)
) ENGINE=InnoDB;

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

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_preferences (
    user_id INT UNSIGNED PRIMARY KEY,
    market_id INT UNSIGNED,
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    FOREIGN KEY (market_id)
        REFERENCES markets(market_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE watchlists (
    watchlist_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, name),
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE watchlist_items (
    watchlist_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    watchlist_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    market_id INT UNSIGNED NOT NULL,
    buy_target BIGINT UNSIGNED,
    sell_target BIGINT UNSIGNED,
    notes VARCHAR(500),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (watchlist_id, item_id, market_id),
    FOREIGN KEY (watchlist_id)
        REFERENCES watchlists(watchlist_id)
        ON DELETE CASCADE,
    FOREIGN KEY (item_id)
        REFERENCES items(item_id)
        ON DELETE RESTRICT,
    FOREIGN KEY (market_id)
        REFERENCES markets(market_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE trades (
    trade_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    market_id INT UNSIGNED NOT NULL,
    trade_type ENUM('purchase', 'sale') NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price BIGINT UNSIGNED NOT NULL,
    fees BIGINT UNSIGNED NOT NULL DEFAULT 0,
    traded_at DATETIME NOT NULL,
    notes TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_trade_history (user_id, traded_at),
    INDEX idx_trade_item (user_id, item_id, market_id),
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,
    FOREIGN KEY (item_id)
        REFERENCES items(item_id)
        ON DELETE RESTRICT,
    FOREIGN KEY (market_id)
        REFERENCES markets(market_id)
        ON DELETE RESTRICT,
    CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE trade_attachments (
    attachment_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trade_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL UNIQUE,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trade_id)
        REFERENCES trades(trade_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
