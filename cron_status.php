<?php
// Simple web interface to check cron status
if (php_sapi_name() === 'cli') {
    die('This script is for web access only.');
}

echo "<!DOCTYPE html><html><head><title>Cron Status</title></head><body>";
echo "<h1>🤖 Cron Job Status</h1>";

// Check if cron files exist
$cronFiles = [
    'cron_all_features.php',
    'cron_generator.php', 
    'cron_manager.php'
];

echo "<h2>📁 Cron Files Status:</h2>";
foreach ($cronFiles as $file) {
    $exists = file_exists($file);
    $status = $exists ? '✅ EXISTS' : '❌ MISSING';
    echo "<p><strong>$file:</strong> $status</p>";
}

// Check logs directory
echo "<h2>📊 Logs Status:</h2>";
if (is_dir('logs')) {
    echo "<p><strong>Logs directory:</strong> ✅ EXISTS</p>";
    
    $logFiles = glob('logs/*.log');
    if (count($logFiles) > 0) {
        echo "<p><strong>Log files found:</strong> " . count($logFiles) . "</p>";
        foreach ($logFiles as $logFile) {
            $size = filesize($logFile);
            $modified = date('Y-m-d H:i:s', filemtime($logFile));
            echo "<p>• " . basename($logFile) . " (" . round($size/1024, 2) . " KB, modified: $modified)</p>";
        }
    } else {
        echo "<p><strong>Log files:</strong> ⚠️ No logs yet (cron hasn't run)</p>";
    }
} else {
    echo "<p><strong>Logs directory:</strong> ❌ MISSING</p>";
}

// Show current path info
echo "<h2>🗂️ Path Information:</h2>";
echo "<p><strong>Current directory:</strong> " . getcwd() . "</p>";
echo "<p><strong>PHP version:</strong> " . PHP_VERSION . "</p>";
echo "<p><strong>Server time:</strong> " . date('Y-m-d H:i:s') . "</p>";

// Test database connection
echo "<h2>🗄️ Database Status:</h2>";
try {
    require_once 'includes/config.php';
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE image IS NOT NULL AND image != ''");
    $totalProducts = $stmt->fetchColumn();
    echo "<p><strong>Products with images:</strong> ✅ $totalProducts found</p>";
    
    // Check features status
    $stmt = $pdo->query("SELECT COUNT(*) FROM product_features WHERE color_histogram IS NOT NULL");
    $featuresCount = $stmt->fetchColumn();
    echo "<p><strong>Products with features:</strong> $featuresCount</p>";
    
} catch (Exception $e) {
    echo "<p><strong>Database:</strong> ❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h2>🔗 Quick Actions:</h2>";
echo "<p><a href='cron_manager.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Run Cron Manager</a></p>";
echo "<p><a href='generate_all_features.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Run Generator (Web)</a></p>";

echo "</body></html>";
?>