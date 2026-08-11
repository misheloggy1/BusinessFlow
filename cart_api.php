<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'add') {
    $product_id = intval($_POST['product_id']);
    $qty_change = intval($_POST['qty_change'] ?? 1);

    // Check stock
    $stmt = $conn->prepare("SELECT stock_quantity FROM Products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Product not found']);
        exit;
    }
    $product = $result->fetch_assoc();
    $maxStock = $product['stock_quantity'];
    $stmt->close();

    // Check current qty in cart
    $current_qty = 0;
    $stmt = $conn->prepare("SELECT qty FROM temp_cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $current_qty = $row['qty'];
    }
    $stmt->close();

    $new_qty = $current_qty + $qty_change;

    if ($new_qty <= 0) {
        // Remove item
        $stmt = $conn->prepare("DELETE FROM temp_cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->close();
    } elseif ($new_qty > $maxStock) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot add more. Maximum stock reached for this item.']);
        exit;
    } else {
        // Insert or update (upsert)
        $stmt = $conn->prepare("INSERT INTO temp_cart (user_id, product_id, qty) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE qty = ?");
        $stmt->bind_param("iiii", $user_id, $product_id, $new_qty, $new_qty);
        $stmt->execute();
        $stmt->close();
    }
    
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'fetch') {
    $cart = [];
    $stmt = $conn->prepare("
        SELECT t.product_id as id, t.qty, p.name, p.price, p.stock_quantity as maxStock 
        FROM temp_cart t 
        JOIN Products p ON t.product_id = p.id 
        WHERE t.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $cart[$row['id']] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => floatval($row['price']),
            'qty' => intval($row['qty']),
            'maxStock' => intval($row['maxStock'])
        ];
    }
    $stmt->close();
    echo json_encode(['status' => 'success', 'cart' => $cart]);
    exit;
}

if ($action === 'clear') {
    $stmt = $conn->prepare("DELETE FROM temp_cart WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
?>
