
CREATE TABLE IF NOT EXISTS search_history (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT DEFAULT NULL,

    search_type ENUM(
        'normal',
        'ai',
        'visual'
    ) NOT NULL,

    product_keyword VARCHAR(150) DEFAULT NULL,

    location VARCHAR(100) DEFAULT NULL,

    category VARCHAR(100) DEFAULT NULL,

    color VARCHAR(100) DEFAULT NULL,

    max_price DECIMAL(10,2) DEFAULT NULL,

    result_count INT UNSIGNED NOT NULL DEFAULT 0,

    response_time_ms DECIMAL(12,3) DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_search_type_date (
        search_type,
        created_at
    ),

    INDEX idx_search_keyword (
        product_keyword
    ),

    INDEX idx_search_date (
        created_at
    ),

    INDEX idx_search_user (
        user_id
    )

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS product_events (

    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id INT DEFAULT NULL,

    search_id BIGINT UNSIGNED DEFAULT NULL,

    inventory_id INT NOT NULL,

    product_id INT NOT NULL,

    shop_id INT NOT NULL,

    event_type ENUM(
        'impression',
        'recommendation_click',
        'recommendation_impression',
        'directions_click'
    ) NOT NULL,

    source ENUM(
        'normal',
        'ai',
        'visual',
        'recommendation'
    ) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_event_shop_date (
        shop_id,
        created_at
    ),

    INDEX idx_event_product (
        product_id,
        event_type
    ),

    INDEX idx_event_type_date (
        event_type,
        created_at
    ),

    INDEX idx_event_inventory (
        inventory_id
    ),

    INDEX idx_event_search (
        search_id
    ),

    INDEX idx_event_user (
        user_id
    )

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;
