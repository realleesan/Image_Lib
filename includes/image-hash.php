<?php
/**
 * Image Hash Class - Xử lý tạo hash và so sánh ảnh
 * Sử dụng Perceptual Hashing để tìm ảnh tương đồng
 */

class ImageHash {
    
    /**
     * Check if GD image is valid (compatible with PHP 7.x and 8.x)
     * @param mixed $image
     * @return bool
     */
    private static function isValidGdImage($image) {
        // PHP 8.0+: GdImage object
        if (class_exists('GdImage') && $image instanceof GdImage) {
            return true;
        }
        // PHP 7.x: resource
        return is_resource($image) && get_resource_type($image) === 'gd';
    }
    
    /**
     * Extract OCR features from image (Text Recognition) - Optimized Version
     * @param string $imagePath Đường dẫn đến ảnh
     * @return array|false OCR features hoặc false nếu lỗi
     */
    public static function ocrFeatures($imagePath) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Skip very small images
        if ($width < 50 || $height < 50) {
            imagedestroy($image);
            return false;
        }
        
        // Resize image for faster processing (max 400px)
        $maxSize = 400;
        if ($width > $maxSize || $height > $maxSize) {
            $scale = min($maxSize / $width, $maxSize / $height);
            $newWidth = intval($width * $scale);
            $newHeight = intval($height * $scale);
            
            $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($resizedImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resizedImage;
            $width = $newWidth;
            $height = $newHeight;
        }
        
        // Fast OCR analysis using sampling
        $textFeatures = self::fastOCRAnalysis($image, $width, $height);
        
        // Clean up
        imagedestroy($image);
        
        return $textFeatures;
    }
    
    /**
     * Fast OCR analysis using sampling instead of full pixel processing
     * @param resource|GdImage $image
     * @param int $width
     * @param int $height
     * @return array
     */
    private static function fastOCRAnalysis($image, $width, $height) {
        // Sample every 4th pixel for faster processing
        $sampleRate = 4;
        $textPixels = 0;
        $totalPixels = 0;
        $gridSize = 8; // 8x8 grid for distribution analysis
        $grid = array_fill(0, $gridSize, array_fill(0, $gridSize, 0));
        
        // Convert to grayscale and analyze
        for ($y = 0; $y < $height; $y += $sampleRate) {
            for ($x = 0; $x < $width; $x += $sampleRate) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                // Convert to grayscale
                $gray = intval(($r + $g + $b) / 3);
                
                // Simple threshold for text detection
                if ($gray < 100) { // Dark pixels (potential text)
                    $textPixels++;
                    
                    // Update grid distribution
                    $gridX = min($gridSize - 1, intval(($x / $width) * $gridSize));
                    $gridY = min($gridSize - 1, intval(($y / $height) * $gridSize));
                    $grid[$gridY][$gridX]++;
                }
                $totalPixels++;
            }
        }
        
        // Calculate features
        $textDensity = $totalPixels > 0 ? $textPixels / $totalPixels : 0;
        
        // Count non-empty grid cells (text regions)
        $textRegions = 0;
        foreach ($grid as $row) {
            foreach ($row as $cell) {
                if ($cell > 0) $textRegions++;
            }
        }
        
        // Calculate text distribution features
        $distribution = [];
        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                if ($grid[$y][$x] > 0) {
                    $distribution[] = [
                        'x' => $x / $gridSize,
                        'y' => $y / $gridSize,
                        'size' => $grid[$y][$x]
                    ];
                }
            }
        }
        
        return [
            'text_regions' => $textRegions,
            'total_text_pixels' => $textPixels * ($sampleRate * $sampleRate), // Estimate total
            'text_density' => $textDensity,
            'text_distribution' => $distribution,
            'character_features' => [] // Simplified - no character analysis for speed
        ];
    }
    
    /**
     * Preprocess image for better OCR
     * @param resource|GdImage $image
     * @return resource|GdImage
     */
    private static function preprocessImageForOCR($image) {
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Create grayscale image
        $grayImage = imagecreatetruecolor($width, $height);
        imagecopy($grayImage, $image, 0, 0, 0, 0, $width, $height);
        
        // Convert to grayscale
        imagefilter($grayImage, IMG_FILTER_GRAYSCALE);
        
        // Enhance contrast
        imagefilter($grayImage, IMG_FILTER_CONTRAST, -50);
        
        // Apply threshold to create binary image
        $binaryImage = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($binaryImage, 255, 255, 255);
        $black = imagecolorallocate($binaryImage, 0, 0, 0);
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($grayImage, $x, $y);
                $gray = ($rgb >> 16) & 0xFF;
                
                // Simple threshold
                $color = $gray > 128 ? $white : $black;
                imagesetpixel($binaryImage, $x, $y, $color);
            }
        }
        
        imagedestroy($grayImage);
        return $binaryImage;
    }
    
    /**
     * Detect text regions in image
     * @param resource|GdImage $image
     * @return array
     */
    private static function detectTextRegions($image) {
        $width = imagesx($image);
        $height = imagesy($image);
        
        $textRegions = [];
        $visited = array_fill(0, $height, array_fill(0, $width, false));
        
        // Find connected components (potential text regions)
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if (!$visited[$y][$x]) {
                    $rgb = imagecolorat($image, $x, $y);
                    $gray = ($rgb >> 16) & 0xFF;
                    
                    // If pixel is black (text), start flood fill
                    if ($gray < 128) {
                        $region = self::floodFill($image, $x, $y, $visited, $width, $height);
                        if (count($region) > 10) { // Minimum region size
                            $textRegions[] = $region;
                        }
                    }
                }
            }
        }
        
        return $textRegions;
    }
    
    /**
     * Flood fill algorithm to find connected components
     * @param resource|GdImage $image
     * @param int $startX
     * @param int $startY
     * @param array $visited
     * @param int $width
     * @param int $height
     * @return array
     */
    private static function floodFill($image, $startX, $startY, &$visited, $width, $height) {
        $stack = [[$startX, $startY]];
        $region = [];
        
        while (!empty($stack)) {
            [$x, $y] = array_pop($stack);
            
            if ($x < 0 || $x >= $width || $y < 0 || $y >= $height || $visited[$y][$x]) {
                continue;
            }
            
            $rgb = imagecolorat($image, $x, $y);
            $gray = ($rgb >> 16) & 0xFF;
            
            if ($gray < 128) { // Black pixel
                $visited[$y][$x] = true;
                $region[] = [$x, $y];
                
                // Add neighbors
                $stack[] = [$x + 1, $y];
                $stack[] = [$x - 1, $y];
                $stack[] = [$x, $y + 1];
                $stack[] = [$x, $y - 1];
            }
        }
        
        return $region;
    }
    
    /**
     * Extract text features from detected regions
     * @param resource|GdImage $image
     * @param array $textRegions
     * @return array
     */
    private static function extractTextFeatures($image, $textRegions) {
        $features = [
            'text_regions' => count($textRegions),
            'total_text_pixels' => 0,
            'text_density' => 0,
            'text_distribution' => [],
            'character_features' => []
        ];
        
        $width = imagesx($image);
        $height = imagesy($image);
        $totalPixels = $width * $height;
        
        foreach ($textRegions as $region) {
            $features['total_text_pixels'] += count($region);
            
            // Calculate region properties
            $minX = min(array_column($region, 0));
            $maxX = max(array_column($region, 0));
            $minY = min(array_column($region, 1));
            $maxY = max(array_column($region, 1));
            
            $regionWidth = $maxX - $minX + 1;
            $regionHeight = $maxY - $minY + 1;
            $regionArea = $regionWidth * $regionHeight;
            
            // Character-like features
            $aspectRatio = $regionHeight > 0 ? $regionWidth / $regionHeight : 0;
            $density = $regionArea > 0 ? count($region) / $regionArea : 0;
            
            $features['character_features'][] = [
                'width' => $regionWidth,
                'height' => $regionHeight,
                'aspect_ratio' => $aspectRatio,
                'density' => $density,
                'center_x' => ($minX + $maxX) / 2,
                'center_y' => ($minY + $maxY) / 2
            ];
            
            // Text distribution (which part of image has text)
            $centerX = ($minX + $maxX) / 2 / $width;
            $centerY = ($minY + $maxY) / 2 / $height;
            
            $features['text_distribution'][] = [
                'x' => $centerX,
                'y' => $centerY,
                'size' => count($region)
            ];
        }
        
        $features['text_density'] = $totalPixels > 0 ? $features['total_text_pixels'] / $totalPixels : 0;
        
        return $features;
    }
    
    /**
     * Compare OCR features between two images
     * @param array $features1
     * @param array $features2
     * @return float Similarity percentage (0-100)
     */
    public static function compareOCRFeatures($features1, $features2) {
        if (!$features1 || !$features2) return 0;
        
        $similarity = 0;
        $totalWeight = 0;
        
        // Compare text region count
        $regionCount1 = $features1['text_regions'] ?? 0;
        $regionCount2 = $features2['text_regions'] ?? 0;
        $maxRegions = max($regionCount1, $regionCount2);
        if ($maxRegions > 0) {
            $regionSimilarity = 1 - abs($regionCount1 - $regionCount2) / $maxRegions;
            $similarity += $regionSimilarity * 0.3;
            $totalWeight += 0.3;
        }
        
        // Compare text density
        $density1 = $features1['text_density'] ?? 0;
        $density2 = $features2['text_density'] ?? 0;
        $maxDensity = max($density1, $density2);
        if ($maxDensity > 0) {
            $densitySimilarity = 1 - abs($density1 - $density2) / $maxDensity;
            $similarity += $densitySimilarity * 0.2;
            $totalWeight += 0.2;
        }
        
        // Compare character features
        $charFeatures1 = $features1['character_features'] ?? [];
        $charFeatures2 = $features2['character_features'] ?? [];
        
        if (!empty($charFeatures1) && !empty($charFeatures2)) {
            $charSimilarity = self::compareCharacterFeatures($charFeatures1, $charFeatures2);
            $similarity += $charSimilarity * 0.3;
            $totalWeight += 0.3;
        }
        
        // Compare text distribution
        $dist1 = $features1['text_distribution'] ?? [];
        $dist2 = $features2['text_distribution'] ?? [];
        
        if (!empty($dist1) && !empty($dist2)) {
            $distSimilarity = self::compareTextDistribution($dist1, $dist2);
            $similarity += $distSimilarity * 0.2;
            $totalWeight += 0.2;
        }
        
        return $totalWeight > 0 ? ($similarity / $totalWeight) * 100 : 0;
    }
    
    /**
     * Compare character features
     * @param array $features1
     * @param array $features2
     * @return float
     */
    private static function compareCharacterFeatures($features1, $features2) {
        if (empty($features1) || empty($features2)) return 0;
        
        $similarity = 0;
        $count = 0;
        
        // Compare average aspect ratio
        $avgRatio1 = array_sum(array_column($features1, 'aspect_ratio')) / count($features1);
        $avgRatio2 = array_sum(array_column($features2, 'aspect_ratio')) / count($features2);
        $maxRatio = max($avgRatio1, $avgRatio2);
        if ($maxRatio > 0) {
            $similarity += 1 - abs($avgRatio1 - $avgRatio2) / $maxRatio;
            $count++;
        }
        
        // Compare average density
        $avgDensity1 = array_sum(array_column($features1, 'density')) / count($features1);
        $avgDensity2 = array_sum(array_column($features2, 'density')) / count($features2);
        $maxDensity = max($avgDensity1, $avgDensity2);
        if ($maxDensity > 0) {
            $similarity += 1 - abs($avgDensity1 - $avgDensity2) / $maxDensity;
            $count++;
        }
        
        return $count > 0 ? $similarity / $count : 0;
    }
    
    /**
     * Compare text distribution
     * @param array $dist1
     * @param array $dist2
     * @return float
     */
    private static function compareTextDistribution($dist1, $dist2) {
        if (empty($dist1) || empty($dist2)) return 0;
        
        // Create grid-based comparison
        $gridSize = 5;
        $grid1 = array_fill(0, $gridSize, array_fill(0, $gridSize, 0));
        $grid2 = array_fill(0, $gridSize, array_fill(0, $gridSize, 0));
        
        // Fill grids
        foreach ($dist1 as $point) {
            $x = min($gridSize - 1, intval($point['x'] * $gridSize));
            $y = min($gridSize - 1, intval($point['y'] * $gridSize));
            $grid1[$y][$x] += $point['size'];
        }
        
        foreach ($dist2 as $point) {
            $x = min($gridSize - 1, intval($point['x'] * $gridSize));
            $y = min($gridSize - 1, intval($point['y'] * $gridSize));
            $grid2[$y][$x] += $point['size'];
        }
        
        // Compare grids
        $similarity = 0;
        $total = 0;
        
        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                $val1 = $grid1[$y][$x];
                $val2 = $grid2[$y][$x];
                $maxVal = max($val1, $val2);
                
                if ($maxVal > 0) {
                    $similarity += 1 - abs($val1 - $val2) / $maxVal;
                    $total++;
                }
            }
        }
        
        return $total > 0 ? $similarity / $total : 0;
    }
    
    /**
     * Tạo Color Histogram cho ảnh (RGB channels)
     * @param string $imagePath Đường dẫn đến ảnh
     * @param int $bins Số bins cho mỗi channel (default: 16)
     * @return array|false Color histogram data hoặc false nếu lỗi
     */
    public static function colorHistogram($imagePath, $bins = 16) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Initialize histogram arrays
        $histR = array_fill(0, $bins, 0);
        $histG = array_fill(0, $bins, 0);
        $histB = array_fill(0, $bins, 0);
        
        $binSize = 256 / $bins;
        $totalPixels = $width * $height;
        
        // Calculate histogram
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                $rBin = min(floor($r / $binSize), $bins - 1);
                $gBin = min(floor($g / $binSize), $bins - 1);
                $bBin = min(floor($b / $binSize), $bins - 1);
                
                $histR[$rBin]++;
                $histG[$gBin]++;
                $histB[$bBin]++;
            }
        }
        
        // Normalize histogram (convert to percentages)
        for ($i = 0; $i < $bins; $i++) {
            $histR[$i] = $histR[$i] / $totalPixels;
            $histG[$i] = $histG[$i] / $totalPixels;
            $histB[$i] = $histB[$i] / $totalPixels;
        }
        
        imagedestroy($image);
        
        return [
            'red' => $histR,
            'green' => $histG,
            'blue' => $histB,
            'bins' => $bins
        ];
    }
    
    /**
     * Tạo Color Histogram cho ảnh (HSV channels) - Better for lighting variations
     * @param string $imagePath Đường dẫn đến ảnh
     * @param int $bins Số bins cho mỗi channel (default: 16)
     * @return array|false HSV histogram data hoặc false nếu lỗi
     */
    public static function colorHistogramHSV($imagePath, $bins = 16) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        // Apply image normalization first
        $image = self::normalizeImage($image);
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Initialize histogram arrays
        $histH = array_fill(0, $bins, 0);
        $histS = array_fill(0, $bins, 0);
        $histV = array_fill(0, $bins, 0);
        
        $hBinSize = 360 / $bins; // Hue: 0-360
        $svBinSize = 100 / $bins; // Saturation & Value: 0-100
        $totalPixels = $width * $height;
        
        // Calculate histogram with ROI focus (80% center)
        $roiMargin = 0.1; // 10% margin on each side
        $startX = (int)($width * $roiMargin);
        $endX = (int)($width * (1 - $roiMargin));
        $startY = (int)($height * $roiMargin);
        $endY = (int)($height * (1 - $roiMargin));
        
        for ($y = $startY; $y < $endY; $y++) {
            for ($x = $startX; $x < $endX; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                // Convert RGB to HSV
                $hsv = self::rgbToHsv($r, $g, $b);
                
                $hBin = min(floor($hsv['h'] / $hBinSize), $bins - 1);
                $sBin = min(floor($hsv['s'] / $svBinSize), $bins - 1);
                $vBin = min(floor($hsv['v'] / $svBinSize), $bins - 1);
                
                $histH[$hBin]++;
                $histS[$sBin]++;
                $histV[$vBin]++;
            }
        }
        
        // Normalize histogram (convert to percentages)
        $roiPixels = ($endX - $startX) * ($endY - $startY);
        for ($i = 0; $i < $bins; $i++) {
            $histH[$i] = $histH[$i] / $roiPixels;
            $histS[$i] = $histS[$i] / $roiPixels;
            $histV[$i] = $histV[$i] / $roiPixels;
        }
        
        imagedestroy($image);
        
        return [
            'hue' => $histH,
            'saturation' => $histS,
            'value' => $histV,
            'bins' => $bins,
            'type' => 'hsv'
        ];
    }
    
    /**
     * Tạo Edge Features sử dụng improved Canny-like edge detection
     * @param string $imagePath Đường dẫn đến ảnh
     * @return array|false Edge features hoặc false nếu lỗi
     */
    public static function edgeFeatures($imagePath) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        // Apply image normalization first
        $image = self::normalizeImage($image);
        
        // Resize to higher resolution for better edge detection
        $size = 128; // Increased from 64 to 128 for better accuracy
        $resized = imagecreatetruecolor($size, $size);
        $width = imagesx($image);
        $height = imagesy($image);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $size, $size, $width, $height);
        
        // Convert to grayscale array with ROI focus
        $gray = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $rgb = imagecolorat($resized, $x, $y);
                $gray[$y][$x] = self::rgbToGray($rgb);
            }
        }
        
        // Apply Gaussian blur for noise reduction (Canny step 1)
        $gray = self::applyGaussianBlur($gray, $size);
        
        // Apply improved Sobel operator with better kernels
        $sobelX = [
            [-1, 0, 1],
            [-2, 0, 2],
            [-1, 0, 1]
        ];
        
        $sobelY = [
            [-1, -2, -1],
            [0, 0, 0],
            [1, 2, 1]
        ];
        
        $edges = [];
        $edgeIntensities = [];
        $edgeDirections = []; // For non-maximum suppression
        
        // ROI boundaries for focused edge detection
        $roiMargin = 0.1; // 10% margin
        $startX = max(1, (int)($size * $roiMargin));
        $endX = min($size - 1, (int)($size * (1 - $roiMargin)));
        $startY = max(1, (int)($size * $roiMargin));
        $endY = min($size - 1, (int)($size * (1 - $roiMargin)));
        
        for ($y = $startY; $y < $endY; $y++) {
            for ($x = $startX; $x < $endX; $x++) {
                $gx = 0;
                $gy = 0;
                
                // Apply Sobel kernels
                for ($ky = -1; $ky <= 1; $ky++) {
                    for ($kx = -1; $kx <= 1; $kx++) {
                        $pixel = $gray[$y + $ky][$x + $kx];
                        $gx += $pixel * $sobelX[$ky + 1][$kx + 1];
                        $gy += $pixel * $sobelY[$ky + 1][$kx + 1];
                    }
                }
                
                $magnitude = sqrt($gx * $gx + $gy * $gy);
                $direction = atan2($gy, $gx);
                
                $edges[$y][$x] = $magnitude;
                $edgeDirections[$y][$x] = $direction;
                $edgeIntensities[] = $magnitude;
            }
        }
        
        // Apply non-maximum suppression (Canny step 3)
        $edges = self::applyNonMaxSuppression($edges, $edgeDirections, $size);
        
        // Recalculate edge intensities after suppression
        $edgeIntensities = [];
        foreach ($edges as $row) {
            foreach ($row as $magnitude) {
                if ($magnitude > 0) {
                    $edgeIntensities[] = $magnitude;
                }
            }
        }
        
        // Calculate edge statistics
        sort($edgeIntensities);
        $count = count($edgeIntensities);
        $mean = array_sum($edgeIntensities) / $count;
        $median = $edgeIntensities[floor($count / 2)];
        $q1 = $edgeIntensities[floor($count * 0.25)];
        $q3 = $edgeIntensities[floor($count * 0.75)];
        
        // Create edge density map (8x8 grid)
        $gridSize = 8;
        $cellSize = $size / $gridSize;
        $densityMap = [];
        
        for ($gy = 0; $gy < $gridSize; $gy++) {
            for ($gx = 0; $gx < $gridSize; $gx++) {
                $density = 0;
                $cellCount = 0;
                
                for ($y = $gy * $cellSize; $y < ($gy + 1) * $cellSize && $y < $size - 1; $y++) {
                    for ($x = $gx * $cellSize; $x < ($gx + 1) * $cellSize && $x < $size - 1; $x++) {
                        if (isset($edges[$y][$x])) {
                            $density += $edges[$y][$x];
                            $cellCount++;
                        }
                    }
                }
                
                $densityMap[] = $cellCount > 0 ? $density / $cellCount : 0;
            }
        }
        
        imagedestroy($image);
        imagedestroy($resized);
        
        return [
            'mean' => $mean,
            'median' => $median,
            'q1' => $q1,
            'q3' => $q3,
            'density_map' => $densityMap
        ];
    }
    
    /**
     * So sánh Color Histogram sử dụng Correlation method
     * @param array $hist1 Histogram thứ nhất
     * @param array $hist2 Histogram thứ hai
     * @return float Độ tương đồng (0-100)
     */
    public static function compareColorHistogram($hist1, $hist2) {
        if (!$hist1 || !$hist2 || $hist1['bins'] !== $hist2['bins']) {
            return 0;
        }
        
        $channels = ['red', 'green', 'blue'];
        $totalCorrelation = 0;
        
        foreach ($channels as $channel) {
            $h1 = $hist1[$channel];
            $h2 = $hist2[$channel];
            
            // Calculate means
            $mean1 = array_sum($h1) / count($h1);
            $mean2 = array_sum($h2) / count($h2);
            
            // Calculate correlation coefficient
            $numerator = 0;
            $sum1 = 0;
            $sum2 = 0;
            
            for ($i = 0; $i < count($h1); $i++) {
                $diff1 = $h1[$i] - $mean1;
                $diff2 = $h2[$i] - $mean2;
                
                $numerator += $diff1 * $diff2;
                $sum1 += $diff1 * $diff1;
                $sum2 += $diff2 * $diff2;
            }
            
            $denominator = sqrt($sum1 * $sum2);
            $correlation = $denominator > 0 ? $numerator / $denominator : 0;
            $totalCorrelation += max(0, $correlation); // Only positive correlation
        }
        
        return ($totalCorrelation / 3) * 100; // Average of 3 channels, convert to percentage
    }
    
    /**
     * So sánh HSV Color Histogram - Better for lighting variations
     * @param array $hist1 HSV Histogram thứ nhất
     * @param array $hist2 HSV Histogram thứ hai
     * @return float Độ tương đồng (0-100)
     */
    public static function compareColorHistogramHSV($hist1, $hist2) {
        if (!$hist1 || !$hist2 || $hist1['bins'] !== $hist2['bins']) {
            return 0;
        }
        
        $channels = ['hue', 'saturation', 'value'];
        $weights = [0.5, 0.3, 0.2]; // Hue most important, then saturation, then value
        $totalCorrelation = 0;
        
        for ($i = 0; $i < 3; $i++) {
            $channel = $channels[$i];
            $weight = $weights[$i];
            
            $h1 = $hist1[$channel];
            $h2 = $hist2[$channel];
            
            // Calculate means
            $mean1 = array_sum($h1) / count($h1);
            $mean2 = array_sum($h2) / count($h2);
            
            // Calculate correlation coefficient
            $numerator = 0;
            $sum1 = 0;
            $sum2 = 0;
            
            for ($j = 0; $j < count($h1); $j++) {
                $diff1 = $h1[$j] - $mean1;
                $diff2 = $h2[$j] - $mean2;
                
                $numerator += $diff1 * $diff2;
                $sum1 += $diff1 * $diff1;
                $sum2 += $diff2 * $diff2;
            }
            
            $denominator = sqrt($sum1 * $sum2);
            $correlation = $denominator > 0 ? $numerator / $denominator : 0;
            $totalCorrelation += max(0, $correlation) * $weight; // Weighted correlation
        }
        
        return $totalCorrelation * 100; // Convert to percentage
    }
    
    /**
     * So sánh Edge Features
     * @param array $edge1 Edge features thứ nhất
     * @param array $edge2 Edge features thứ hai
     * @return float Độ tương đồng (0-100)
     */
    public static function compareEdgeFeatures($edge1, $edge2) {
        if (!$edge1 || !$edge2) {
            return 0;
        }
        
        // Compare statistical features
        $statFeatures = ['mean', 'median', 'q1', 'q3'];
        $statSimilarity = 0;
        
        foreach ($statFeatures as $feature) {
            $val1 = $edge1[$feature];
            $val2 = $edge2[$feature];
            $maxVal = max($val1, $val2);
            $similarity = $maxVal > 0 ? (1 - abs($val1 - $val2) / $maxVal) : 1;
            $statSimilarity += $similarity;
        }
        $statSimilarity = ($statSimilarity / count($statFeatures)) * 100;
        
        // Compare density maps using correlation
        $map1 = $edge1['density_map'];
        $map2 = $edge2['density_map'];
        
        if (count($map1) !== count($map2)) {
            return $statSimilarity * 0.5; // Only stat similarity if maps don't match
        }
        
        // Calculate correlation of density maps
        $mean1 = array_sum($map1) / count($map1);
        $mean2 = array_sum($map2) / count($map2);
        
        $numerator = 0;
        $sum1 = 0;
        $sum2 = 0;
        
        for ($i = 0; $i < count($map1); $i++) {
            $diff1 = $map1[$i] - $mean1;
            $diff2 = $map2[$i] - $mean2;
            
            $numerator += $diff1 * $diff2;
            $sum1 += $diff1 * $diff1;
            $sum2 += $diff2 * $diff2;
        }
        
        $denominator = sqrt($sum1 * $sum2);
        $mapCorrelation = $denominator > 0 ? max(0, $numerator / $denominator) : 0;
        $mapSimilarity = $mapCorrelation * 100;
        
        // Combine stat and map similarities (70% map, 30% stats)
        return ($mapSimilarity * 0.7) + ($statSimilarity * 0.3);
    }
    
    /**
     * Tạo Local Binary Patterns (LBP) features cho ảnh
     * @param string $imagePath Đường dẫn đến ảnh
     * @return array|false LBP features hoặc false nếu lỗi
     */
    public static function lbpFeatures($imagePath) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        // Apply image normalization first
        $image = self::normalizeImage($image);
        
        // Resize to higher resolution for better LBP analysis
        $size = 128; // Increased from 64 to 128 for better texture analysis
        $resized = imagecreatetruecolor($size, $size);
        $width = imagesx($image);
        $height = imagesy($image);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $size, $size, $width, $height);
        
        // Convert to grayscale array
        $gray = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $rgb = imagecolorat($resized, $x, $y);
                $gray[$y][$x] = self::rgbToGray($rgb);
            }
        }
        
        // Calculate LBP for each pixel (8-neighbor pattern) with ROI focus
        $lbpValues = [];
        $histogram = array_fill(0, 256, 0); // 256 possible LBP values (8 bits)
        
        // ROI boundaries for focused texture analysis
        $roiMargin = 0.1; // 10% margin
        $startX = max(1, (int)($size * $roiMargin));
        $endX = min($size - 1, (int)($size * (1 - $roiMargin)));
        $startY = max(1, (int)($size * $roiMargin));
        $endY = min($size - 1, (int)($size * (1 - $roiMargin)));
        
        for ($y = $startY; $y < $endY; $y++) {
            for ($x = $startX; $x < $endX; $x++) {
                $center = $gray[$y][$x];
                $lbp = 0;
                
                // 8-neighbor pattern (clockwise from top-left)
                $neighbors = [
                    $gray[$y-1][$x-1], $gray[$y-1][$x], $gray[$y-1][$x+1],  // Top row
                    $gray[$y][$x+1],                                          // Right
                    $gray[$y+1][$x+1], $gray[$y+1][$x], $gray[$y+1][$x-1],  // Bottom row
                    $gray[$y][$x-1]                                           // Left
                ];
                
                // Calculate LBP value
                for ($i = 0; $i < 8; $i++) {
                    if ($neighbors[$i] >= $center) {
                        $lbp |= (1 << (7 - $i));
                    }
                }
                
                $lbpValues[$y][$x] = $lbp;
                $histogram[$lbp]++;
            }
        }
        
        // Calculate uniform LBP (reduce from 256 to 59 patterns)
        $uniformLBP = [];
        $uniformHistogram = array_fill(0, 59, 0);
        
        foreach ($lbpValues as $row) {
            foreach ($row as $lbp) {
                $uniformValue = self::getUniformLBP($lbp);
                $uniformLBP[] = $uniformValue;
                $uniformHistogram[$uniformValue]++;
            }
        }
        
        // Calculate LBP statistics
        $totalPixels = count($uniformLBP);
        $mean = array_sum($uniformLBP) / $totalPixels;
        $variance = 0;
        foreach ($uniformLBP as $value) {
            $variance += pow($value - $mean, 2);
        }
        $variance = $variance / $totalPixels;
        $stdDev = sqrt($variance);
        
        // Create spatial LBP map (8x8 grid)
        $gridSize = 8;
        $cellSize = $size / $gridSize;
        $spatialMap = [];
        
        for ($gy = 0; $gy < $gridSize; $gy++) {
            for ($gx = 0; $gx < $gridSize; $gx++) {
                $cellHistogram = array_fill(0, 59, 0);
                $cellCount = 0;
                
                for ($y = $gy * $cellSize; $y < ($gy + 1) * $cellSize && $y < $size - 1; $y++) {
                    for ($x = $gx * $cellSize; $x < ($gx + 1) * $cellSize && $x < $size - 1; $x++) {
                        if (isset($lbpValues[$y][$x])) {
                            $uniformValue = self::getUniformLBP($lbpValues[$y][$x]);
                            $cellHistogram[$uniformValue]++;
                            $cellCount++;
                        }
                    }
                }
                
                // Normalize cell histogram
                if ($cellCount > 0) {
                    for ($i = 0; $i < 59; $i++) {
                        $cellHistogram[$i] = $cellHistogram[$i] / $cellCount;
                    }
                }
                
                $spatialMap[] = $cellHistogram;
            }
        }
        
        // Normalize global histogram
        for ($i = 0; $i < 59; $i++) {
            $uniformHistogram[$i] = $uniformHistogram[$i] / $totalPixels;
        }
        
        imagedestroy($image);
        imagedestroy($resized);
        
        return [
            'histogram' => $uniformHistogram,
            'mean' => $mean,
            'variance' => $variance,
            'std_dev' => $stdDev,
            'spatial_map' => $spatialMap
        ];
    }
    
    /**
     * Convert LBP value to uniform LBP (reduce from 256 to 59 patterns)
     * @param int $lbp Original LBP value
     * @return int Uniform LBP value (0-58)
     */
    private static function getUniformLBP($lbp) {
        // Count bit transitions
        $transitions = 0;
        $prevBit = ($lbp >> 7) & 1;
        
        for ($i = 0; $i < 8; $i++) {
            $currentBit = ($lbp >> (7 - $i)) & 1;
            if ($currentBit !== $prevBit) {
                $transitions++;
            }
            $prevBit = $currentBit;
        }
        
        // Uniform patterns have <= 2 transitions
        if ($transitions <= 2) {
            return self::countBits($lbp);
        } else {
            return 58; // Non-uniform pattern
        }
    }
    
    /**
     * Count number of 1-bits in LBP value
     * @param int $lbp LBP value
     * @return int Number of 1-bits
     */
    private static function countBits($lbp) {
        $count = 0;
        while ($lbp) {
            $count += $lbp & 1;
            $lbp >>= 1;
        }
        return min($count, 58); // Cap at 58 for uniform patterns
    }
    
    /**
     * So sánh LBP Features sử dụng Chi-square distance
     * @param array $lbp1 LBP features thứ nhất
     * @param array $lbp2 LBP features thứ hai
     * @return float Độ tương đồng (0-100)
     */
    public static function compareLBPFeatures($lbp1, $lbp2) {
        if (!$lbp1 || !$lbp2) {
            return 0;
        }
        
        // Compare histograms using Chi-square distance
        $hist1 = $lbp1['histogram'];
        $hist2 = $lbp2['histogram'];
        
        if (count($hist1) !== count($hist2)) {
            return 0;
        }
        
        $chiSquare = 0;
        for ($i = 0; $i < count($hist1); $i++) {
            $sum = $hist1[$i] + $hist2[$i];
            if ($sum > 0) {
                $diff = $hist1[$i] - $hist2[$i];
                $chiSquare += ($diff * $diff) / $sum;
            }
        }
        
        // Convert Chi-square distance to similarity (0-100)
        // Chi-square distance ranges from 0 to infinity, normalize to 0-1
        $normalizedChiSquare = min($chiSquare / 2, 1); // Cap at 1 for practical purposes
        $histogramSimilarity = (1 - $normalizedChiSquare) * 100;
        
        // Compare statistical features
        $statFeatures = ['mean', 'variance', 'std_dev'];
        $statSimilarity = 0;
        
        foreach ($statFeatures as $feature) {
            $val1 = $lbp1[$feature];
            $val2 = $lbp2[$feature];
            $maxVal = max($val1, $val2);
            $similarity = $maxVal > 0 ? (1 - abs($val1 - $val2) / $maxVal) : 1;
            $statSimilarity += max(0, $similarity); // Ensure non-negative
        }
        $statSimilarity = ($statSimilarity / count($statFeatures)) * 100;
        
        // Compare spatial maps using average correlation
        $spatial1 = $lbp1['spatial_map'];
        $spatial2 = $lbp2['spatial_map'];
        
        if (count($spatial1) !== count($spatial2)) {
            return ($histogramSimilarity * 0.7) + ($statSimilarity * 0.3);
        }
        
        $spatialSimilarity = 0;
        $spatialCount = 0;
        
        for ($i = 0; $i < count($spatial1); $i++) {
            $map1 = $spatial1[$i];
            $map2 = $spatial2[$i];
            
            if (count($map1) === count($map2)) {
                // Calculate correlation for this spatial cell
                $mean1 = array_sum($map1) / count($map1);
                $mean2 = array_sum($map2) / count($map2);
                
                $numerator = 0;
                $sum1 = 0;
                $sum2 = 0;
                
                for ($j = 0; $j < count($map1); $j++) {
                    $diff1 = $map1[$j] - $mean1;
                    $diff2 = $map2[$j] - $mean2;
                    
                    $numerator += $diff1 * $diff2;
                    $sum1 += $diff1 * $diff1;
                    $sum2 += $diff2 * $diff2;
                }
                
                $denominator = sqrt($sum1 * $sum2);
                if ($denominator > 0) {
                    $correlation = max(0, $numerator / $denominator);
                    $spatialSimilarity += $correlation;
                    $spatialCount++;
                }
            }
        }
        
        $spatialSimilarity = $spatialCount > 0 ? ($spatialSimilarity / $spatialCount) * 100 : 0;
        
        // Combine all similarities (60% histogram, 20% stats, 20% spatial)
        return ($histogramSimilarity * 0.6) + ($statSimilarity * 0.2) + ($spatialSimilarity * 0.2);
    }
    
    /**
     * Tạo Average Hash (aHash) cho ảnh
     * @param string $imagePath Đường dẫn đến ảnh
     * @return string Hash value (64 bit)
     */
    public static function averageHash($imagePath) {
        // Tạo resource ảnh từ file
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        // Resize ảnh về 8x8 pixels
        $resized = imagecreatetruecolor(8, 8);
        $width = imagesx($image);
        $height = imagesy($image);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, 8, 8, $width, $height);
        
        // Tính giá trị trung bình
        $total = 0;
        $pixels = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgb = imagecolorat($resized, $x, $y);
                $gray = self::rgbToGray($rgb);
                $pixels[] = $gray;
                $total += $gray;
            }
        }
        $average = $total / 64;
        
        // Tạo hash binary
        $hash = '';
        foreach ($pixels as $pixel) {
            $hash .= ($pixel >= $average) ? '1' : '0';
        }
        
        // Cleanup
        imagedestroy($image);
        imagedestroy($resized);
        
        return self::binaryToHex($hash);
    }
    
    /**
     * Tạo Difference Hash (dHash) cho ảnh
     * @param string $imagePath Đường dẫn đến ảnh
     * @return string Hash value (64 bit)
     */
    public static function differenceHash($imagePath) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        // Resize ảnh về 9x8 pixels (cần thêm 1 cột để so sánh)
        $resized = imagecreatetruecolor(9, 8);
        $width = imagesx($image);
        $height = imagesy($image);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, 9, 8, $width, $height);
        
        // So sánh pixel liền kề
        $hash = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $pixel1 = self::rgbToGray(imagecolorat($resized, $x, $y));
                $pixel2 = self::rgbToGray(imagecolorat($resized, $x + 1, $y));
                $hash .= ($pixel1 < $pixel2) ? '1' : '0';
            }
        }
        
        imagedestroy($image);
        imagedestroy($resized);
        
        return self::binaryToHex($hash);
    }
    
    /**
     * Tạo Perceptual Hash (pHash) cho ảnh - Chính xác nhất
     * @param string $imagePath Đường dẫn đến ảnh
     * @return string Hash value (64 bit)
     */
    public static function perceptualHash($imagePath) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        // Resize ảnh về 32x32 pixels
        $resized = imagecreatetruecolor(32, 32);
        $width = imagesx($image);
        $height = imagesy($image);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, 32, 32, $width, $height);
        
        // Chuyển sang grayscale và tính DCT
        $pixels = [];
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $pixels[$y][$x] = self::rgbToGray(imagecolorat($resized, $x, $y));
            }
        }
        
        // Simplified DCT (chỉ lấy 8x8 top-left)
        $dct = self::simpleDCT($pixels, 8, 8);
        
        // Tính median của DCT values (bỏ DC component)
        $values = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                if ($x == 0 && $y == 0) continue; // Skip DC
                $values[] = $dct[$y][$x];
            }
        }
        sort($values);
        $median = $values[31]; // 63/2
        
        // Tạo hash
        $hash = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                if ($x == 0 && $y == 0) continue;
                $hash .= ($dct[$y][$x] > $median) ? '1' : '0';
            }
        }
        
        imagedestroy($image);
        imagedestroy($resized);
        
        return self::binaryToHex($hash);
    }
    
    /**
     * Tính khoảng cách Hamming giữa 2 hash
     * @param string $hash1 Hash thứ nhất
     * @param string $hash2 Hash thứ hai
     * @return int Số bit khác nhau
     */
    public static function hammingDistance($hash1, $hash2) {
        if (strlen($hash1) != strlen($hash2)) {
            return false;
        }
        
        $distance = 0;
        $bin1 = self::hexToBinary($hash1);
        $bin2 = self::hexToBinary($hash2);
        
        for ($i = 0; $i < strlen($bin1); $i++) {
            if ($bin1[$i] != $bin2[$i]) {
                $distance++;
            }
        }
        
        return $distance;
    }
    
    /**
     * Tính phần trăm tương đồng giữa 2 hash
     * @param string $hash1 Hash thứ nhất  
     * @param string $hash2 Hash thứ hai
     * @return float Phần trăm tương đồng (0-100)
     */
    public static function similarity($hash1, $hash2) {
        $distance = self::hammingDistance($hash1, $hash2);
        if ($distance === false) return 0;
        
        $maxBits = strlen(self::hexToBinary($hash1));
        return (($maxBits - $distance) / $maxBits) * 100;
    }
    
    // Helper methods
    
    /**
     * Tạo image resource từ file
     * @param string $imagePath Path to image file
     * @return resource|GdImage|false Image resource hoặc false nếu lỗi
     */
    private static function createImageFromFile($imagePath) {
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) return false;
        
        switch ($imageInfo[2]) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($imagePath);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($imagePath);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($imagePath);
            case IMAGETYPE_WEBP:
                return imagecreatefromwebp($imagePath);
            default:
                return false;
        }
    }
    
    /**
     * Chuyển RGB sang Grayscale
     */
    private static function rgbToGray($rgb) {
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
        return intval(0.299 * $r + 0.587 * $g + 0.114 * $b);
    }
    
    /**
     * Convert RGB to HSV
     * @param int $r Red (0-255)
     * @param int $g Green (0-255)
     * @param int $b Blue (0-255)
     * @return array HSV values [h: 0-360, s: 0-100, v: 0-100]
     */
    private static function rgbToHsv($r, $g, $b) {
        $r = $r / 255.0;
        $g = $g / 255.0;
        $b = $b / 255.0;
        
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;
        
        // Hue calculation
        if ($delta == 0) {
            $h = 0;
        } elseif ($max == $r) {
            $h = 60 * ((($g - $b) / $delta) % 6);
        } elseif ($max == $g) {
            $h = 60 * (($b - $r) / $delta + 2);
        } else {
            $h = 60 * (($r - $g) / $delta + 4);
        }
        
        if ($h < 0) $h += 360;
        
        // Saturation calculation
        $s = ($max == 0) ? 0 : ($delta / $max) * 100;
        
        // Value calculation
        $v = $max * 100;
        
        return [
            'h' => $h,
            's' => $s,
            'v' => $v
        ];
    }
    
    /**
     * Normalize image brightness and contrast
     * @param resource|GdImage $image GD image resource
     * @return resource|GdImage Normalized image
     */
    private static function normalizeImage($image) {
        if (!self::isValidGdImage($image)) {
            return $image; // Return as-is if invalid
        }
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Calculate current brightness and contrast
        $totalBrightness = 0;
        $pixelCount = $width * $height;
        
        for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $gray = self::rgbToGray($rgb);
                $totalBrightness += $gray;
            }
        }
        
        $avgBrightness = $totalBrightness / $pixelCount;
        $targetBrightness = 128; // Target middle brightness
        
        // Apply brightness adjustment if needed
        if (abs($avgBrightness - $targetBrightness) > 20) {
            $adjustment = $targetBrightness - $avgBrightness;
            imagefilter($image, IMG_FILTER_BRIGHTNESS, $adjustment);
        }
        
        // Apply slight contrast enhancement
        imagefilter($image, IMG_FILTER_CONTRAST, -10);
        
        return $image;
    }
    
    /**
     * Apply Gaussian blur to reduce noise
     * @param array $gray 2D grayscale array
     * @param int $size Image size
     * @return array Blurred grayscale array
     */
    private static function applyGaussianBlur($gray, $size) {
        // 3x3 Gaussian kernel
        $kernel = [
            [1, 2, 1],
            [2, 4, 2],
            [1, 2, 1]
        ];
        $kernelSum = 16;
        
        $blurred = [];
        
        for ($y = 1; $y < $size - 1; $y++) {
            for ($x = 1; $x < $size - 1; $x++) {
                $sum = 0;
                
                for ($ky = -1; $ky <= 1; $ky++) {
                    for ($kx = -1; $kx <= 1; $kx++) {
                        $sum += $gray[$y + $ky][$x + $kx] * $kernel[$ky + 1][$kx + 1];
                    }
                }
                
                $blurred[$y][$x] = $sum / $kernelSum;
            }
        }
        
        // Fill borders with original values
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (!isset($blurred[$y][$x])) {
                    $blurred[$y][$x] = $gray[$y][$x];
                }
            }
        }
        
        return $blurred;
    }
    
    /**
     * Apply non-maximum suppression for edge thinning
     * @param array $edges Edge magnitudes
     * @param array $directions Edge directions
     * @param int $size Image size
     * @return array Suppressed edges
     */
    private static function applyNonMaxSuppression($edges, $directions, $size) {
        $suppressed = [];
        
        for ($y = 1; $y < $size - 1; $y++) {
            for ($x = 1; $x < $size - 1; $x++) {
                if (!isset($edges[$y][$x])) {
                    $suppressed[$y][$x] = 0;
                    continue;
                }
                
                $magnitude = $edges[$y][$x];
                $direction = $directions[$y][$x];
                
                // Convert angle to 0-180 degrees
                $angle = rad2deg($direction);
                if ($angle < 0) $angle += 180;
                
                // Determine direction (0, 45, 90, 135 degrees)
                if ($angle < 22.5 || $angle >= 157.5) {
                    // Horizontal edge (0 degrees)
                    $neighbor1 = isset($edges[$y][$x-1]) ? $edges[$y][$x-1] : 0;
                    $neighbor2 = isset($edges[$y][$x+1]) ? $edges[$y][$x+1] : 0;
                } elseif ($angle >= 22.5 && $angle < 67.5) {
                    // Diagonal edge (45 degrees)
                    $neighbor1 = isset($edges[$y-1][$x+1]) ? $edges[$y-1][$x+1] : 0;
                    $neighbor2 = isset($edges[$y+1][$x-1]) ? $edges[$y+1][$x-1] : 0;
                } elseif ($angle >= 67.5 && $angle < 112.5) {
                    // Vertical edge (90 degrees)
                    $neighbor1 = isset($edges[$y-1][$x]) ? $edges[$y-1][$x] : 0;
                    $neighbor2 = isset($edges[$y+1][$x]) ? $edges[$y+1][$x] : 0;
        } else {
                    // Diagonal edge (135 degrees)
                    $neighbor1 = isset($edges[$y-1][$x-1]) ? $edges[$y-1][$x-1] : 0;
                    $neighbor2 = isset($edges[$y+1][$x+1]) ? $edges[$y+1][$x+1] : 0;
                }
                
                // Keep edge if it's local maximum
                if ($magnitude >= $neighbor1 && $magnitude >= $neighbor2) {
                    $suppressed[$y][$x] = $magnitude;
                } else {
                    $suppressed[$y][$x] = 0;
                }
            }
        }
        
        return $suppressed;
    }
    
    /**
     * Chuyển binary string sang hex
     */
    private static function binaryToHex($binary) {
        $hex = '';
        for ($i = 0; $i < strlen($binary); $i += 4) {
            $chunk = substr($binary, $i, 4);
            $hex .= dechex(bindec($chunk));
        }
        return $hex;
    }
    
    /**
     * Chuyển hex sang binary string
     */
    private static function hexToBinary($hex) {
        $binary = '';
        for ($i = 0; $i < strlen($hex); $i++) {
            $binary .= str_pad(decbin(hexdec($hex[$i])), 4, '0', STR_PAD_LEFT);
        }
        return $binary;
    }
    
    /**
     * Simplified DCT transformation
     */
    private static function simpleDCT($pixels, $width, $height) {
        $dct = [];
        
        for ($u = 0; $u < $height; $u++) {
            for ($v = 0; $v < $width; $v++) {
                $sum = 0;
                for ($x = 0; $x < $width; $x++) {
                    for ($y = 0; $y < $height; $y++) {
                        $sum += $pixels[$y][$x] * 
                               cos((2 * $x + 1) * $u * M_PI / (2 * $width)) *
                               cos((2 * $y + 1) * $v * M_PI / (2 * $height));
                    }
                }
                
                $cu = ($u == 0) ? 1 / sqrt(2) : 1;
                $cv = ($v == 0) ? 1 / sqrt(2) : 1;
                
                $dct[$u][$v] = 0.25 * $cu * $cv * $sum;
            }
        }
        
        return $dct;
    }
    
    /**
     * Lưu hash vào database
     * @param int $productId ID sản phẩm
     * @param string $imagePath Đường dẫn ảnh
     * @param string $hashValue Hash value
     * @param string $hashType Loại hash (ahash, dhash, phash)
     * @return bool Success
     */
    public static function saveHashToDatabase($productId, $imagePath, $hashValue, $hashType = 'phash') {
        global $pdo;
        
        try {
            // Kiểm tra xem hash đã tồn tại chưa
            $stmt = $pdo->prepare("SELECT id FROM product_image_hashes WHERE product_id = ? AND image_path = ? AND hash_type = ?");
            $stmt->execute([$productId, $imagePath, $hashType]);
            
            if ($stmt->fetch()) {
                // Update existing hash
                $stmt = $pdo->prepare("UPDATE product_image_hashes SET hash_value = ?, updated_at = NOW() WHERE product_id = ? AND image_path = ? AND hash_type = ?");
                return $stmt->execute([$hashValue, $productId, $imagePath, $hashType]);
            } else {
                // Insert new hash
                $stmt = $pdo->prepare("INSERT INTO product_image_hashes (product_id, image_path, hash_value, hash_type) VALUES (?, ?, ?, ?)");
                return $stmt->execute([$productId, $imagePath, $hashValue, $hashType]);
            }
        } catch (PDOException $e) {
            error_log("Error saving hash to database: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Tìm sản phẩm tương đồng dựa trên hash (legacy method - kept for compatibility)
     * @param string $searchHash Hash của ảnh tìm kiếm
     * @param int $maxDistance Khoảng cách tối đa cho phép
     * @param int $limit Số kết quả tối đa
     * @return array Danh sách sản phẩm tương đồng
     */
    public static function findSimilarProducts($searchHash, $maxDistance = 10, $limit = 20) {
        global $pdo;
        
        try {
            // Lấy tất cả hash từ database
            $stmt = $pdo->prepare("
                SELECT h.*, p.id, p.title, p.slug, p.image, p.is_hot, p.is_new 
                FROM product_image_hashes h 
                JOIN products p ON h.product_id = p.id 
                WHERE h.hash_type = 'phash'
                ORDER BY h.product_id
            ");
            $stmt->execute();
            $hashes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $results = [];
            
            foreach ($hashes as $hash) {
                $distance = self::hammingDistance($searchHash, $hash['hash_value']);
                
                if ($distance <= $maxDistance) {
                    $similarity = self::similarity($searchHash, $hash['hash_value']);
                    
                    $results[] = [
                        'product_id' => $hash['product_id'],
                        'title' => $hash['title'],
                        'slug' => $hash['slug'],
                        'image' => $hash['image'],
                        'is_hot' => $hash['is_hot'],
                        'is_new' => $hash['is_new'],
                        'distance' => $distance,
                        'similarity' => round($similarity, 2),
                        'method' => 'phash'
                    ];
                }
            }
            
            // Sắp xếp theo độ tương đồng cao nhất
            usort($results, function($a, $b) {
                return $a['distance'] - $b['distance'];
            });
            
            return array_slice($results, 0, $limit);
            
        } catch (PDOException $e) {
            error_log("Error finding similar products: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Tìm sản phẩm tương đồng sử dụng Hybrid approach (Color + Edge + LBP + pHash)
     * @param string $imagePath Đường dẫn ảnh tìm kiếm
     * @param int $limit Số kết quả tối đa
     * @param array $weights Trọng số cho từng phương pháp (color, edge, lbp, hash)
     * @param int $offset Offset cho pagination
     * @return array Danh sách sản phẩm tương đồng với điểm số kết hợp
     */
    public static function findSimilarProductsHybrid($imagePath, $limit = 20, $weights = null, $offset = 0) {
        global $pdo;
        
        try {
            // Tạo features cho ảnh tìm kiếm với improved algorithms
            $searchColor = self::colorHistogram($imagePath); // Keep RGB for compatibility
            $searchColorHSV = self::colorHistogramHSV($imagePath); // Add HSV for better accuracy
            $searchEdge = self::edgeFeatures($imagePath);
            $searchLBP = self::lbpFeatures($imagePath);
            $searchTemplate = self::templateFeatures($imagePath); // Add Template for edited images
            $searchOCR = self::ocrFeatures($imagePath); // Add OCR for text recognition
            $searchHash = self::perceptualHash($imagePath);
            
            if (!$searchColor || !$searchColorHSV || !$searchEdge || !$searchLBP || !$searchTemplate || !$searchOCR || !$searchHash) {
                return [];
            }
            
            // Lấy tất cả features từ database (including HSV, Template, and OCR if available)
            $stmt = $pdo->prepare("
                SELECT 
                    p.id, p.title, p.slug, p.image, p.is_hot, p.is_new,
                    pf.color_histogram, pf.hsv_color_histogram, pf.edge_features, pf.lbp_features, pf.template_features, pf.ocr_features,
                    ph.hash_value
                FROM products p
                LEFT JOIN product_features pf ON p.id = pf.product_id
                LEFT JOIN product_image_hashes ph ON p.id = ph.product_id AND ph.hash_type = 'phash'
                WHERE p.image IS NOT NULL AND p.image != ''
                ORDER BY p.id
            ");
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $results = [];
            
            foreach ($products as $product) {
                $scores = [
                    'template' => 0,
                    'color' => 0,
                    'edge' => 0,
                    'lbp' => 0,
                    'hash' => 0,
                    'final' => 0
                ];
                
                // Template comparison - Best for edited images with similar center content
                if ($product['template_features']) {
                    $productTemplate = json_decode($product['template_features'], true);
                    if ($productTemplate) {
                        $scores['template'] = self::compareTemplateFeatures($searchTemplate, $productTemplate);
                    }
                }
                
                // Color histogram comparison - Use both RGB and HSV for better accuracy
                if ($product['color_histogram']) {
                    $productColor = json_decode($product['color_histogram'], true);
                    if ($productColor) {
                        $rgbScore = self::compareColorHistogram($searchColor, $productColor);
                        
                        // Use stored HSV data if available
                        $hsvScore = 0;
                        if ($product['hsv_color_histogram']) {
                            $productColorHSV = json_decode($product['hsv_color_histogram'], true);
                            if ($productColorHSV) {
                                $hsvScore = self::compareColorHistogramHSV($searchColorHSV, $productColorHSV);
                            }
                        }
                        
                        // Fallback: use RGB score but with slight penalty if no HSV data
                        if ($hsvScore === 0) {
                            $hsvScore = $rgbScore * 0.9;
                        }
                        
                        // Combine RGB and HSV scores (60% HSV, 40% RGB)
                        $scores['color'] = ($hsvScore * 0.6) + ($rgbScore * 0.4);
                    }
                }
                
                // Edge features comparison
                if ($product['edge_features']) {
                    $productEdge = json_decode($product['edge_features'], true);
                    if ($productEdge) {
                        $scores['edge'] = self::compareEdgeFeatures($searchEdge, $productEdge);
                    }
                }
                
                // LBP features comparison
                if ($product['lbp_features']) {
                    $productLBP = json_decode($product['lbp_features'], true);
                    if ($productLBP) {
                        $scores['lbp'] = self::compareLBPFeatures($searchLBP, $productLBP);
                    }
                }
                
                // OCR comparison
                if ($product['ocr_features']) {
                    $productOCR = json_decode($product['ocr_features'], true);
                    if ($productOCR) {
                        $scores['ocr'] = self::compareOCRFeatures($searchOCR, $productOCR);
                    }
                }
                
                // pHash comparison
                if ($product['hash_value']) {
                    $hashSimilarity = self::similarity($searchHash, $product['hash_value']);
                    $scores['hash'] = $hashSimilarity;
                }
                
                // Calculate weighted final score with dynamic weights
                if ($weights && is_array($weights)) {
                    // Use provided weights (already normalized to sum to 100)
                    $scores['final'] = (
                        $scores['template'] * ($weights['template'] / 100) +
                        $scores['color'] * ($weights['color'] / 100) +
                        $scores['edge'] * ($weights['edge'] / 100) +
                        $scores['lbp'] * ($weights['lbp'] / 100) +
                        $scores['ocr'] * ($weights['ocr'] / 100) +
                        $scores['hash'] * ($weights['hash'] / 100)
                    );
                } else {
        // Optimized weights: Template 50%, Color 35%, OCR 5%, Edge 4%, LBP 5%, Hash 1%
        // Best for edited images with high template and color priority
        $scores['final'] = (
            $scores['template'] * 0.50 +
            $scores['color'] * 0.35 +
            $scores['ocr'] * 0.05 +
            $scores['edge'] * 0.04 +
            $scores['lbp'] * 0.05 +
            $scores['hash'] * 0.01
        );
                }
                
                // Only include products with reasonable similarity
                if ($scores['final'] > 15) { // Minimum 15% similarity (reduced for better detection)
                    $results[] = [
                        'product_id' => $product['id'],
                        'title' => $product['title'],
                        'slug' => $product['slug'],
                        'image' => $product['image'],
                        'is_hot' => $product['is_hot'],
                        'is_new' => $product['is_new'],
                        'similarity' => round($scores['final'], 2),
                        'template_score' => round($scores['template'], 2),
                        'color_score' => round($scores['color'], 2),
                        'edge_score' => round($scores['edge'], 2),
                        'lbp_score' => round($scores['lbp'], 2),
                        'ocr_score' => round($scores['ocr'], 2),
                        'hash_score' => round($scores['hash'], 2),
                        'method' => 'hybrid'
                    ];
                }
            }
            
            // Sort by final similarity score (highest first)
            usort($results, function($a, $b) {
                return $b['similarity'] <=> $a['similarity'];
            });
            
            // Apply pagination
            $paginatedResults = array_slice($results, $offset, $limit);
            
            // Return with pagination info
            return [
                'results' => $paginatedResults,
                'total' => count($results),
                'page' => $offset > 0 ? floor($offset / $limit) + 1 : 1,
                'limit' => $limit,
                'total_pages' => ceil(count($results) / $limit)
            ];
            
        } catch (Exception $e) {
            error_log("Error in hybrid search: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Lưu Color Histogram, Edge Features và LBP Features vào database
     * @param int $productId ID sản phẩm
     * @param string $imagePath Đường dẫn ảnh
     * @return bool Success
     */
    public static function saveFeaturesToDatabase($productId, $imagePath) {
        global $pdo;
        
        try {
            // Generate features with improved algorithms
            $colorHist = self::colorHistogram($imagePath);
            $colorHistHSV = self::colorHistogramHSV($imagePath); // Generate HSV for better accuracy
            $edgeFeatures = self::edgeFeatures($imagePath);
            $lbpFeatures = self::lbpFeatures($imagePath);
            $ocrFeatures = self::ocrFeatures($imagePath); // Generate OCR features
            
            if (!$colorHist || !$edgeFeatures || !$lbpFeatures || !$ocrFeatures) {
                return false;
            }
            
            // Check if features already exist
            $stmt = $pdo->prepare("SELECT id FROM product_features WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            // Check if HSV column exists
            $stmt = $pdo->query("SHOW COLUMNS FROM product_features LIKE 'hsv_color_histogram'");
            $hasHSVColumn = $stmt->rowCount() > 0;
            
            if ($stmt->fetch()) {
                // Update existing features
                if ($hasHSVColumn) {
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                        SET color_histogram = ?, hsv_color_histogram = ?, edge_features = ?, lbp_features = ?, ocr_features = ?, updated_at = NOW() 
                    WHERE product_id = ?
                ");
                return $stmt->execute([
                    json_encode($colorHist),
                        json_encode($colorHistHSV),
                    json_encode($edgeFeatures),
                    json_encode($lbpFeatures),
                        json_encode($ocrFeatures),
                    $productId
                ]);
                } else {
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                    SET color_histogram = ?, edge_features = ?, lbp_features = ?, ocr_features = ?, updated_at = NOW() 
                    WHERE product_id = ?
                ");
                return $stmt->execute([
                    json_encode($colorHist),
                    json_encode($edgeFeatures),
                    json_encode($lbpFeatures),
                    json_encode($ocrFeatures),
                    $productId
                ]);
                }
            } else {
                // Insert new features
                if ($hasHSVColumn) {
                $stmt = $pdo->prepare("
                        INSERT INTO product_features (product_id, color_histogram, hsv_color_histogram, edge_features, lbp_features, ocr_features) 
                        VALUES (?, ?, ?, ?, ?, ?)
                ");
                return $stmt->execute([
                    $productId,
                    json_encode($colorHist),
                        json_encode($colorHistHSV),
                    json_encode($edgeFeatures),
                        json_encode($lbpFeatures),
                        json_encode($ocrFeatures)
                    ]);
                } else {
                $stmt = $pdo->prepare("
                    INSERT INTO product_features (product_id, color_histogram, edge_features, lbp_features, ocr_features) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                return $stmt->execute([
                    $productId,
                    json_encode($colorHist),
                    json_encode($edgeFeatures),
                    json_encode($lbpFeatures),
                    json_encode($ocrFeatures)
                ]);
                }
            }
        } catch (PDOException $e) {
            error_log("Error saving features to database: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Save Template Features to database
     * @param int $productId ID sản phẩm
     * @param array $templateFeatures Template features data
     * @return bool Success
     */
    public static function saveTemplateFeaturesToDatabase($productId, $templateFeatures) {
        global $pdo;
        
        try {
            // Check if template features already exist
            $stmt = $pdo->prepare("SELECT id FROM product_features WHERE product_id = ?");
            $stmt->execute([$productId]);
            
            if ($stmt->fetch()) {
                // Update existing features
                $stmt = $pdo->prepare("
                    UPDATE product_features 
                    SET template_features = ?, updated_at = NOW() 
                    WHERE product_id = ?
                ");
                return $stmt->execute([json_encode($templateFeatures), $productId]);
            } else {
                // Insert new features (template only)
                $stmt = $pdo->prepare("
                    INSERT INTO product_features (product_id, template_features) 
                    VALUES (?, ?)
                ");
                return $stmt->execute([$productId, json_encode($templateFeatures)]);
            }
        } catch (PDOException $e) {
            error_log("Error saving template features to database: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Template Matching - Extract template features from image
     * Focuses on center region and key content areas
     */
    public static function templateFeatures($imagePath, $gridSize = 5) {
        $image = self::createImageFromFile($imagePath);
        if (!$image || !self::isValidGdImage($image)) return false;
        
        $image = self::normalizeImage($image);
        $width = imagesx($image);
        $height = imagesy($image);
        
        if ($width < 100 || $height < 100) return false;
        
        // Create grid for template analysis
        $cellWidth = intval($width / $gridSize);
        $cellHeight = intval($height / $gridSize);
        
        $templates = [];
        $weights = [];
        
        // Calculate weights for each cell (center cells have higher weight)
        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                $distanceFromCenter = sqrt(pow($x - $gridSize/2, 2) + pow($y - $gridSize/2, 2));
                $maxDistance = sqrt(pow($gridSize/2, 2) + pow($gridSize/2, 2));
                $weights[$y][$x] = 1 - ($distanceFromCenter / $maxDistance) * 0.7; // Center gets 1.0, edges get 0.3
            }
        }
        
        // Extract template features for each cell
        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                $startX = $x * $cellWidth;
                $startY = $y * $cellHeight;
                $endX = min($startX + $cellWidth, $width);
                $endY = min($startY + $cellHeight, $height);
                
                // Extract cell image
                $cell = imagecreatetruecolor($endX - $startX, $endY - $startY);
                imagecopy($cell, $image, 0, 0, $startX, $startY, $endX - $startX, $endY - $startY);
                
                // Get cell features
                $cellFeatures = self::getCellFeatures($cell);
                $templates[$y][$x] = $cellFeatures;
                
                imagedestroy($cell);
            }
        }
        
        imagedestroy($image);
        
        return [
            'templates' => $templates,
            'weights' => $weights,
            'grid_size' => $gridSize,
            'cell_size' => [$cellWidth, $cellHeight],
            'image_size' => [$width, $height]
        ];
    }
    
    /**
     * Get features for a single cell
     */
    private static function getCellFeatures($cell) {
        $width = imagesx($cell);
        $height = imagesy($cell);
        
        // Convert to grayscale
        $gray = imagecreatetruecolor($width, $height);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($cell, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $grayValue = intval(0.299 * $r + 0.587 * $g + 0.114 * $b);
                imagesetpixel($gray, $x, $y, imagecolorallocate($gray, $grayValue, $grayValue, $grayValue));
            }
        }
        
        // Calculate basic features
        $features = [];
        
        // Mean brightness
        $totalBrightness = 0;
        $pixelCount = 0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gray, $x, $y);
                $brightness = $rgb & 0xFF;
                $totalBrightness += $brightness;
                $pixelCount++;
            }
        }
        $features['mean_brightness'] = $pixelCount > 0 ? $totalBrightness / $pixelCount : 0;
        
        // Standard deviation
        $variance = 0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($gray, $x, $y);
                $brightness = $rgb & 0xFF;
                $variance += pow($brightness - $features['mean_brightness'], 2);
            }
        }
        $features['std_deviation'] = $pixelCount > 0 ? sqrt($variance / $pixelCount) : 0;
        
        // Edge density (simple edge detection)
        $edgeCount = 0;
        for ($y = 1; $y < $height - 1; $y++) {
            for ($x = 1; $x < $width - 1; $x++) {
                $center = imagecolorat($gray, $x, $y) & 0xFF;
                $left = imagecolorat($gray, $x - 1, $y) & 0xFF;
                $right = imagecolorat($gray, $x + 1, $y) & 0xFF;
                $top = imagecolorat($gray, $x, $y - 1) & 0xFF;
                $bottom = imagecolorat($gray, $x, $y + 1) & 0xFF;
                
                $gradient = abs($right - $left) + abs($bottom - $top);
                if ($gradient > 30) { // Threshold for edge
                    $edgeCount++;
                }
            }
        }
        $features['edge_density'] = $pixelCount > 0 ? $edgeCount / $pixelCount : 0;
        
        // Color distribution (RGB)
        $colorFeatures = [0, 0, 0]; // R, G, B
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($cell, $x, $y);
                $colorFeatures[0] += ($rgb >> 16) & 0xFF;
                $colorFeatures[1] += ($rgb >> 8) & 0xFF;
                $colorFeatures[2] += $rgb & 0xFF;
            }
        }
        if ($pixelCount > 0) {
            $colorFeatures[0] /= $pixelCount;
            $colorFeatures[1] /= $pixelCount;
            $colorFeatures[2] /= $pixelCount;
        }
        $features['color_rgb'] = $colorFeatures;
        
        imagedestroy($gray);
        
        return $features;
    }
    
    /**
     * Compare template features between two images
     */
    public static function compareTemplateFeatures($template1, $template2) {
        if (!$template1 || !$template2) return 0;
        
        $gridSize = $template1['grid_size'];
        $totalSimilarity = 0;
        $totalWeight = 0;
        
        for ($y = 0; $y < $gridSize; $y++) {
            for ($x = 0; $x < $gridSize; $x++) {
                if (!isset($template1['templates'][$y][$x]) || !isset($template2['templates'][$y][$x])) {
                    continue;
                }
                
                $cell1 = $template1['templates'][$y][$x];
                $cell2 = $template2['templates'][$y][$x];
                $weight = $template1['weights'][$y][$x];
                
                // Calculate cell similarity
                $cellSimilarity = self::calculateCellSimilarity($cell1, $cell2);
                $totalSimilarity += $cellSimilarity * $weight;
                $totalWeight += $weight;
            }
        }
        
        return $totalWeight > 0 ? ($totalSimilarity / $totalWeight) * 100 : 0;
    }
    
    /**
     * Calculate similarity between two cell features
     */
    private static function calculateCellSimilarity($cell1, $cell2) {
        $similarities = [];
        
        // Brightness similarity
        $brightnessDiff = abs($cell1['mean_brightness'] - $cell2['mean_brightness']);
        $similarities['brightness'] = max(0, 1 - ($brightnessDiff / 255));
        
        // Standard deviation similarity
        $stdDiff = abs($cell1['std_deviation'] - $cell2['std_deviation']);
        $similarities['std_dev'] = max(0, 1 - ($stdDiff / 128));
        
        // Edge density similarity
        $edgeDiff = abs($cell1['edge_density'] - $cell2['edge_density']);
        $similarities['edge'] = max(0, 1 - ($edgeDiff / 0.5));
        
        // Color similarity
        $colorDiff = 0;
        for ($i = 0; $i < 3; $i++) {
            $colorDiff += abs($cell1['color_rgb'][$i] - $cell2['color_rgb'][$i]);
        }
        $colorDiff /= 3;
        $similarities['color'] = max(0, 1 - ($colorDiff / 255));
        
        // Weighted average of similarities
        return ($similarities['brightness'] * 0.3 + 
                $similarities['std_dev'] * 0.2 + 
                $similarities['edge'] * 0.3 + 
                $similarities['color'] * 0.2);
    }
}
?>
