<?php
// ai_describer.php

// 1. Set the response content type to JSON so the frontend can parse it easily
header('Content-Type: application/json');

// 2. Check if the product_name was sent via POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['product_name'])) {
    echo json_encode(['success' => false, 'error' => 'Product name is required.']);
    exit;
}

$productName = trim($_POST['product_name']);

// 3. Define the OpenRouter API Key and Endpoint
$apiKey = 'YOUR_OPENROUTER_API_KEY_HERE';
$endpoint = 'https://openrouter.ai/api/v1/chat/completions';

// 4. Construct the prompt for the AI model
$systemPrompt = "You are a marketing assistant. Generate a concise 1-2 sentence marketing product description. Return ONLY plain text (no markdown bolding, no extra quotes, no prefixes).";
$userPrompt = "Product name: " . $productName;

// 5. Build the JSON payload required by the OpenRouter API
$data = [
    "model" => "openrouter/free",
    "messages" => [
        ["role" => "system", "content" => $systemPrompt],
        ["role" => "user", "content" => $userPrompt]
    ]
];
$jsonPayload = json_encode($data);

// 6. Initialize cURL to send the request to the Google API
$ch = curl_init($endpoint);

// Set cURL options
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return the response as a string instead of outputting it directly
curl_setopt($ch, CURLOPT_POST, true); // Set the HTTP method to POST
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload); // Attach the JSON payload
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $apiKey
]);
// Optionally disable SSL verification for local testing if you encounter certificate errors
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

// 7. Execute the cURL request and store the response
$response = curl_exec($ch);

// Check if there was a cURL error during the request
if (curl_errno($ch)) {
    $error_msg = curl_error($ch);
    curl_close($ch);
    echo json_encode(['success' => false, 'error' => 'cURL Error: ' . $error_msg]);
    exit;
}

// Close the cURL session
curl_close($ch);

// 8. Parse the JSON response from OpenRouter
$responseData = json_decode($response, true);

// 9. Extract the generated text from the response structure
if (isset($responseData['choices'][0]['message']['content'])) {
    $generatedDescription = trim($responseData['choices'][0]['message']['content']);
    
    // Send a success response back to the frontend with the description
    echo json_encode([
        'success' => true,
        'description' => $generatedDescription
    ]);
} else {
    // If the expected structure isn't there, send an error
    $apiError = $responseData['error']['message'] ?? 'Unknown error occurred or unexpected response format.';
    echo json_encode([
        'success' => false,
        'error' => 'OpenRouter API Error: ' . $apiError
    ]);
}
?>
