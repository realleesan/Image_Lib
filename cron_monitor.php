<?php
/**
 * Cron Job Monitor - Theo dõi cronjobs
 */

if (php_sapi_name() === 'cli') {
    die('This script is for web access only.');
}

echo "<!DOCTYPE html><html><head>";
echo "<title>Cron Monitor</title>";
echo "<meta http-equiv='refresh' content='30'>"; // Auto refresh every 30 seconds
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; }
.status-good { color: #28a745; }
.status-warning { color: #ffc107; }
.status-error { color: #dc3545; }
.cron-schedule { background: #e9ecef; padding: 15px; border-radius: 5px; margin: 10px 0; }
.log-entry { background: #f8f9fa; padding: 10px; margin: 5px 0; border-left: 4px solid #007cba; }
</style>";
echo "</head><body>";

echo "<div class='container'>";
echo "<h1>🤖 Cron Job Monitor</h1>";
echo "<p><small>Auto-refresh every 30 seconds | Last updated: " . date('Y-m-d H:i:s') . "</small></p>";

// Cron schedule display
echo "<div class='cron-schedule'>";
echo "<h2>📅 Cron Schedule</h2>";
$schedule = [
    '1:00 AM' => 'All Features Generator',
    '3:00 AM' => 'Hybrid Features Generator', 
    '5:00 AM' => 'LBP Features Generator',
    '7:00 AM' => 'Product Hashes Generator',
    '9:00 AM' => 'Template Features Generator',
    '11:00 AM' => 'OCR Features Generator'
];

$currentHour = (int)date('H');
foreach ($schedule as $time => $name) {
    $hour = (int)substr($time, 0, strpos($time, ':'));
    $status = '';
    if ($hour == $currentHour) {
        $status = ' <span class="status-warning">⏳ RUNNING NOW</span>';
    } elseif ($hour < $currentHour) {
        $status = ' <span class="status-good">✅ COMPLETED</span>';
    } else {
        $status = ' <span>⏰ SCHEDULED</span>';
    }
    echo "<p><strong>$time:</strong> $name$status</p>";
}
echo "</div>";

// Database status
echo "<h2>🗄️ Database Status</h2>";
try {
    require_once 'includes/config.php';
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE image IS NOT NULL AND image != ''");
    $totalProducts = $stmt->fetchColumn();
    echo "<p><strong>Total products with images:</strong> <span class='status-good'>$totalProducts</span></p>";
    
    // Check each feature type
    $features = [
        'pHash' => "SELECT COUNT(DISTINCT product_id) FROM product_image_hashes WHERE hash_type = 'phash'",
        'Color+Edge' => "SELECT COUNT(*) FROM product_features WHERE color_histogram IS NOT NULL AND edge_features IS NOT NULL",
        'LBP Features' => "SELECT COUNT(*) FROM product_features WHERE lbp_features IS NOT NULL AND lbp_features != ''",
        'Template Features' => "SELECT COUNT(*) FROM product_features WHERE template_features IS NOT NULL AND template_features != ''",
        'OCR Features' => "SELECT COUNT(*) FROM product_features WHERE ocr_features IS NOT NULL AND ocr_features != ''"
    ];
    
    foreach ($features as $name => $query) {
        $stmt = $pdo->query($query);
        $count = $stmt->fetchColumn();
        $percentage = $totalProducts > 0 ? round(($count / $totalProducts) * 100, 1) : 0;
        
        $statusClass = 'status-good';
        if ($percentage < 50) $statusClass = 'status-error';
        elseif ($percentage < 90) $statusClass = 'status-warning';
        
        echo "<p><strong>$name:</strong> <span class='$statusClass'>$count/$totalProducts ($percentage%)</span></p>";
    }
    
} catch (Exception $e) {
    echo "<p class='status-error'>❌ Database Error: " . $e->getMessage() . "</p>";
}

// Recent logs
echo "<h2>📋 Recent Logs</h2>";
$logFile = 'logs/cron_generator.log';
if (file_exists($logFile)) {
    $lines = file($logFile);
    $recentLines = array_slice($lines, -10); // Last 10 lines
    
    echo "<div style='max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;'>";
    foreach (array_reverse($recentLines) as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        
        $class = 'log-entry';
        if (strpos($line, 'ERROR') !== false) $class .= ' status-error';
        elseif (strpos($line, 'completed') !== false) $class .= ' status-good';
        
        echo "<div class='$class'>" . htmlspecialchars($line) . "</div>";
    }
    echo "</div>";
} else {
    echo "<p class='status-warning'>⚠️ No logs found yet. Cronjobs haven't run or there's an issue.</p>";
}

// Quick actions
echo "<h2>🔗 Quick Actions</h2>";
echo "<p>";
echo "<a href='generate_all_features.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>🚀 Run All Features</a>";
echo "<a href='cron_status.php' style='background: #007cba; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>📊 Detailed Status</a>";
echo "<a href='?' style='background: #6c757d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>🔄 Refresh</a>";
echo "</p>";

echo "</div></body></html>";
?>