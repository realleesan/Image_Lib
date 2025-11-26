<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Set content type to JSON
header('Content-Type: application/json');

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// If no action specified but files are uploaded, handle as image upload
if (empty($action) && isset($_FILES['images'])) {
    handleImageUpload();
    exit;
}

switch ($action) {
    case 'upload_images':
        handleImageUpload();
        break;
    case 'publish':
        handlePublishProducts();
        break;
    case 'save_draft':
        handleSaveDraft();
        break;
    case 'get_drafts':
        handleGetDrafts();
        break;
    case 'publish_drafts':
        handlePublishDrafts();
        break;
    case 'delete_draft':
        handleDeleteDraft();
        break;
    case 'delete_images':
        handleDeleteImages();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleImageUpload() {
    try {
        $uploadedFiles = [];
        $uploadDir = '../assets/images/products/';
        
        // Create directory if not exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Process uploaded files
        if (isset($_FILES['images'])) {
            $files = $_FILES['images'];
            $fileCount = count($files['name']);
            
            for ($i = 0; $i < $fileCount; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $fileName = $files['name'][$i];
                    $fileTmpName = $files['tmp_name'][$i];
                    $fileSize = $files['size'][$i];
                    $fileType = $files['type'][$i];
                    
                    // Validate file
                    $validation = validateUploadedFile($fileName, $fileSize, $fileType);
                    if (!$validation['valid']) {
                        continue;
                    }
                    
                    // Generate unique filename with microtime to ensure uniqueness
                    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $uniqueFileName = uniqid('img_', true) . '_' . microtime(true) . '.' . $fileExtension;
                    $uploadPath = $uploadDir . $uniqueFileName;
                    
                    // Debug: Log before upload
                    logBulkUploadActivity('before_upload', [
                        'file_name' => $fileName,
                        'tmp_name' => $fileTmpName,
                        'upload_path' => $uploadPath,
                        'tmp_exists' => file_exists($fileTmpName),
                        'upload_dir_exists' => is_dir($uploadDir),
                        'upload_dir_writable' => is_writable($uploadDir)
                    ]);
                    
                    // Check if file already exists and generate new name if needed
                    $counter = 0;
                    $originalUploadPath = $uploadPath;
                    while (file_exists($uploadPath)) {
                        $counter++;
                        $uniqueFileName = uniqid('img_', true) . '_' . microtime(true) . '_' . $counter . '.' . $fileExtension;
                        $uploadPath = $uploadDir . $uniqueFileName;
                    }
                    
                    // Move uploaded file
                    if (move_uploaded_file($fileTmpName, $uploadPath)) {
                        $uploadedFiles[] = [
                            'original_name' => $fileName,
                            'saved_name' => $uniqueFileName,
                            'path' => 'assets/images/products/' . $uniqueFileName,
                            'size' => $fileSize,
                            'type' => $fileType
                        ];
                        
                        // Debug: Log success
                        logBulkUploadActivity('upload_success', [
                            'file_name' => $fileName,
                            'upload_path' => $uploadPath,
                            'file_exists' => file_exists($uploadPath),
                            'counter' => $counter
                        ]);
                    } else {
                        // Debug: Log upload failure
                        logBulkUploadActivity('upload_failed', [
                            'file_name' => $fileName,
                            'tmp_name' => $fileTmpName,
                            'upload_path' => $uploadPath,
                            'error' => error_get_last()
                        ]);
                    }
                }
            }
        }
        
        echo json_encode([
            'success' => true,
            'files' => $uploadedFiles,
            'count' => count($uploadedFiles)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Upload failed: ' . $e->getMessage()
        ]);
    }
}

function handlePublishProducts() {
    try {
        global $pdo;
        
        $productsData = json_decode($_POST['products'], true);
        if (!$productsData) {
            throw new Exception('Invalid products data');
        }
        
        $pdo->beginTransaction();
        $successCount = 0;
        $errors = [];
        
        foreach ($productsData as $productData) {
            try {
                // Validate required fields
                if (empty($productData['title'])) {
                    $errors[] = 'Product title is required';
                    continue;
                }
                
                // Create slug
                $slug = createUniqueSlug($productData['title']);
                
                // Handle image upload if provided
                $imagePath = '';
                if (!empty($productData['image_data'])) {
                    $imagePath = saveImageFromData($productData['image_data'], $slug);
                } elseif (!empty($productData['image'])) {
                    // Use the already uploaded image path
                    $imagePath = $productData['image'];
                    
                    // Fix double assets path issue
                    if (strpos($imagePath, 'assets/assets/') === 0) {
                        $imagePath = str_replace('assets/assets/', 'assets/', $imagePath);
                    }
                }
                
                // Debug: Log image path
                logBulkUploadActivity('image_path', [
                    'product_title' => $productData['title'],
                    'image_path' => $imagePath,
                    'image_exists' => file_exists('../' . $imagePath)
                ]);
                
                // Insert product
                $stmt = $pdo->prepare("
                    INSERT INTO products (title, slug, description, image, original_price, is_hot, is_new, download_link) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $productData['title'],
                    $slug,
                    $productData['description'] ?? '',
                    $imagePath,
                    $productData['original_price'] ?? null,
                    $productData['is_hot'] ?? false,
                    $productData['is_new'] ?? false,
                    $productData['download_link'] ?? ''
                ]);
                
                $productId = $pdo->lastInsertId();
                
                // Add categories
                if (!empty($productData['categories'])) {
                    foreach ($productData['categories'] as $categoryId) {
                        $stmt = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
                        $stmt->execute([$productId, $categoryId]);
                    }
                }
                
                // Add tags
                if (!empty($productData['tags'])) {
                    addTagsToProduct($productId, $productData['tags']);
                }
                
                // Add additional images
                if (!empty($productData['additionalImages'])) {
                    foreach ($productData['additionalImages'] as $additionalImagePath) {
                        // Fix double assets path issue
                        $imagePath = $additionalImagePath;
                        if (strpos($imagePath, 'assets/assets/') === 0) {
                            $imagePath = str_replace('assets/assets/', 'assets/', $imagePath);
                        }
                        addProductImage($productId, $imagePath, '', 0);
                    }
                }
                
                $successCount++;
                
            } catch (Exception $e) {
                $errors[] = 'Error processing product "' . ($productData['title'] ?? 'Unknown') . '": ' . $e->getMessage();
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'count' => $successCount,
            'errors' => $errors
        ]);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode([
            'success' => false,
            'message' => 'Publish failed: ' . $e->getMessage()
        ]);
    }
}

function handleSaveDraft() {
    try {
        $productsData = json_decode($_POST['products'], true);
        if (!$productsData) {
            throw new Exception('Invalid products data');
        }
        
        // Load existing drafts
        $draftsFile = '../uploads/drafts/products_drafts.json';
        $draftsDir = dirname($draftsFile);
        
        if (!is_dir($draftsDir)) {
            mkdir($draftsDir, 0755, true);
        }
        
        $existingDrafts = [];
        if (file_exists($draftsFile)) {
            $existingDrafts = json_decode(file_get_contents($draftsFile), true) ?? [];
        }
        
        // Check maximum drafts limit
        if (count($existingDrafts) + count($productsData) > 160) {
            throw new Exception('Draft limit exceeded (maximum 160 products)');
        }
        
        // Add new drafts
        foreach ($productsData as $product) {
            $product['draft_id'] = uniqid('draft_');
            $product['created_at'] = date('Y-m-d H:i:s');
            $existingDrafts[] = $product;
        }
        
        // Save drafts
        file_put_contents($draftsFile, json_encode($existingDrafts, JSON_PRETTY_PRINT));
        
        echo json_encode([
            'success' => true,
            'count' => count($productsData),
            'total_drafts' => count($existingDrafts)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Save draft failed: ' . $e->getMessage()
        ]);
    }
}

function handleGetDrafts() {
    try {
        $draftsFile = '../uploads/drafts/products_drafts.json';
        
        if (!file_exists($draftsFile)) {
            echo json_encode([
                'success' => true,
                'drafts' => []
            ]);
            return;
        }
        
        $drafts = json_decode(file_get_contents($draftsFile), true) ?? [];
        
        echo json_encode([
            'success' => true,
            'drafts' => $drafts,
            'count' => count($drafts)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Get drafts failed: ' . $e->getMessage()
        ]);
    }
}

function handlePublishDrafts() {
    try {
        global $pdo;
        
        $draftIds = json_decode($_POST['draft_ids'], true);
        if (!$draftIds) {
            throw new Exception('No draft IDs provided');
        }
        
        $draftsFile = '../uploads/drafts/products_drafts.json';
        if (!file_exists($draftsFile)) {
            throw new Exception('No drafts found');
        }
        
        $drafts = json_decode(file_get_contents($draftsFile), true) ?? [];
        $selectedDrafts = array_filter($drafts, function($draft) use ($draftIds) {
            return in_array($draft['draft_id'], $draftIds);
        });
        
        if (empty($selectedDrafts)) {
            throw new Exception('No valid drafts found');
        }
        
        $pdo->beginTransaction();
        $successCount = 0;
        $errors = [];
        
        foreach ($selectedDrafts as $draft) {
            try {
                // Validate required fields
                if (empty($draft['title'])) {
                    $errors[] = 'Product title is required';
                    continue;
                }
                
                // Create slug
                $slug = createUniqueSlug($draft['title']);
                
                // Handle image if exists
                $imagePath = '';
                if (!empty($draft['image_data'])) {
                    $imagePath = saveImageFromData($draft['image_data'], $slug);
                } elseif (!empty($draft['image'])) {
                    $imagePath = $draft['image'];
                    
                    // Fix double assets path issue
                    if (strpos($imagePath, 'assets/assets/') === 0) {
                        $imagePath = str_replace('assets/assets/', 'assets/', $imagePath);
                    }
                }
                
                // Debug: Log image path
                logBulkUploadActivity('draft_image_path', [
                    'product_title' => $draft['title'],
                    'image_path' => $imagePath,
                    'image_exists' => file_exists('../' . $imagePath)
                ]);
                
                // Insert product
                $stmt = $pdo->prepare("
                    INSERT INTO products (title, slug, description, image, original_price, is_hot, is_new, download_link) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $draft['title'],
                    $slug,
                    $draft['description'] ?? '',
                    $imagePath,
                    $draft['original_price'] ?? null,
                    $draft['is_hot'] ?? false,
                    $draft['is_new'] ?? false,
                    $draft['download_link'] ?? ''
                ]);
                
                $productId = $pdo->lastInsertId();
                
                // Add categories
                if (!empty($draft['categories'])) {
                    foreach ($draft['categories'] as $categoryId) {
                        $stmt = $pdo->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
                        $stmt->execute([$productId, $categoryId]);
                    }
                }
                
                // Add tags
                if (!empty($draft['tags'])) {
                    addTagsToProduct($productId, $draft['tags']);
                }
                
                $successCount++;
                
            } catch (Exception $e) {
                $errors[] = 'Error processing draft "' . ($draft['title'] ?? 'Unknown') . '": ' . $e->getMessage();
            }
        }
        
        // Remove published drafts
        $remainingDrafts = array_filter($drafts, function($draft) use ($draftIds) {
            return !in_array($draft['draft_id'], $draftIds);
        });
        
        file_put_contents($draftsFile, json_encode($remainingDrafts, JSON_PRETTY_PRINT));
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'count' => $successCount,
            'errors' => $errors
        ]);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode([
            'success' => false,
            'message' => 'Publish drafts failed: ' . $e->getMessage()
        ]);
    }
}

function handleDeleteImages() {
    try {
        $imagePaths = json_decode($_POST['image_paths'], true);
        if (!$imagePaths || !is_array($imagePaths)) {
            throw new Exception('No image paths provided');
        }
        
        $deletedCount = 0;
        $errors = [];
        
        foreach ($imagePaths as $imagePath) {
            // Ensure the path is safe (only allow assets/images/products/)
            if (strpos($imagePath, 'assets/images/products/') !== 0) {
                $errors[] = 'Invalid image path: ' . $imagePath;
                continue;
            }
            
            $fullPath = '../' . $imagePath;
            
            // Debug: Log before deletion attempt
            logBulkUploadActivity('before_delete', [
                'image_path' => $imagePath,
                'full_path' => $fullPath,
                'file_exists' => file_exists($fullPath),
                'is_writable' => is_writable($fullPath)
            ]);
            
            // Check if file exists and delete it
            if (file_exists($fullPath)) {
                if (unlink($fullPath)) {
                    $deletedCount++;
                    logBulkUploadActivity('file_deleted', [
                        'image_path' => $imagePath,
                        'full_path' => $fullPath
                    ]);
                } else {
                    $errors[] = 'Failed to delete file: ' . $imagePath;
                    logBulkUploadActivity('delete_failed', [
                        'image_path' => $imagePath,
                        'full_path' => $fullPath,
                        'error' => error_get_last()
                    ]);
                }
            } else {
                // File doesn't exist, but that's okay - just log it
                logBulkUploadActivity('file_not_found', [
                    'image_path' => $imagePath,
                    'full_path' => $fullPath
                ]);
            }
        }
        
        echo json_encode([
            'success' => true,
            'deleted_count' => $deletedCount,
            'errors' => $errors
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Delete images failed: ' . $e->getMessage()
        ]);
    }
}

function handleDeleteDraft() {
    try {
        $draftId = $_POST['draft_id'] ?? '';
        if (!$draftId) {
            throw new Exception('No draft ID provided');
        }
        
        $draftsFile = '../uploads/drafts/products_drafts.json';
        if (!file_exists($draftsFile)) {
            throw new Exception('No drafts found');
        }
        
        $drafts = json_decode(file_get_contents($draftsFile), true) ?? [];
        $remainingDrafts = array_filter($drafts, function($draft) use ($draftId) {
            return $draft['draft_id'] !== $draftId;
        });
        
        file_put_contents($draftsFile, json_encode($remainingDrafts, JSON_PRETTY_PRINT));
        
        echo json_encode([
            'success' => true,
            'message' => 'Draft deleted successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Delete draft failed: ' . $e->getMessage()
        ]);
    }
}

// Helper functions
function validateUploadedFile($fileName, $fileSize, $fileType) {
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 10 * 1024 * 1024; // 10MB
    
    if (!in_array($fileType, $allowedTypes)) {
        return ['valid' => false, 'message' => 'Invalid file type'];
    }
    
    if ($fileSize > $maxSize) {
        return ['valid' => false, 'message' => 'File too large'];
    }
    
    return ['valid' => true];
}

function saveImageFromData($imageData, $slug) {
    $uploadDir = '../assets/images/products/';
    
    // Create directory if not exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Decode base64 image data
    $imageData = str_replace('data:image/png;base64,', '', $imageData);
    $imageData = str_replace('data:image/jpeg;base64,', '', $imageData);
    $imageData = str_replace('data:image/jpg;base64,', '', $imageData);
    
    $imageData = base64_decode($imageData);
    
    // Generate filename
    $fileName = $slug . '_' . uniqid() . '.jpg';
    $filePath = $uploadDir . $fileName;
    
    // Save image
    if (file_put_contents($filePath, $imageData)) {
        return 'assets/images/products/' . $fileName;
    }
    
    return '';
}

// Log activity
function logBulkUploadActivity($action, $details) {
    $logFile = '../logs/bulk_upload.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " - {$action}: " . json_encode($details) . "\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}
?> 