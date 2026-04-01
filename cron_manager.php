<?php
/**
 * Cron Job Manager for Image Feature Generators
 * Quản lý và theo dõi các cronjob generator
 */

// Prevent web access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from command line.');
}

class CronManager {
    private $generators = [
        'all_features' => 'All Features (pHash + Color + Edge + LBP)',
        'hybrid' => 'Hybrid Features (Color + Edge)',
        'lbp' => 'LBP Features',
        'hashes' => 'Product Hashes (pHash)',
        'template' => 'Template Features',
        'ocr' => 'OCR Features'
    ];
    
    private $logFile = 'logs/cron_manager.log';
    
    public function __construct() {
        if (!is_dir('logs')) {
            mkdir('logs', 0755, true);
        }
    }
    
    private function log($message, $isError = false) {
        $timestamp = date('Y-m-d H:i:s');
        $level = $isError ? 'ERROR' : 'INFO';
        $logMessage = "[$timestamp] [$level] $message\n";
        
        echo $logMessage;
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    public function showHelp() {
        echo "\n🔧 Cron Job Manager for Image Feature Generators\n";
        echo str_repeat("=", 60) . "\n\n";
        
        echo "Usage: php cron_manager.php [command] [options]\n\n";
        
        echo "Commands:\n";
        echo "  status                 - Show status of all generators\n";
        echo "  run [generator]        - Run specific generator\n";
        echo "  run-all               - Run all generators sequentially\n";
        echo "  check-progress        - Check progress of running jobs\n";
        echo "  setup-cron            - Show crontab setup examples\n";
        echo "  clean-logs            - Clean old log files\n\n";
        
        echo "Available generators:\n";
        foreach ($this->generators as $key => $name) {
            echo "  $key - $name\n";
        }
        echo "\n";
        
        echo "Examples:\n";
        echo "  php cron_manager.php run all_features\n";
        echo "  php cron_manager.php run-all\n";
        echo "  php cron_manager.php status\n\n";
    }
    
    public function showStatus() {
        $this->log("Checking status of all generators...");
        
        require_once 'includes/config.php';
        
        echo "\n📊 Generator Status Report\n";
        echo str_repeat("=", 60) . "\n\n";
        
        try {
            // Check products with images
            $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE image IS NOT NULL AND image != ''");
            $totalProducts = $stmt->fetchColumn();
            echo "Total products with images: $totalProducts\n\n";
            
            // Check each generator status
            foreach ($this->generators as $key => $name) {
                echo "🔍 $name:\n";
                
                switch ($key) {
                    case 'all_features':
                    case 'hybrid':
                        $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE color_histogram IS NOT NULL AND edge_features IS NOT NULL");
                        $completed = $stmt->fetchColumn();
                        break;
                        
                    case 'lbp':
                        $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE lbp_features IS NOT NULL AND lbp_features != ''");
                        $completed = $stmt->fetchColumn();
                        break;
                        
                    case 'hashes':
                        $stmt = $pdo->query("SELECT COUNT(DISTINCT product_id) FROM product_image_hashes WHERE hash_type = 'phash'");
                        $completed = $stmt->fetchColumn();
                        break;
                        
                    case 'template':
                        $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE template_features IS NOT NULL AND template_features != ''");
                        $completed = $stmt->fetchColumn();
                        break;
                        
                    case 'ocr':
                        $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE ocr_features IS NOT NULL AND ocr_features != ''");
                        $completed = $stmt->fetchColumn();
                        break;
                        
                    default:
                        $completed = 0;
                }
                
                $percentage = $totalProducts > 0 ? round(($completed / $totalProducts) * 100, 1) : 0;
                $remaining = $totalProducts - $completed;
                
                echo "  ✅ Completed: $completed/$totalProducts ($percentage%)\n";
                echo "  ⏳ Remaining: $remaining\n";
                
                if ($percentage >= 100) {
                    echo "  🎉 Status: COMPLETED\n";
                } elseif ($percentage >= 50) {
                    echo "  🔄 Status: IN PROGRESS\n";
                } else {
                    echo "  ⚠️  Status: NEEDS PROCESSING\n";
                }
                echo "\n";
            }
            
        } catch (Exception $e) {
            $this->log("Error checking status: " . $e->getMessage(), true);
        }
    }
    
    public function runGenerator($generator, $startId = 1) {
        if (!isset($this->generators[$generator])) {
            $this->log("Invalid generator: $generator", true);
            return false;
        }
        
        $this->log("Starting generator: $generator from ID: $startId");
        
        $cmd = "php cron_generator.php $generator $startId";
        $this->log("Executing: $cmd");
        
        $output = shell_exec($cmd . " 2>&1");
        $this->log("Generator output: " . trim($output));
        
        return true;
    }
    
    public function runAllGenerators() {
        $this->log("Starting all generators sequentially...");
        
        $sequence = ['hashes', 'hybrid', 'lbp', 'template', 'ocr'];
        
        foreach ($sequence as $generator) {
            $this->log("Running generator: $generator");
            $this->runGenerator($generator);
            
            // Wait between generators to prevent server overload
            sleep(10);
        }
        
        $this->log("All generators completed!");
    }
    
    public function setupCron() {
        echo "\n⏰ Crontab Setup Examples\n";
        echo str_repeat("=", 60) . "\n\n";
        
        echo "Add these lines to your crontab (crontab -e):\n\n";
        
        echo "# Run all features generator daily at 2 AM\n";
        echo "0 2 * * * cd " . getcwd() . " && php cron_all_features.php\n\n";
        
        echo "# Run individual generators at different times\n";
        echo "0 1 * * * cd " . getcwd() . " && php cron_product_hashes.php\n";
        echo "30 1 * * * cd " . getcwd() . " && php cron_hybrid_features.php\n";
        echo "0 3 * * * cd " . getcwd() . " && php cron_lbp_features.php\n\n";
        
        echo "# Run weekly full processing (Sundays at 1 AM)\n";
        echo "0 1 * * 0 cd " . getcwd() . " && php cron_manager.php run-all\n\n";
        
        echo "# Check status daily at 9 AM\n";
        echo "0 9 * * * cd " . getcwd() . " && php cron_manager.php status\n\n";
        
        echo "Note: Make sure to replace the path with your actual project path.\n";
        echo "Current path: " . getcwd() . "\n\n";
    }
    
    public function cleanLogs() {
        $this->log("Cleaning old log files...");
        
        $logFiles = glob('logs/*.log');
        $cleaned = 0;
        
        foreach ($logFiles as $logFile) {
            if (filemtime($logFile) < strtotime('-7 days')) {
                if (unlink($logFile)) {
                    $cleaned++;
                }
            }
        }
        
        $this->log("Cleaned $cleaned old log files");
    }
    
    public function checkProgress() {
        echo "\n📈 Progress Check\n";
        echo str_repeat("=", 60) . "\n\n";
        
        // Check recent log entries
        $logFiles = ['logs/cron_generator.log', 'logs/cron_manager.log'];
        
        foreach ($logFiles as $logFile) {
            if (file_exists($logFile)) {
                echo "📄 Recent entries from " . basename($logFile) . ":\n";
                $lines = file($logFile);
                $recentLines = array_slice($lines, -10);
                
                foreach ($recentLines as $line) {
                    echo "  " . trim($line) . "\n";
                }
                echo "\n";
            }
        }
    }
}

// Main execution
$manager = new CronManager();

$command = isset($argv[1]) ? $argv[1] : 'help';

switch ($command) {
    case 'status':
        $manager->showStatus();
        break;
        
    case 'run':
        $generator = isset($argv[2]) ? $argv[2] : 'all_features';
        $startId = isset($argv[3]) ? (int)$argv[3] : 1;
        $manager->runGenerator($generator, $startId);
        break;
        
    case 'run-all':
        $manager->runAllGenerators();
        break;
        
    case 'check-progress':
        $manager->checkProgress();
        break;
        
    case 'setup-cron':
        $manager->setupCron();
        break;
        
    case 'clean-logs':
        $manager->cleanLogs();
        break;
        
    default:
        $manager->showHelp();
        break;
}

?>