<?php
// basic_test.php - Ultra simple diagnostic script
// Upload this file and visit it to check basic PHP functionality

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Start output buffering to catch any errors
ob_start();

echo "<!DOCTYPE html><html><head><title>Basic PHP Test</title></head><body>";
echo "<h1>🔍 Basic PHP Diagnostic</h1>";

// Test 1: Basic PHP functionality
echo "<h2>Test 1: PHP Basics</h2>";
echo "✅ PHP is working<br>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Current Time: " . date('Y-m-d H:i:s') . "<br>";

// Test 2: Check if we can write output
echo "<h2>Test 2: Output Test</h2>";
echo "✅ HTML output working<br>";

// Test 3: Check file system access
echo "<h2>Test 3: File System</h2>";
echo "Current directory: " . getcwd() . "<br>";
echo "Script filename: " . __FILE__ . "<br>";

// Test 4: Check basic file existence
$files_to_check = ['.', 'index.html', '.htaccess', '.env', 'api'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file missing<br>";
    }
}

// Test 5: Check directory permissions
echo "<h2>Test 4: Permissions</h2>";
$perms = fileperms('.');
echo "Directory permissions: " . substr(sprintf('%o', $perms), -4) . "<br>";

// Test 6: Test basic PDO (if available)
echo "<h2>Test 5: Database Extensions</h2>";
if (extension_loaded('pdo')) {
    echo "✅ PDO extension loaded<br>";
    if (extension_loaded('pdo_mysql')) {
        echo "✅ PDO MySQL driver loaded<br>";
        
        // Try a very basic connection test
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=huybpdpxra', 'huybpdpxra', '6PDsQKwJzS');
            echo "✅ Basic database connection successful<br>";
        } catch (Exception $e) {
            echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
        }
    } else {
        echo "❌ PDO MySQL driver not loaded<br>";
    }
} else {
    echo "❌ PDO extension not loaded<br>";
}

// Test 7: Check for common issues
echo "<h2>Test 6: Common Issues</h2>";

// Check if .htaccess might be causing issues
if (file_exists('.htaccess')) {
    $htaccess_content = file_get_contents('.htaccess');
    if (strpos($htaccess_content, 'RewriteEngine') !== false) {
        echo "⚠️ .htaccess contains rewrite rules (might cause issues)<br>";
    } else {
        echo "✅ .htaccess exists but no rewrite rules found<br>";
    }
} else {
    echo "✅ No .htaccess file (good for testing)<br>";
}

// Check PHP error log
$error_log_locations = [
    'error_log',
    'php_errors.log',
    '../logs/error.log'
];

echo "<h2>Test 7: Error Logs</h2>";
$found_errors = false;

foreach ($error_log_locations as $log_file) {
    if (file_exists($log_file) && is_readable($log_file)) {
        $found_errors = true;
        echo "<h3>Error Log: $log_file</h3>";
        $log_content = file_get_contents($log_file);
        $recent_lines = array_slice(explode("\n", $log_content), -10);
        
        foreach ($recent_lines as $line) {
            if (!empty(trim($line))) {
                echo "<div style='background:#fee; padding:5px; margin:2px; font-family:monospace; font-size:12px;'>";
                echo htmlspecialchars($line);
                echo "</div>";
            }
        }
    }
}

if (!$found_errors) {
    echo "ℹ️ No error logs found or accessible<br>";
}

// Test 8: Create a simple API test
echo "<h2>Test 8: Simple JSON Output</h2>";
echo "<button onclick='testJSON()'>Test JSON Response</button><br>";
echo "<div id='json-result'></div>";

echo "</body>";
echo "<script>
function testJSON() {
    fetch('basic_test.php?json=1')
        .then(response => response.text())
        .then(data => {
            document.getElementById('json-result').innerHTML = '<pre>' + data + '</pre>';
        })
        .catch(error => {
            document.getElementById('json-result').innerHTML = '<div style=\"color:red\">Error: ' + error + '</div>';
        });
}
</script>";
echo "</html>";

// Handle JSON test request
if (isset($_GET['json'])) {
    // Clear any previous output
    ob_clean();
    header('Content-Type: application/json');
    
    echo json_encode([
        'status' => 'success',
        'message' => 'JSON output working',
        'php_version' => phpversion(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Flush the output buffer
ob_end_flush();
?>