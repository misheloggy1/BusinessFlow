<?php
// process_order.php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['cart_data'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request data.']);
    exit;
}

$cashierId = (int)$_SESSION['user_id'];
$cartData = json_decode($_POST['cart_data'], true);
$paymentMethod = $_POST['payment_method'] ?? 'Cash';
$amountPaid = (float)($_POST['amount_paid'] ?? 0);
$changeAmount = (float)($_POST['change_amount'] ?? 0);
$transactionRef = $_POST['transaction_ref'] ?? null;

if (empty($cartData) || !is_array($cartData)) {
    echo json_encode(['success' => false, 'error' => 'Cart is empty.']);
    exit;
}

// 1. Calculate Grand Total and Verify Stock securely
$totalAmount = 0;
$validItems = [];

// Start transaction
$conn->begin_transaction();

try {
    foreach ($cartData as $item) {
        $productId = (int)$item['id'];
        $qty = (int)$item['qty'];

        if ($qty <= 0) continue;

        // Get product details
        $stmt = $conn->prepare("SELECT name, price, stock_quantity FROM Products WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("Product ID {$productId} not found.");
        }

        $product = $result->fetch_assoc();
        if ($product['stock_quantity'] < $qty) {
            throw new Exception("Insufficient stock for product: " . $product['name']);
        }

        $subtotal = $product['price'] * $qty;
        $totalAmount += $subtotal;

        $validItems[] = [
            'id' => $productId,
            'name' => $product['name'],
            'price' => $product['price'],
            'qty' => $qty,
            'subtotal' => $subtotal
        ];
        $stmt->close();
    }

    if (count($validItems) === 0) {
        throw new Exception("No valid items to process.");
    }

    // Verify payment amount if Cash
    if ($paymentMethod === 'Cash' && $amountPaid < $totalAmount) {
        throw new Exception("Amount paid is less than the grand total.");
    }

    // 2. Insert into Orders table
    $stmt = $conn->prepare("INSERT INTO Orders (cashier_id, total_amount, payment_method, amount_paid, change_amount, transaction_ref) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("idsdds", $cashierId, $totalAmount, $paymentMethod, $amountPaid, $changeAmount, $transactionRef);
    $stmt->execute();
    $orderId = $conn->insert_id;
    $stmt->close();

    // 3. Insert into OrderItems and Update Products Stock
    $stmtOrderItem = $conn->prepare("INSERT INTO OrderItems (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmtUpdateStock = $conn->prepare("UPDATE Products SET stock_quantity = stock_quantity - ? WHERE id = ?");

    foreach ($validItems as $item) {
        // Insert OrderItem
        $stmtOrderItem->bind_param("iiid", $orderId, $item['id'], $item['qty'], $item['price']);
        $stmtOrderItem->execute();

        // Reduce Stock
        $stmtUpdateStock->bind_param("ii", $item['qty'], $item['id']);
        $stmtUpdateStock->execute();
    }
    $stmtOrderItem->close();
    $stmtUpdateStock->close();

    // Commit transaction
    $conn->commit();

    // 4. Return success JSON
    // Format date nice for receipt
    $dateQuery = $conn->query("SELECT order_date FROM Orders WHERE id = $orderId");
    $orderDate = $dateQuery->fetch_assoc()['order_date'];
    
    // Clear cart session if exists (assuming cart API uses session, but in this setup the cart is mostly frontend state. However, if there's a backend session cart, clear it here).
    if (isset($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'created_at' => $orderDate,
        'total_amount' => $totalAmount,
        'items' => $validItems,
        'payment_method' => $paymentMethod,
        'amount_paid' => $amountPaid,
        'change_amount' => $changeAmount,
        'transaction_ref' => $transactionRef,
        'cashier_name' => $_SESSION['username']
    ]);

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
