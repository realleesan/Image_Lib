<?php
/**
 * Menu Database Installation Script
 * 
 * This script creates the menu_items table and inserts default menu items.
 * Run this script once to initialize the database for menu management.
 */

// Start session
session_start();

// Include configuration
require_once 'includes/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    die('Access denied. You must be logged in as an admin to run this script.');
}

echo "<h2>Menu Database Installation</h2>";

try {
    // Create menu_items table if not exists
    echo "<p>Creating menu_items table...</p>";
    
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS menu_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        url VARCHAR(500) NOT NULL,
        position ENUM('header', 'footer') NOT NULL,
        sort_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($createTableSQL);
    echo "<p style='color: green;'>✓ Table menu_items created successfully!</p>";

    // Check if table is empty
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items");
    $stmt->execute();
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        echo "<p>Inserting default menu items...</p>";
        
        $defaultItems = [
            ['name' => 'Mẫu hot nhất', 'url' => '/san-pham-hot', 'position' => 'header', 'sort_order' => 1],
            ['name' => 'Các chủ đề', 'url' => '/danh-muc', 'position' => 'header', 'sort_order' => 2],
            ['name' => 'Tất cả các mẫu', 'url' => '/tat-ca-san-pham', 'position' => 'header', 'sort_order' => 3],
            ['name' => 'Hình ảnh thực tế', 'url' => '/thu-vien-anh', 'position' => 'header', 'sort_order' => 4],
            ['name' => 'Đặt in', 'url' => 'https://zalo.me/0934493670', 'position' => 'header', 'sort_order' => 5],
            ['name' => 'Mua file gốc', 'url' => '/lien-he', 'position' => 'header', 'sort_order' => 6],
            ['name' => 'Mẫu hot nhất', 'url' => '/san-pham-hot', 'position' => 'footer', 'sort_order' => 1],
            ['name' => 'Các chủ đề', 'url' => '/danh-muc', 'position' => 'footer', 'sort_order' => 2],
            ['name' => 'Tất cả các mẫu', 'url' => '/tat-ca-san-pham', 'position' => 'footer', 'sort_order' => 3],
            ['name' => 'Hình ảnh thực tế', 'url' => '/thu-vien-anh', 'position' => 'footer', 'sort_order' => 4],
            ['name' => 'Đặt in', 'url' => 'https://zalo.me/0934493670', 'position' => 'footer', 'sort_order' => 5],
            ['name' => 'Mua file gốc', 'url' => '/lien-he', 'position' => 'footer', 'sort_order' => 6]
        ];

        $insertStmt = $pdo->prepare("INSERT INTO menu_items (name, url, position, sort_order) VALUES (?, ?, ?, ?)");
        $insertedCount = 0;
        
        foreach ($defaultItems as $item) {
            $insertStmt->execute([$item['name'], $item['url'], $item['position'], $item['sort_order']]);
            $insertedCount++;
        }
        
        echo "<p style='color: green;'>✓ {$insertedCount} default menu items inserted successfully!</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Table already contains data. Skipping default data insertion.</p>";
    }

    // Display current menu items
    echo "<h3>Current Menu Items:</h3>";
    $stmt = $pdo->prepare("SELECT * FROM menu_items ORDER BY position, sort_order");
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($items) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>URL</th><th>Position</th><th>Sort Order</th><th>Active</th></tr>";
        
        foreach ($items as $item) {
            echo "<tr>";
            echo "<td>{$item['id']}</td>";
            echo "<td>{$item['name']}</td>";
            echo "<td>{$item['url']}</td>";
            echo "<td>{$item['position']}</td>";
            echo "<td>{$item['sort_order']}</td>";
            echo "<td>" . ($item['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No menu items found.</p>";
    }

    echo "<h3 style='color: green;'>✓ Installation completed successfully!</h3>";
    echo "<p>You can now access the menu management at: <a href='admin/settings.php'>admin/settings.php</a></p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?> 