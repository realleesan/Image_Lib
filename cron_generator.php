<?php
/**
 * Cron Job Wrapper for Image Feature Generators
 * Chạy các generator tự động qua cronjob
 * 
 * Usage: php cron_generator.php [generator_name] [start_id]
 * Example: php cron_generator.php all_features 1
 */

set_time_limit(0);
ini_set('memory_limit', '1024M');

// Prevent web access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from command line for security reasons.');
}

// Available generators
$generators = [
    'all_features' => 'generate_all_features.php',
    'hybrid' => 'generate_hybrid_features.php', 
    'lbp' => 'generate_lbp_features.php',
    'hashes' => 'generate_product_hashes.php',
    'template' => 'generate_template_features.php',
    'ocr' => 'generate_ocr_features.php'
];

// Parse command line arguments
$generator = isset($argv[1]) ? $argv[1] : 'all_features';
$startId = isset($argv[2]) ? max(1, (int)$argv[2]) : 1;
$batchSize = 500; // Fixed batch size

// Validate generator
if (!isset($generators[$generator])) {
    echo "❌ Invalid generator: $generator\n";
    echo "Available generators: " . implode(', ', array_keys($generators)) . "\n";
    exit(1);
}

$generatorFile = $generators[$generator];

// Check if generator file exists
if (!file_exists($generatorFile)) {
    echo "❌ Generator file not found: $generatorFile\n";
    exit(1);
}

// Log function
function cronLog($message, $isError = false) {
    $timestamp = date('Y-m-d H:i:s');
    $level = $isError ? 'ERROR' : 'INFO';
    $logMessage = "[$timestamp] [$level] $message\n";
    
    echo $logMessage;
    
    // Also log to file
    $logFile = 'logs/cron_generator.log';
    if (!is_dir('logs')) {
        mkdir('logs', 0755, true);
    }
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

cronLog("Starting cron generator: $generator from ID: $startId");

try {
    // Set up environment for generator
    $_GET['start_id'] = $startId;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    
    // Capture output
    ob_start();
    
    // Include and run the generator
    include $generatorFile;
    
    // Get output
    $output = ob_get_clean();
    
    // Parse output to check if completed or needs continuation
    $needsContinuation = false;
    $nextStartId = $startId;
    
    // Look for continuation indicators in output
    if (strpos($output, 'Auto-continuing to next batch') !== false) {
        $needsContinuation = true;
        
        // Extract next start ID from output
        if (preg_match('/starting from ID: (\d+)/', $output, $matches)) {
            $nextStartId = (int)$matches[1];
        } else {
            $nextStartId = $startId + $batchSize;
        }
    }
    
    // Check for completion
    $isCompleted = strpos($output, 'ALL') !== false && 
                   (strpos($output, 'PROCESSING COMPLETED') !== false || 
                    strpos($output, 'COMPLETED!') !== false);
    
    // Log key information from output
    $lines = explode("\n", $output);
    foreach ($lines as $line) {
        $line = strip_tags(trim($line));
        if (empty($line)) continue;
        
        // Log important lines
        if (strpos($line, 'Batch processed:') !== false ||
            strpos($line, 'Batch errors:') !== false ||
            strpos($line, 'Total remaining products:') !== false ||
            strpos($line, 'COMPLETED') !== false ||
            strpos($line, 'ERROR') !== false) {
            cronLog($line, strpos($line, 'ERROR') !== false);
        }
    }
    
    if ($isCompleted) {
        cronLog("✅ Generator $generator completed successfully!");
        exit(0);
    } elseif ($needsContinuation) {
        cronLog("🔄 Generator $generator needs continuation from ID: $nextStartId");
        
        // Schedule next batch (if running via cron)
        if (getenv('CRON_MODE') === 'true') {
            cronLog("Scheduling next batch automatically...");
            
            // Wait a bit to prevent server overload
            sleep(5);
            
            // Recursively call next batch
            $cmd = "php " . __FILE__ . " $generator $nextStartId";
            cronLog("Executing: $cmd");
            
            $result = shell_exec($cmd . " 2>&1");
            cronLog("Next batch result: " . trim($result));
        } else {
            cronLog("Manual mode - next batch command: php " . __FILE__ . " $generator $nextStartId");
        }
        
        exit(0);
    } else {
        cronLog("⚠️ Generator $generator finished batch but status unclear");
        exit(0);
    }
    
} catch (Exception $e) {
    cronLog("❌ Fatal error in generator $generator: " . $e->getMessage(), true);
    exit(1);
} catch (Error $e) {
    cronLog("❌ Fatal error in generator $generator: " . $e->getMessage(), true);
    exit(1);
}

?>