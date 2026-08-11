<?php
// ai_suggest_category.php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['product_name'])) {
    echo json_encode(['success' => false, 'error' => 'Product name is required.']);
    exit;
}

$productName = trim($_POST['product_name']);

// 1. Fetch all active categories from the database
$categories = [];
$cat_result = $conn->query("SELECT id, name FROM Categories ORDER BY name ASC");
if ($cat_result && $cat_result->num_rows > 0) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

if (empty($categories)) {
    echo json_encode(['success' => false, 'error' => 'No categories found in the database.']);
    exit;
}

// Prepare a string of category options for the AI prompt
$categoryNames = [];
foreach ($categories as $cat) {
    $categoryNames[] = $cat['name'];
}
$categoryListStr = implode(", ", $categoryNames);

// 2. Define the OpenRouter API Key and Endpoint
$apiKey = 'YOUR_OPENROUTER_API_KEY_HERE';
$endpoint = 'https://openrouter.ai/api/v1/chat/completions';

// 3. Construct the prompt for the AI model
$systemPrompt = "You are a category matching assistant. Analyze the product name and return ONLY the exact matching category name from the provided list, with zero extra punctuation or commentary. If none fit well, choose the most generic one or return nothing.";
$userPrompt = "Product name: '{$productName}'. Available categories: {$categoryListStr}.";

// 4. Build the JSON payload required by the OpenRouter API
$data = [
    "model" => "openrouter/free",
    "messages" => [
        ["role" => "system", "content" => $systemPrompt],
        ["role" => "user", "content" => $userPrompt]
    ]
];
$jsonPayload = json_encode($data);

// 5. Initialize cURL to send the request
$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $apiKey
]);
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Optional for local dev

// 6. Execute the cURL request
$response = curl_exec($ch);

if (curl_errno($ch)) {
    $error_msg = curl_error($ch);
    curl_close($ch);
    echo json_encode(['success' => false, 'error' => 'cURL Error: ' . $error_msg]);
    exit;
}
curl_close($ch);

// 7. Parse the JSON response
$responseData = json_decode($response, true);

if (isset($responseData['choices'][0]['message']['content'])) {
    // The AI should return just the Name
    $suggestedName = trim($responseData['choices'][0]['message']['content']);
    
    // Ensure it's a valid Name from our list
    $matchedCategory = null;
    foreach ($categories as $cat) {
        if (strcasecmp($cat['name'], $suggestedName) == 0) {
            $matchedCategory = $cat;
            break;
        }
    }

    if ($matchedCategory) {
        echo json_encode([
            'success' => true,
            'category_id' => $matchedCategory['id'],
            'category_name' => $matchedCategory['name']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'AI returned an invalid category name: ' . $suggestedName
        ]);
    }
} else {
    $apiError = $responseData['error']['message'] ?? 'Unknown error occurred.';
    echo json_encode([
        'success' => false,
        'error' => 'OpenRouter API Error: ' . $apiError
    ]);
}
?>
