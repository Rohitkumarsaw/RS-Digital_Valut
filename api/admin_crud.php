<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Please login.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $catStmt = $pdo->query("SELECT id, name, slug, accent_color FROM categories ORDER BY id ASC");
        $categories = $catStmt->fetchAll();

        $itemStmt = $pdo->query("
            SELECT 
                v.*,
                c.name AS category_name,
                c.slug AS category_slug,
                c.accent_color
            FROM vault_items v
            INNER JOIN categories c ON v.category_id = c.id
            ORDER BY v.is_pinned DESC, v.id DESC
        ");
        $items = $itemStmt->fetchAll();

        $stats = [
            'total' => count($items),
            'public' => count(array_filter($items, fn($i) => $i['visibility'] === 'public')),
            'private' => count(array_filter($items, fn($i) => $i['visibility'] === 'private')),
            'locked' => count(array_filter($items, fn($i) => $i['account_status'] === 'Locked')),
        ];

        echo json_encode([
            'status' => 'success',
            'categories' => $categories,
            'items' => $items,
            'stats' => $stats
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $action = $input['action'] ?? '';

        if ($action === 'save') {
            $id = isset($input['id']) && $input['id'] !== '' ? (int)$input['id'] : 0;
            $category_id = (int)($input['category_id'] ?? 1);
            $title = trim($input['title'] ?? '');
            $handle_or_url = trim($input['handle_or_url'] ?? '');
            $linked_account = trim($input['linked_account'] ?? '');
            $account_status = in_array($input['account_status'] ?? '', ['Active', 'Locked', 'Migrated']) ? $input['account_status'] : 'Active';
            $visibility = ($input['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
            $notes = trim($input['notes'] ?? '');
            $is_pinned = !empty($input['is_pinned']) ? 1 : 0;

            if ($title === '' || $handle_or_url === '') {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Title aur URL/Handle dono zaroori hain.']);
                exit;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE vault_items 
                    SET category_id = ?, title = ?, handle_or_url = ?, linked_account = ?, account_status = ?, visibility = ?, notes = ?, is_pinned = ?
                    WHERE id = ?
                ");
                $stmt->execute([$category_id, $title, $handle_or_url, $linked_account ?: null, $account_status, $visibility, $notes ?: null, $is_pinned, $id]);
                echo json_encode(['status' => 'success', 'message' => 'Account updated successfully!']);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO vault_items (category_id, title, handle_or_url, linked_account, account_status, visibility, notes, is_pinned)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$category_id, $title, $handle_or_url, $linked_account ?: null, $account_status, $visibility, $notes ?: null, $is_pinned]);
                echo json_encode(['status' => 'success', 'message' => 'New account added to vault!']);
            }
            exit;
        }

        if ($action === 'toggle_pin') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE vault_items SET is_pinned = IF(is_pinned = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Pin status updated!']);
            exit;
        }

        if ($action === 'toggle_visibility') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE vault_items SET visibility = IF(visibility = 'public', 'private', 'public') WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Visibility updated!']);
            exit;
        }

        if ($action === 'delete') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM vault_items WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'Item deleted from vault!']);
            exit;
        }

        // BULK MULTI-SELECT ACTIONS
        if ($action === 'bulk_action') {
            $ids = array_values(array_filter(array_map('intval', $input['ids'] ?? []), fn($v) => $v > 0));
            $bulkType = $input['bulk_type'] ?? '';

            if (empty($ids)) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Kam se kam 1 item select karein.']);
                exit;
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $count = count($ids);

            if ($bulkType === 'public' || $bulkType === 'private') {
                $stmt = $pdo->prepare("UPDATE vault_items SET visibility = ? WHERE id IN ($placeholders)");
                $stmt->execute(array_merge([$bulkType], $ids));
                echo json_encode(['status' => 'success', 'message' => "{$count} items set to {$bulkType}!"]);
                exit;
            }

            if ($bulkType === 'category') {
                $targetCat = (int)($input['category_id'] ?? 0);
                if ($targetCat <= 0) {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'Valid category select karein.']);
                    exit;
                }
                $stmt = $pdo->prepare("UPDATE vault_items SET category_id = ? WHERE id IN ($placeholders)");
                $stmt->execute(array_merge([$targetCat], $ids));
                echo json_encode(['status' => 'success', 'message' => "{$count} items moved to new category!"]);
                exit;
            }

            if ($bulkType === 'delete') {
                $stmt = $pdo->prepare("DELETE FROM vault_items WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                echo json_encode(['status' => 'success', 'message' => "{$count} items deleted permanently!"]);
                exit;
            }

            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid bulk action.']);
            exit;
        }

        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
        exit;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
