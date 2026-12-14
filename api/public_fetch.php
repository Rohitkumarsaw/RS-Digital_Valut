<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

try {
    // Categories fetch karein
    $catStmt = $pdo->query("SELECT id, name, slug, accent_color FROM categories ORDER BY id ASC");
    $categories = $catStmt->fetchAll();

    // Sirf 'public' items fetch karein (private items aur linked_account hide rahenge)
    $itemStmt = $pdo->query("
        SELECT 
            v.id,
            v.category_id,
            c.name AS category_name,
            c.slug AS category_slug,
            c.accent_color,
            v.title,
            v.handle_or_url,
            v.account_status,
            v.notes,
            v.is_pinned,
            v.created_at
        FROM vault_items v
        INNER JOIN categories c ON v.category_id = c.id
        WHERE v.visibility = 'public'
        ORDER BY v.is_pinned DESC, v.id DESC
    ");
    $items = $itemStmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'site_title' => getSiteTitle($pdo),
        'categories' => $categories,
        'items' => $items
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to load vault items.'
    ]);
}
?>
