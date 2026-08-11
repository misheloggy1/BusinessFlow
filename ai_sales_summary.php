<?php
// ai_sales_summary.php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

// Verify admin role just to be safe
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// 1. Calculate today's total revenue
$totalRevenue = 0;
$sqlRev = "SELECT SUM(total_amount) AS revenue FROM Orders WHERE DATE(order_date) = CURDATE()";
$revResult = $conn->query($sqlRev);
if ($revResult && $row = $revResult->fetch_assoc()) {
    $totalRevenue = $row['revenue'] ?? 0;
}

// 2. Find the best-selling category for today
$topCategory = "None";
$sqlCat = "SELECT c.name as category_name, SUM(oi.quantity) as total_sold
           FROM OrderItems oi
           JOIN Products p ON oi.product_id = p.id
           LEFT JOIN Categories c ON p.category_id = c.id
           JOIN Orders o ON oi.order_id = o.id
           WHERE DATE(o.order_date) = CURDATE()
           GROUP BY c.id
           ORDER BY total_sold DESC
           LIMIT 1";

$catResult = $conn->query($sqlCat);
if ($catResult && $catResult->num_rows > 0) {
    $row = $catResult->fetch_assoc();
    $topCategory = $row['category_name'] ?? 'Uncategorized';
}
$conn->close();

// 3. Prepare data and prompt based on sales
if ($totalRevenue == 0) {
    $salesInfoStr = "Today has 0 sales and $0.00 revenue.";
    $systemPrompt = "You are a friendly business assistant. Write a short, friendly, and honest message stating that no sales have been recorded yet today, perhaps adding a brief motivational remark. Do NOT use Markdown formatting. Use standard HTML tags like <strong> for bolding or <br> for line breaks.";
} else {
    $salesInfoStr = "Today's Total Revenue is $" . number_format($totalRevenue, 2) . ", and the Best-Selling Category is '{$topCategory}'.";
    $systemPrompt = "You are an executive business analyst. Write a snappy, 2-bullet executive summary of the day's performance. Do NOT use Markdown formatting. Use standard HTML tags like <strong> for bolding or <br> for line breaks.";
}
$userPrompt = "Based on this data: {$salesInfoStr}.";

// 4. Define the OpenRouter API Key and Endpoint
$apiKey = 'YOUR_OPENROUTER_API_KEY_HERE';
$endpoint = 'https://openrouter.ai/api/v1/chat/completions';

// 6. Build JSON payload
$data = [
    "model" => "openrouter/free",
    "messages" => [
        ["role" => "system", "content" => $systemPrompt],
        ["role" => "user", "content" => $userPrompt]
    ]
];
$jsonPayload = json_encode($data);

// 7. Execute cURL
$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $apiKey
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    $error_msg = curl_error($ch);
    curl_close($ch);
    echo json_encode(['success' => false, 'error' => 'cURL Error: ' . $error_msg]);
    exit;
}
curl_close($ch);

// 8. Parse response
$responseData = json_decode($response, true);

if (isset($responseData['choices'][0]['message']['content'])) {
    $summary = trim($responseData['choices'][0]['message']['content']);
    
    // Output the raw HTML returned by the AI
    echo json_encode([
        'success' => true,
        'summary' => $summary
    ]);
} else {
    $apiError = $responseData['error']['message'] ?? 'Unknown API error.';
    echo json_encode(['success' => false, 'error' => $apiError]);
}
?>
