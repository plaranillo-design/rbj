<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['user_id']) || !in_array(($_SESSION['role'] ?? ''), ['admin', 'superadmin'], true)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit();
}

include '../config.php';

$create_sql = "
CREATE TABLE IF NOT EXISTS live_chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    sender_role ENUM('user','admin') NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    delivered_at TIMESTAMP NULL DEFAULT NULL,
    seen_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_live_chat_user_id (user_id),
    INDEX idx_live_chat_user_read (user_id, sender_role, is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($create_sql);

function has_column(mysqli $conn, string $table, string $column): bool
{
    $safe_table = str_replace('`', '``', $table);
    $safe_column = str_replace('`', '``', $column);
    $result = $conn->query("SHOW COLUMNS FROM `{$safe_table}` LIKE '{$safe_column}'");
    return $result && $result->num_rows > 0;
}

if (!has_column($conn, 'live_chat_messages', 'delivered_at')) {
    $conn->query("ALTER TABLE live_chat_messages ADD COLUMN delivered_at TIMESTAMP NULL DEFAULT NULL AFTER is_read");
}
if (!has_column($conn, 'live_chat_messages', 'seen_at')) {
    $conn->query("ALTER TABLE live_chat_messages ADD COLUMN seen_at TIMESTAMP NULL DEFAULT NULL AFTER delivered_at");
}
$conn->query("UPDATE live_chat_messages SET delivered_at = COALESCE(delivered_at, created_at), seen_at = COALESCE(seen_at, created_at) WHERE is_read = 1");

function json_out(array $payload): void
{
    echo json_encode($payload);
    exit();
}

function delivery_status(array $row): string
{
    if (!empty($row['seen_at']) || (int)($row['is_read'] ?? 0) === 1) {
        return 'seen';
    }
    if (!empty($row['delivered_at'])) {
        return 'delivered';
    }
    return 'sent';
}

$action = $_POST['action'] ?? $_GET['action'] ?? 'threads';

if ($action === 'send') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $message = trim((string)($_POST['message'] ?? ''));
    if ($user_id <= 0 || $message === '') {
        json_out(['ok' => false, 'error' => 'Invalid payload']);
    }
    if (mb_strlen($message) > 1000) {
        json_out(['ok' => false, 'error' => 'Message is too long']);
    }

    $stmt = $conn->prepare("INSERT INTO live_chat_messages (user_id, sender_role, message, is_read, delivered_at, seen_at) VALUES (?, 'admin', ?, 0, NULL, NULL)");
    $stmt->bind_param("is", $user_id, $message);
    $ok = $stmt->execute();
    $new_id = (int)$stmt->insert_id;
    $stmt->close();

    json_out(['ok' => $ok, 'id' => $new_id]);
}

if ($action === 'mark_read') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id <= 0) {
        json_out(['ok' => false, 'error' => 'Invalid user']);
    }

    $stmt = $conn->prepare("UPDATE live_chat_messages SET is_read = 1, delivered_at = COALESCE(delivered_at, NOW()), seen_at = COALESCE(seen_at, NOW()) WHERE user_id = ? AND sender_role = 'user' AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $affected = (int)$stmt->affected_rows;
    $stmt->close();
    json_out(['ok' => true, 'updated' => $affected]);
}

if ($action === 'fetch') {
    $user_id = (int)($_GET['user_id'] ?? 0);
    $since_id = (int)($_GET['since_id'] ?? 0);
    $client_last_id = (int)($_GET['client_last_id'] ?? $since_id);
    if ($user_id <= 0) {
        json_out(['ok' => false, 'error' => 'Invalid user']);
    }

    $stmt = $conn->prepare("UPDATE live_chat_messages SET delivered_at = COALESCE(delivered_at, NOW()) WHERE user_id = ? AND sender_role = 'user' AND delivered_at IS NULL");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    $messages = [];
    $stmt = $conn->prepare("
        SELECT id, sender_role, message, is_read, delivered_at, seen_at, created_at
        FROM live_chat_messages
        WHERE user_id = ? AND id > ?
        ORDER BY id ASC
        LIMIT 300
    ");
    $stmt->bind_param("ii", $user_id, $since_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            'id' => (int)$row['id'],
            'role' => $row['sender_role'],
            'text' => $row['message'],
            'is_read' => (int)$row['is_read'],
            'delivered_at' => $row['delivered_at'],
            'seen_at' => $row['seen_at'],
            'delivery_status' => delivery_status($row),
            'created_at' => $row['created_at'],
            'created_time' => date('g:i A', strtotime((string)$row['created_at'])),
        ];
    }
    $stmt->close();

    $status_updates = [];
    if ($client_last_id > 0) {
        $stmt = $conn->prepare("
            SELECT id, is_read, delivered_at, seen_at
            FROM live_chat_messages
            WHERE user_id = ? AND sender_role = 'admin' AND id <= ?
            ORDER BY id DESC
            LIMIT 250
        ");
        $stmt->bind_param("ii", $user_id, $client_last_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $status_updates[] = [
                'id' => (int)$row['id'],
                'delivered_at' => $row['delivered_at'],
                'seen_at' => $row['seen_at'],
                'delivery_status' => delivery_status($row),
            ];
        }
        $stmt->close();
    }

    json_out(['ok' => true, 'messages' => $messages, 'status_updates' => $status_updates]);
}

$threads = [];
$sql = "
SELECT
    m.user_id,
    u.username,
    MAX(m.created_at) AS last_at,
    SUM(CASE WHEN m.sender_role = 'user' AND m.is_read = 0 THEN 1 ELSE 0 END) AS unread_count,
    (
      SELECT lm.message
      FROM live_chat_messages lm
      WHERE lm.user_id = m.user_id
      ORDER BY lm.id DESC
      LIMIT 1
    ) AS last_message
FROM live_chat_messages m
JOIN users u ON u.id = m.user_id
GROUP BY m.user_id, u.username
ORDER BY last_at DESC
";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $threads[] = [
            'user_id' => (int)$row['user_id'],
            'username' => $row['username'],
            'last_at' => $row['last_at'],
            'unread_count' => (int)$row['unread_count'],
            'last_message' => $row['last_message'] ?? '',
        ];
    }
}

json_out(['ok' => true, 'threads' => $threads]);

