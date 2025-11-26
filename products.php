<?php
// Redirect to tat-ca-san-pham with appropriate parameters
$filter = isset($_GET['filter']) ? htmlspecialchars($_GET['filter']) : '';
$page = isset($_GET['page']) ? '&page=' . (int)$_GET['page'] : '';

if ($filter === 'new') {
    header("Location: ./tat-ca-san-pham?state=new" . $page);
} else {
    // Default to hot products
    header("Location: ./tat-ca-san-pham?state=hot" . $page);
}
exit();
?> 
