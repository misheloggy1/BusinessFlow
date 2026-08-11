<?php
session_start();
require_once 'db_connect.php';

// Security check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Ensure the request is POST and contains cart data
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['cart_data'])) {
    header("Location: pos.php");
    exit;
}

// Decode JSON cart data
$cart_json = $_POST['cart_data'];
$cart_items = json_decode($cart_json, true);

if (empty($cart_items) || !is_array($cart_items)) {
    header("Location: pos.php?error=empty_cart");
    exit;
}

$cashier_id = $_SESSION['user_id'];
$total_amount = 0;

// -------------------------------------------------------------
// SECURE MYSQL TRANSACTION
// -------------------------------------------------------------
mysqli_begin_transaction($conn);

try {
    $verified_items = [];

    // STEP A: Calculate total amount securely using DB prices & verify stock
    foreach ($cart_items as $item) {
        if (!isset($item['id']) || !isset($item['qty'])) continue;
        
        $product_id = intval($item['id']);
        $qty = intval($item['qty']);

        if ($qty <= 0) continue;

        // Fetch actual price and stock. Using FOR UPDATE to lock row during transaction.
        $stmt = $conn->prepare("SELECT price, stock_quantity FROM Products WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Product ID $product_id not found.");
        }
        
        $product = $result->fetch_assoc();
        $stmt->close();

        // Stock check
        if ($product['stock_quantity'] < $qty) {
            throw new Exception("stock_insufficient");
        }

        $price = floatval($product['price']);
        $total_amount += ($price * $qty);
        
        $verified_items[] = [
            'id' => $product_id,
            'qty' => $qty,
            'price' => $price
        ];
    }

    if (empty($verified_items) || $total_amount <= 0) {
        throw new Exception("empty_cart");
    }

    // STEP B: Insert into Orders and get new ID
    $stmt = $conn->prepare("INSERT INTO Orders (cashier_id, total_amount) VALUES (?, ?)");
    $stmt->bind_param("id", $cashier_id, $total_amount);
    $stmt->execute();
    
    if ($stmt->error) {
        throw new Exception("Error inserting Order: " . $stmt->error);
    }
    
    $order_id = mysqli_insert_id($conn);
    $stmt->close();

    // STEP C: Loop and Insert OrderItems + Update Product Stock
    $insert_item_stmt = $conn->prepare("INSERT INTO OrderItems (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $update_stock_stmt = $conn->prepare("UPDATE Products SET stock_quantity = stock_quantity - ? WHERE id = ?");

    foreach ($verified_items as $item) {
        // Insert item
        $insert_item_stmt->bind_param("iiid", $order_id, $item['id'], $item['qty'], $item['price']);
        $insert_item_stmt->execute();
        if ($insert_item_stmt->error) {
            throw new Exception("Error inserting OrderItem: " . $insert_item_stmt->error);
        }

        // Deduct stock
        $update_stock_stmt->bind_param("ii", $item['qty'], $item['id']);
        $update_stock_stmt->execute();
        if ($update_stock_stmt->error) {
            throw new Exception("Error updating Stock: " . $update_stock_stmt->error);
        }
    }
    
    $insert_item_stmt->close();
    $update_stock_stmt->close();

    // STEP D: Clear the temp_cart so it resets for the next order
    $clear_stmt = $conn->prepare("DELETE FROM temp_cart WHERE user_id = ?");
    $clear_stmt->bind_param("i", $cashier_id);
    $clear_stmt->execute();
    $clear_stmt->close();

    // IF ALL QUERIES SUCCEED, COMMIT!
    mysqli_commit($conn);
    
    header("Location: pos.php?status=success");
    exit;

} catch (Exception $e) {
    // IF ANYTHING FAILS, ROLLBACK!
    mysqli_rollback($conn);
    
    $error_type = $e->getMessage();
    
    // Check custom exception messages to map back to URL params
    if ($error_type === 'stock_insufficient') {
        header("Location: pos.php?error=stock_insufficient");
    } elseif ($error_type === 'empty_cart') {
        header("Location: pos.php?error=empty_cart");
    } else {
        // Log generic error or redirect
        header("Location: pos.php?error=transaction_failed");
    }
    exit;
}

$conn->close();
?>
