<?php
/**
 * View System Logs
 * Admin tool to view error logs and activity logs
 * Access: http://localhost/thuvientranhweb/view_logs.php
 */

require_once 'includes/config.php';

// Check if user is admin
session_start();
if (!isLoggedIn() || !isAdmin()) {
    die('Access denied. Admin login required.');
}

$log_type = $_GET['type'] ?? 'error';
$lines = (int)($_GET['lines'] ?? 50);

?>
<!DOCTYPE html>
<html>
<head>
    <title>System Logs - Thư Viện Tranh</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 5px; }
        .nav { margin-bottom: 20px; }
        .nav a { padding: 10px 15px; margin-right: 10px; background: #007bff; color: white; text-decoration: none; border-radius: 3px; }
        .nav a.active { background: #28a745; }
        .log-content { background: #f8f9fa; padding: 15px; border-radius: 5px; max-height: 600px; overflow-y: auto; }
        .log-entry { margin-bottom: 10px; padding: 8px; border-left: 3px solid #ddd; }
        .error { border-left-color: #dc3545; background: #f8d7da; }
        .info { border-left-color: #17a2b8; background: #d1ecf1; }
        .system { border-left-color: #28a745; background: #d4edda; }
        .controls { margin-bottom: 15px; }
        .controls select, .controls button { padding: 5px 10px; margin-right: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>System Logs - Thư Viện Tranh</h2>
        
        <div class="nav">
            <a href="?type=error" class="<?php echo $log_type === 'error' ? 'active' : ''; ?>">Error Logs</a>
            <a href="?type=activity" class="<?php echo $log_type === 'activity' ? 'active' : ''; ?>">Activity Logs</a>
            <a href="/admin/dashboard.php">← Back to Dashboard</a>
        </div>
        
        <div class="controls">
            <form method="get" style="display: inline;">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($log_type); ?>">
                <label>Show last:</label>
                <select name="lines">
                    <option value="25" <?php echo $lines == 25 ? 'selected' : ''; ?>>25 lines</option>
                    <option value="50" <?php echo $lines == 50 ? 'selected' : ''; ?>>50 lines</option>
                    <option value="100" <?php echo $lines == 100 ? 'selected' : ''; ?>>100 lines</option>
                    <option value="200" <?php echo $lines == 200 ? 'selected' : ''; ?>>200 lines</option>
                </select>
                <button type="submit">Refresh</button>
            </form>
            
            <a href="?type=<?php echo $log_type; ?>&clear=1" onclick="return confirm('Are you sure you want to clear the log?')" style="color: red; margin-left: 20px;">Clear Log</a>
        </div>

        <?php
        // Handle clear log request
        if (isset($_GET['clear']) && $_GET['clear'] == '1') {
            $log_file = "logs/{$log_type}.log";
            if (file_exists($log_file)) {
                file_put_contents($log_file, '');
                echo "<div style='color: green; margin-bottom: 15px;'>✓ {$log_type} log cleared successfully.</div>";
            }
        }

        // Display logs
        $log_file = "logs/{$log_type}.log";
        
        if (!file_exists($log_file)) {
            echo "<div class='log-content'>";
            echo "<p>No {$log_type} log file found. This is normal if no {$log_type}s have been logged yet.</p>";
            echo "</div>";
        } else {
            $file_size = filesize($log_file);
            $readable_size = formatBytes($file_size);
            
            echo "<p><strong>Log File:</strong> {$log_file} | <strong>Size:</strong> {$readable_size}</p>";
            
            // Read last N lines
            $log_lines = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $total_lines = count($log_lines);
            $show_lines = min($lines, $total_lines);
            $start_index = max(0, $total_lines - $show_lines);
            
            echo "<p>Showing last {$show_lines} of {$total_lines} total entries</p>";
            
            echo "<div class='log-content'>";
            
            if (empty($log_lines)) {
                echo "<p>Log file is empty.</p>";
            } else {
                $recent_lines = array_slice($log_lines, $start_index);
                $recent_lines = array_reverse($recent_lines); // Show newest first
                
                foreach ($recent_lines as $line) {
                    $class = 'log-entry';
                    
                    // Color code based on log type
                    if (strpos($line, '[ERROR]') !== false || strpos($line, '[CRITICAL]') !== false) {
                        $class .= ' error';
                    } elseif (strpos($line, '[INFO]') !== false) {
                        $class .= ' info';
                    } elseif (strpos($line, '[SYSTEM]') !== false) {
                        $class .= ' system';
                    }
                    
                    echo "<div class='{$class}'>" . htmlspecialchars($line) . "</div>";
                }
            }
            
            echo "</div>";
        }

        // Helper function to format file size
        function formatBytes($bytes, $precision = 2) {
            $units = array('B', 'KB', 'MB', 'GB', 'TB');
            
            for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
                $bytes /= 1024;
            }
            
            return round($bytes, $precision) . ' ' . $units[$i];
        }
        ?>
        
        <div style="margin-top: 20px; padding: 15px; background: #e9ecef; border-radius: 5px;">
            <h4>Log Information:</h4>
            <ul>
                <li><strong>Error Log:</strong> Records system errors, database issues, and critical problems</li>
                <li><strong>Activity Log:</strong> Records user actions, admin activities, and system events</li>
                <li><strong>Auto-refresh:</strong> Logs update in real-time as events occur</li>
                <li><strong>Security:</strong> Only admins can view logs</li>
            </ul>
        </div>
    </div>
</body>
</html> 