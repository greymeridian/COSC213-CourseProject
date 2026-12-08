ALTER TABLE market_statistics
    MODIFY min_price BIGINT UNSIGNED,
    MODIFY max_price BIGINT UNSIGNED,
    MODIFY median_price BIGINT UNSIGNED,
    MODIFY average_price BIGINT UNSIGNED;
