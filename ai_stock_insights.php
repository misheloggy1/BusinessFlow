<?php
// ai_stock_insights.php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

// Verify admin role just to be safe
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// 1. Fetch low stock items (stock_quantity < 10)
$lowStockItems = [];
$sql = "SELECT name, stock_quantity FROM Products WHERE stock_quantity < 10 ORDER BY stock_quantity ASC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $lowStockItems[] = $row['name'] . ' (Stock: ' . $row['stock_quantity'] . ')';
    }
}
$conn->close();

$stockInfoStr = empty($lowStockItems) 
    ? "All items are well stocked (above 10 units)." 
    : "Low stock items: " . implode(", ", $lowStockItems) . ".";

// 2. Define the OpenRouter API Key and Endpoint
$apiKey = 'YOUR_OPENROUTER_API_KEY_HERE';
$endpoint = 'https://openrouter.ai/api/v1/chat/completions';

// 3. Construct the prompt
$systemPrompt = "You are a smart business assistant. Format your response strictly as an HTML unordered list using <ul> and <li> tags. Make each low-stock item its own separate bullet point, keeping the restock advice concise. Remember: Do NOT use Markdown formatting (like *, **, or -). Use standard HTML tags like <strong> for bolding.";
$userPrompt = "Here is the current stock information for our retail store: {$stockInfoStr}. Write a short business alert with actionable restock recommendations based on this data.";

// 4. Build JSON payload
$data = [
    "model" => "openrouter/free",
    "messages" => [
        ["role" => "system", "content" => $systemPrompt],
        ["role" => "user", "content" => $userPrompt]
    ]
];
$jsonPayload = json_encode($data);

// 5. Execute cURL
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

// 6. Parse response
$responseData = json_decode($response, true);

if (isset($responseData['choices'][0]['message']['content'])) {
    $insight = trim($responseData['choices'][0]['message']['content']);
    echo json_encode([
        'success' => true,
        'insight' => $insight
    ]);
} else {
    $apiError = $responseData['error']['message'] ?? 'Unknown API error.';
    echo json_encode(['success' => false, 'error' => $apiError]);
}
?>
