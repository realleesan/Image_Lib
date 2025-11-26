<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../includes/config.php';

try {
    // Get all categories
    $categories = getCategories();
    
    // Get all tags
    $tags = getAllTags();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'categories' => $categories,
        'tags' => $tags
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Error loading filter options: ' . $e->getMessage()
    ]);
}
?>
