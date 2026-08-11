<?php
// ai_receipt_note.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['purchased_items'])) {
    echo json_encode(['success' => false, 'error' => 'Purchased items are required.']);
    exit;
}

$purchasedItems = trim($_POST['purchased_items']);

// Define the OpenRouter API Key and Endpoint
$apiKey = 'YOUR_OPENROUTER_API_KEY_HERE';
$endpoint = 'https://openrouter.ai/api/v1/chat/completions';

// Construct the prompts
$systemPrompt = "Act as a friendly retail sales assistant. Generate a short 1-2 sentence thank-you message and recommend a complementary product or category based on what was bought. Return plain text only (no Markdown, no bold asterisks, no quotes).";
$userPrompt = "The customer just bought: " . $purchasedItems;

// Build JSON payload
$data = [
    "model" => "openrouter/free",
    "messages" => [
        ["role" => "system", "content" => $systemPrompt],
        ["role" => "user", "content" => $userPrompt]
    ]
];
$jsonPayload = json_encode($data);

// Execute cURL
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

// Parse response
$responseData = json_decode($response, true);

if (isset($responseData['choices'][0]['message']['content'])) {
    $aiNote = trim($responseData['choices'][0]['message']['content']);
    
    echo json_encode([
        'success' => true,
        'note' => $aiNote
    ]);
} else {
    $apiError = $responseData['error']['message'] ?? 'Unknown API error.';
    echo json_encode(['success' => false, 'error' => 'OpenRouter API Error: ' . $apiError]);
}
?>
