
<?php

function saveCustomerSearch(
    string $searchType,
    array $filters,
    int $resultCount
): void {

    // Allow only logged-in customers
    if (
        empty($_SESSION['id']) ||
        ($_SESSION['role'] ?? '') !== 'customer'
    ) {
        return;
    }

    // Validate search method
    if (!in_array(
        $searchType,
        ['normal', 'ai', 'visual'],
        true
    )) {
        return;
    }

    $customerId = (int)$_SESSION['id'];

    // Keep history separate for each customer
    if (
        ($_SESSION['history_owner_id'] ?? null)
        !== $customerId
    ) {
        $_SESSION['customer_search_history'] = [];
        $_SESSION['history_owner_id'] = $customerId;
    }

    if (
        !isset($_SESSION['customer_search_history']) ||
        !is_array($_SESSION['customer_search_history'])
    ) {
        $_SESSION['customer_search_history'] = [];
    }

    $safeFilters = [];

    $allowedFilters = [
        'product',
        'location',
        'category',
        'color',
        'size',
        'gender',
        'max_price'
    ];

    foreach ($allowedFilters as $key) {

        $value = $filters[$key] ?? null;

        if ($value === null || !is_scalar($value)) {
            continue;
        }

        $value = trim((string)$value);

        if ($value === '') {
            continue;
        }

        // Avoid storing obvious contact information
        if (
            strpos($value, '@') !== false ||
            preg_match('/[0-9]{10,}/', $value)
        ) {
            continue;
        }

        $safeFilters[$key] =
            function_exists('mb_substr')
                ? mb_substr($value, 0, 150)
                : substr($value, 0, 150);
    }

    // Create search history entry
    $entry = [
        'search_type' => $searchType,
        'filters' => $safeFilters,
        'result_count' => max(0, $resultCount),
        'searched_at' => date('Y-m-d H:i:s')
    ];

    // Add newest search first
    array_unshift(
        $_SESSION['customer_search_history'],
        $entry
    );

    // Retain only the latest 20 searches
    $_SESSION['customer_search_history'] =
        array_slice(
            $_SESSION['customer_search_history'],
            0,
            20
        );
}


// Retrieve customer search history
function getCustomerSearchHistory(): array {

    if (
        empty($_SESSION['id']) ||
        ($_SESSION['role'] ?? '') !== 'customer'
    ) {
        return [];
    }

    if (
        ($_SESSION['history_owner_id'] ?? null)
        !== (int)$_SESSION['id']
    ) {
        return [];
    }

    return $_SESSION['customer_search_history']
        ?? [];
}


// Clear customer search history
function clearCustomerSearchHistory(): void {

    unset($_SESSION['customer_search_history']);

    unset($_SESSION['history_owner_id']);
}
