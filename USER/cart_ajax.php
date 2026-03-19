<?php
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

include '../config.php';

$user_id = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_quantity') {
    $template_id = (int)($_POST['template_id'] ?? 0);
    $quantity = max(1, min(99, (int)($_POST['quantity'] ?? 1)));
    $customizations = trim($_POST['customizations'] ?? 'Standard package');
    $choice_key = trim($_POST['choice_key'] ?? '');
    
    if ($template_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit;
    }
    
    // Check current quantity in cart
    $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND template_id = ? AND customizations = ? AND COALESCE(choice_key, '') = ?");
    $stmt->bind_param("iiss", $user_id, $template_id, $customizations, $choice_key);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $stmt->close();
    
    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
        exit;
    }
    
    // Update quantity
    $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $quantity, $item['id']);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode(['success' => true, 'quantity' => $quantity]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'remove_item') {
    $template_id = (int)($_POST['template_id'] ?? 0);
    $customizations = trim($_POST['customizations'] ?? 'Standard package');
    $choice_key = trim($_POST['choice_key'] ?? '');
    
    if ($template_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit;
    }
    
    // Remove item from cart
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND template_id = ? AND customizations = ? AND COALESCE(choice_key, '') = ?");
    $stmt->bind_param("iiss", $user_id, $template_id, $customizations, $choice_key);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode(['success' => true]);
    exit;
}

// Default response
echo json_encode(['success' => false, 'message' => 'Invalid request']);

