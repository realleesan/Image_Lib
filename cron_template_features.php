<?php
/**
 * Cron Job for Template Features Generator
 * Chạy generate_template_features.php qua cronjob
 */

// Prevent web access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from command line.');
}

// Set environment
putenv('CRON_MODE=true');

// Get start ID from command line or default to 1
$startId = isset($argv[1]) ? max(1, (int)$argv[1]) : 1;

// Execute the cron wrapper
$cmd = "php cron_generator.php template $startId";
echo "Executing: $cmd\n";

passthru($cmd, $exitCode);
exit($exitCode);
?>