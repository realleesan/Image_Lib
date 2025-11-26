<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $image_id = isset($_POST['image_id']) ? (int)$_POST['image_id'] : 0;
    
    if ($image_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid image ID']);
        exit();
    }
    
    try {
        // Get image info before deleting
        $stmt = $pdo->prepare("SELECT * FROM product_images WHERE id = ?");
        $stmt->execute([$image_id]);
        $image = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$image) {
            echo json_encode(['success' => false, 'message' => 'Image not found']);
            exit();
        }
        
        // Delete from database
        if (deleteProductImage($image_id)) {
            // Delete physical file
            $file_path = '../' . $image['image_url'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            echo json_encode(['success' => true, 'message' => 'Image deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete image']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?> 