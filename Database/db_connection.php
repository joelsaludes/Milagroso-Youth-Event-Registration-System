<?php

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'milagroso_event_youth_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $username, $password, $database, 3306);
    $conn->set_charset("utf8mb4");
} catch (\mysqli_sql_exception $e) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host_domain = $_SERVER['HTTP_HOST'];
    $script_path = $_SERVER['SCRIPT_NAME'];
    $base_folder = explode('/src/', $script_path)[0];
    
    if ($base_folder === $script_path) {
        $base_folder = dirname($script_path);
    }
    
    $setup_url = $protocol . "://" . $host_domain . $base_folder . "/setup.php";
    
    header("Location: " . $setup_url);
    exit();
}
?>