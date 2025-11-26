<?php
/**
 * API Handler for Image Search
 * Handles image upload and similarity search
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Start session and include required files
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/config.php';
require_once '../includes/image-hash.php';

// Response function
function sendResponse($success, $data = [], $message = '', $pagination = null) {
    $response = [
        'success' => $success,
        'data' => $data,
        'results' => $data, // For backward compatibility
        'message' => $message,
        'timestamp' => time()
    ];
    
    // Add pagination info if provided
    if ($pagination) {
        $response['pagination'] = $pagination;
    }
    
    echo json_encode($response);
    exit;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Method not allowed');
}

// Check if action is provided
$action = $_POST['action'] ?? '';

if ($action !== 'search') {
    sendResponse(false, [], 'Invalid action');
}

try {
    // Validate file upload
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        sendResponse(false, [], 'No image file uploaded or upload error');
    }

    $uploadedFile = $_FILES['image'];
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($uploadedFile['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        sendResponse(false, [], 'File type not supported. Please use JPG, PNG, GIF, or WEBP');
    }
    
    // Validate file size (5MB max)
    if ($uploadedFile['size'] > 5 * 1024 * 1024) {
        sendResponse(false, [], 'File too large. Maximum size is 5MB');
    }
    
    // Create temp directory if not exists
    $tempDir = '../uploads/temp/search/';
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0777, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($uploadedFile['name'], PATHINFO_EXTENSION);
    $filename = 'search_' . uniqid() . '_' . time() . '.' . $extension;
    $tempPath = $tempDir . $filename;
    
    // Move uploaded file to temp directory
    if (!move_uploaded_file($uploadedFile['tmp_name'], $tempPath)) {
        sendResponse(false, [], 'Failed to save uploaded file');
    }
    
    // Get search parameters
    $searchMethod = $_POST['method'] ?? 'hybrid'; // hybrid, phash, color, edge, lbp
    $page = isset($_POST['page']) ? max(1, (int)$_POST['page']) : 1;
    $limit = 21; // Fixed limit for pagination
    $offset = ($page - 1) * $limit;
    $getAllResults = isset($_POST['get_all_results']) ? (bool)$_POST['get_all_results'] : false;
    
    // Get hybrid weights if provided
    $hybridWeights = [
        'template' => isset($_POST['template_weight']) ? max(0, min(100, (float)$_POST['template_weight'])) : 50,
        'color' => isset($_POST['color_weight']) ? max(0, min(100, (float)$_POST['color_weight'])) : 35,
        'edge' => isset($_POST['edge_weight']) ? max(0, min(100, (float)$_POST['edge_weight'])) : 4,
        'lbp' => isset($_POST['lbp_weight']) ? max(0, min(100, (float)$_POST['lbp_weight'])) : 5,
        'ocr' => isset($_POST['ocr_weight']) ? max(0, min(100, (float)$_POST['ocr_weight'])) : 5,
        'hash' => isset($_POST['hash_weight']) ? max(0, min(100, (float)$_POST['hash_weight'])) : 1
    ];
    
    // Normalize weights to sum to 100
    $totalWeight = array_sum($hybridWeights);
    if ($totalWeight > 0) {
        foreach ($hybridWeights as $key => $weight) {
            $hybridWeights[$key] = ($weight / $totalWeight) * 100;
        }
    }
    
    $similarProducts = [];
    
    // Choose search method
    switch ($searchMethod) {
        case 'hybrid':
            // Use hybrid approach (Color + Edge + LBP + pHash) with dynamic weights
            if ($getAllResults) {
                // Get all results for filtering (no limit)
                $hybridResults = ImageHash::findSimilarProductsHybrid($tempPath, 10000, $hybridWeights, 0);
                $similarProducts = $hybridResults['results'] ?? [];
                $paginationInfo = [
                    'total' => count($similarProducts),
                    'page' => 1,
                    'limit' => count($similarProducts),
                    'total_pages' => 1
                ];
            } else {
                // Get paginated results
                $hybridResults = ImageHash::findSimilarProductsHybrid($tempPath, $limit, $hybridWeights, $offset);
                $similarProducts = $hybridResults['results'] ?? [];
                $paginationInfo = [
                    'total' => $hybridResults['total'] ?? 0,
                    'page' => $hybridResults['page'] ?? 1,
                    'limit' => $hybridResults['limit'] ?? $limit,
                    'total_pages' => $hybridResults['total_pages'] ?? 1
                ];
            }
            break;
            
        case 'color':
            // Color histogram with improved HSV analysis
            $searchColor = ImageHash::colorHistogram($tempPath);
            $searchColorHSV = ImageHash::colorHistogramHSV($tempPath);
            if ($searchColor && $searchColorHSV) {
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = findSimilarByColorImproved($searchColor, $searchColorHSV, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            } elseif ($searchColor) {
                // Fallback to RGB only
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = findSimilarByColor($searchColor, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            }
            break;
            
        case 'edge':
            // Edge detection only  
            $searchEdge = ImageHash::edgeFeatures($tempPath);
            if ($searchEdge) {
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = findSimilarByEdge($searchEdge, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            }
            break;
            
        case 'lbp':
            // LBP features only
            $searchLBP = ImageHash::lbpFeatures($tempPath);
            if ($searchLBP) {
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = findSimilarByLBP($searchLBP, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            }
            break;
            
        case 'template':
            // Template Matching - Best for edited images with similar center content
            $searchTemplate = ImageHash::templateFeatures($tempPath);
            if ($searchTemplate) {
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = findSimilarByTemplate($searchTemplate, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            }
            break;
            
        case 'ocr':
            // OCR - Text recognition for images with text content
            $searchOCR = ImageHash::ocrFeatures($tempPath);
            if ($searchOCR) {
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = findSimilarByOCR($searchOCR, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            }
            break;
            
        case 'phash':
        default:
            // Legacy pHash method
            $searchHash = ImageHash::perceptualHash($tempPath);
            if ($searchHash) {
                $maxDistance = isset($_POST['max_distance']) ? (int)$_POST['max_distance'] : 15;
                $maxDistance = max(1, min(30, $maxDistance));
                $limitForAll = $getAllResults ? 10000 : 1000;
                $allResults = ImageHash::findSimilarProducts($searchHash, $maxDistance, $limitForAll);
                $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
                $paginationInfo = [
                    'total' => count($allResults),
                    'page' => $page,
                    'limit' => $getAllResults ? count($allResults) : $limit,
                    'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
                ];
            }
            break;
    }
    
    // If hybrid search failed or no results, fallback to pHash
    if (empty($similarProducts) && $searchMethod !== 'phash') {
        $searchHash = ImageHash::perceptualHash($tempPath);
        if ($searchHash) {
            $limitForAll = $getAllResults ? 10000 : 1000;
            $allResults = ImageHash::findSimilarProducts($searchHash, 20, $limitForAll);
            $similarProducts = $getAllResults ? $allResults : array_slice($allResults, $offset, $limit);
            $paginationInfo = [
                'total' => count($allResults),
                'page' => $page,
                'limit' => $getAllResults ? count($allResults) : $limit,
                'total_pages' => $getAllResults ? 1 : ceil(count($allResults) / $limit)
            ];
            // Mark as fallback method
            foreach ($similarProducts as &$product) {
                $product['method'] = 'phash_fallback';
                $product['note'] = 'Fallback to pHash method';
            }
        }
    }
    
    // Initialize pagination info if not set
    if (!isset($paginationInfo)) {
        $paginationInfo = [
            'total' => count($similarProducts),
            'page' => $page,
            'limit' => $limit,
            'total_pages' => 1
        ];
    }
    
    // Clean up temp file
    unlink($tempPath);
    
    // Log search activity
    $logData = [
        'action' => 'image_search',
        'method' => $searchMethod,
        'results_count' => count($similarProducts),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Log to file (optional)
    if (defined('LOG_IMAGE_SEARCHES') && constant('LOG_IMAGE_SEARCHES')) {
        file_put_contents(
            '../logs/image_search.log', 
            json_encode($logData) . "\n", 
            FILE_APPEND | LOCK_EX
        );
    }
    
    // Format results for frontend with categories and tags
    $formattedResults = [];
    foreach ($similarProducts as $product) {
        // Get categories for this product
        $categories = getProductCategories($product['product_id']);
        
        // Get tags for this product
        $tags = getProductTags($product['product_id']);
        
        $formattedResults[] = [
            'product_id' => (int)$product['product_id'],
            'title' => htmlspecialchars($product['title']),
            'slug' => htmlspecialchars($product['slug']),
            'image' => htmlspecialchars($product['image']),
            'is_hot' => (bool)$product['is_hot'],
            'is_new' => (bool)$product['is_new'],
            'distance' => (int)$product['distance'],
            'similarity' => (float)$product['similarity'],
            'categories' => $categories,
            'tags' => $tags,
            // Include detailed scores for hybrid method
            'template_score' => $product['template_score'] ?? null,
            'color_score' => $product['color_score'] ?? null,
            'edge_score' => $product['edge_score'] ?? null,
            'lbp_score' => $product['lbp_score'] ?? null,
            'ocr_score' => $product['ocr_score'] ?? null,
            'hash_score' => $product['hash_score'] ?? null
        ];
    }
    
    // Return results with pagination info
    sendResponse(true, $formattedResults, count($formattedResults) . ' similar products found', $paginationInfo);
    
} catch (Exception $e) {
    // Log error
    error_log('Image search error: ' . $e->getMessage());
    
    // Clean up temp file if exists
    if (isset($tempPath) && file_exists($tempPath)) {
        unlink($tempPath);
    }
    
    sendResponse(false, [], 'An error occurred while processing your request');
}

/**
 * Helper function to validate image file
 */
function validateImageFile($filePath) {
    // Check if file exists and is readable
    if (!file_exists($filePath) || !is_readable($filePath)) {
        return false;
    }
    
    // Get image info
    $imageInfo = getimagesize($filePath);
    if (!$imageInfo) {
        return false;
    }
    
    // Check image dimensions (minimum 50x50, maximum 5000x5000)
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    if ($width < 50 || $height < 50 || $width > 5000 || $height > 5000) {
        return false;
    }
    
    return true;
}

/**
 * Helper function to clean old temp files
 */
function cleanOldTempFiles($directory, $maxAge = 3600) {
    if (!is_dir($directory)) {
        return;
    }
    
    $files = glob($directory . 'search_*');
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file) && ($now - filemtime($file)) > $maxAge) {
            unlink($file);
        }
    }
}

// Clean old temp files (older than 1 hour)
cleanOldTempFiles('../uploads/temp/search/', 3600);

/**
 * Find similar products by improved color analysis (RGB + HSV)
 * @param array $searchColor RGB Color histogram of search image
 * @param array $searchColorHSV HSV Color histogram of search image
 * @param int $limit Maximum results
 * @return array Similar products
 */
function findSimilarByColorImproved($searchColor, $searchColorHSV, $limit = 20) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                   pf.color_histogram
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != ''
            ORDER BY p.id
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results = [];
        
        foreach ($products as $product) {
            $productColor = json_decode($product['color_histogram'], true);
            if (!$productColor) continue;
            
            // Calculate both RGB and HSV similarities
            $rgbSimilarity = ImageHash::compareColorHistogram($searchColor, $productColor);
            
            $hsvSimilarity = 0;
            if (isset($productColor['type']) && $productColor['type'] === 'hsv') {
                $hsvSimilarity = ImageHash::compareColorHistogramHSV($searchColorHSV, $productColor);
            } else {
                // Fallback: use RGB with penalty
                $hsvSimilarity = $rgbSimilarity * 0.9;
            }
            
            // Combine similarities (60% HSV, 40% RGB)
            $finalSimilarity = ($hsvSimilarity * 0.6) + ($rgbSimilarity * 0.4);
            
            if ($finalSimilarity > 25) { // Minimum 25% similarity (reduced for better detection)
                $results[] = [
                    'product_id' => $product['id'],
                    'title' => $product['title'],
                    'slug' => $product['slug'],
                    'image' => $product['image'],
                    'is_hot' => $product['is_hot'],
                    'is_new' => $product['is_new'],
                    'similarity' => round($finalSimilarity, 2),
                    'rgb_score' => round($rgbSimilarity, 2),
                    'hsv_score' => round($hsvSimilarity, 2),
                    'method' => 'color_improved'
                ];
            }
        }
        
        // Sort by similarity (highest first)
        usort($results, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return array_slice($results, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in improved color search: " . $e->getMessage());
        return [];
    }
}

/**
 * Find similar products by color histogram only (legacy function)
 * @param array $searchColor Color histogram of search image
 * @param int $limit Maximum results
 * @return array Similar products
 */
function findSimilarByColor($searchColor, $limit = 20) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                   pf.color_histogram
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != ''
            ORDER BY p.id
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results = [];
        
        foreach ($products as $product) {
            $productColor = json_decode($product['color_histogram'], true);
            if (!$productColor) continue;
            
            $similarity = ImageHash::compareColorHistogram($searchColor, $productColor);
            
            if ($similarity > 25) { // Minimum 25% similarity (reduced for better detection)
                $results[] = [
                    'product_id' => $product['id'],
                    'title' => $product['title'],
                    'slug' => $product['slug'],
                    'image' => $product['image'],
                    'is_hot' => $product['is_hot'],
                    'is_new' => $product['is_new'],
                    'similarity' => round($similarity, 2),
                    'method' => 'color'
                ];
            }
        }
        
        // Sort by similarity (highest first)
        usort($results, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return array_slice($results, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in color search: " . $e->getMessage());
        return [];
    }
}

/**
 * Find similar products by edge features only
 * @param array $searchEdge Edge features of search image
 * @param int $limit Maximum results
 * @return array Similar products
 */
function findSimilarByEdge($searchEdge, $limit = 20) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                   pf.edge_features
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != ''
            ORDER BY p.id
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results = [];
        
        foreach ($products as $product) {
            $productEdge = json_decode($product['edge_features'], true);
            if (!$productEdge) continue;
            
            $similarity = ImageHash::compareEdgeFeatures($searchEdge, $productEdge);
            
            if ($similarity > 20) { // Minimum 20% similarity (reduced for better detection)
                $results[] = [
                    'product_id' => $product['id'],
                    'title' => $product['title'],
                    'slug' => $product['slug'],
                    'image' => $product['image'],
                    'is_hot' => $product['is_hot'],
                    'is_new' => $product['is_new'],
                    'similarity' => round($similarity, 2),
                    'method' => 'edge'
                ];
            }
        }
        
        // Sort by similarity (highest first)
        usort($results, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return array_slice($results, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in edge search: " . $e->getMessage());
        return [];
    }
}

/**
 * Find similar products by LBP features only
 * @param array $searchLBP LBP features of search image
 * @param int $limit Maximum results
 * @return array Similar products
 */
function findSimilarByLBP($searchLBP, $limit = 20) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                   pf.lbp_features
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != '' 
            AND pf.lbp_features IS NOT NULL AND pf.lbp_features != ''
            ORDER BY p.id
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results = [];
        
        foreach ($products as $product) {
            $productLBP = json_decode($product['lbp_features'], true);
            if (!$productLBP) continue;
            
            $similarity = ImageHash::compareLBPFeatures($searchLBP, $productLBP);
            
            if ($similarity > 15) { // Minimum 15% similarity (reduced for better detection)
                $results[] = [
                    'product_id' => $product['id'],
                    'title' => $product['title'],
                    'slug' => $product['slug'],
                    'image' => $product['image'],
                    'is_hot' => $product['is_hot'],
                    'is_new' => $product['is_new'],
                    'similarity' => round($similarity, 2),
                    'method' => 'lbp'
                ];
            }
        }
        
        // Sort by similarity (highest first)
        usort($results, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return array_slice($results, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in LBP search: " . $e->getMessage());
        return [];
    }
}

/**
 * Find similar products by Template Matching - Best for edited images with similar center content
 * @param array $searchTemplate Template features of search image
 * @param int $limit Maximum results
 * @return array Similar products
 */
function findSimilarByTemplate($searchTemplate, $limit = 20) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                   pf.template_features
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != '' 
            AND pf.template_features IS NOT NULL AND pf.template_features != ''
            ORDER BY p.id
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results = [];
        
        foreach ($products as $product) {
            $productTemplate = json_decode($product['template_features'], true);
            if (!$productTemplate) continue;
            
            $similarity = ImageHash::compareTemplateFeatures($searchTemplate, $productTemplate);
            
            if ($similarity > 30) { // Minimum 30% similarity for template matching
                $results[] = [
                    'product_id' => $product['id'],
                    'title' => $product['title'],
                    'slug' => $product['slug'],
                    'image' => $product['image'],
                    'is_hot' => $product['is_hot'],
                    'is_new' => $product['is_new'],
                    'similarity' => round($similarity, 2),
                    'method' => 'template'
                ];
            }
        }
        
        // Sort by similarity (highest first)
        usort($results, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return array_slice($results, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in template search: " . $e->getMessage());
        return [];
    }
}

function findSimilarByOCR($searchOCR, $limit = 20) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                   pf.ocr_features
            FROM products p
            JOIN product_features pf ON p.id = pf.product_id
            WHERE p.image IS NOT NULL AND p.image != '' 
            AND pf.ocr_features IS NOT NULL AND pf.ocr_features != ''
            ORDER BY p.id
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results = [];
        
        foreach ($products as $product) {
            $productOCR = json_decode($product['ocr_features'], true);
            if (!$productOCR) continue;
            
            $similarity = ImageHash::compareOCRFeatures($searchOCR, $productOCR);
            
            if ($similarity > 20) { // Minimum 20% similarity for OCR
                $results[] = [
                    'product_id' => $product['id'],
                    'title' => $product['title'],
                    'slug' => $product['slug'],
                    'image' => $product['image'],
                    'is_hot' => $product['is_hot'],
                    'is_new' => $product['is_new'],
                    'similarity' => round($similarity, 2),
                    'method' => 'ocr'
                ];
            }
        }
        
        // Sort by similarity (highest first)
        usort($results, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        return array_slice($results, 0, $limit);
        
    } catch (Exception $e) {
        error_log("Error in OCR search: " . $e->getMessage());
        return [];
    }
}
?>
