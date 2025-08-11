<?php
// error_debug.php - Upload this to check what's causing the blank page
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>🔍 CRM Debug Information</h2>";

// Check PHP version and extensions
echo "<h3>PHP Environment:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "PDO Extension: " . (extension_loaded('pdo') ? '✅ Loaded' : '❌ Not loaded') . "<br>";
echo "PDO MySQL: " . (extension_loaded('pdo_mysql') ? '✅ Loaded' : '❌ Not loaded') . "<br>";
echo "JSON Extension: " . (extension_loaded('json') ? '✅ Loaded' : '❌ Not loaded') . "<br>";

// Check file structure
echo "<h3>File Structure:</h3>";
$requiredFiles = [
    'index.html',
    'install.php',
    '.env',
    'api/index.php',
    'api/config/database.php',
    'api/endpoints/customers.php',
    'api/middleware/auth.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file missing<br>";
    }
}

// Check .htaccess
echo "<h3>Apache Configuration:</h3>";
if (file_exists('.htaccess')) {
    echo "✅ .htaccess exists<br>";
    $htaccess = file_get_contents('.htaccess');
    if (strpos($htaccess, 'RewriteEngine On') !== false) {
        echo "✅ Rewrite engine enabled<br>";
    } else {
        echo "⚠️ Rewrite engine not found in .htaccess<br>";
    }
} else {
    echo "❌ .htaccess missing<br>";
}

// Test basic page loads
echo "<h3>Page Load Tests:</h3>";

// Test if index.html loads directly
if (file_exists('index.html')) {
    echo "✅ index.html file exists<br>";
    $content = file_get_contents('index.html');
    if (strlen($content) > 1000) {
        echo "✅ index.html has content (" . strlen($content) . " characters)<br>";
    } else {
        echo "⚠️ index.html seems too small (" . strlen($content) . " characters)<br>";
    }
} else {
    echo "❌ index.html missing<br>";
}

// Test API endpoint
echo "<h3>API Tests:</h3>";
if (file_exists('api/index.php')) {
    echo "✅ API router exists<br>";
    
    // Test if we can include the API file
    try {
        ob_start();
        $_SERVER['REQUEST_URI'] = '/api/status';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        include 'api/index.php';
        $apiOutput = ob_get_clean();
        
        if (!empty($apiOutput)) {
            echo "✅ API responds: " . htmlspecialchars(substr($apiOutput, 0, 100)) . "...<br>";
        } else {
            echo "⚠️ API produces no output<br>";
        }
    } catch (Exception $e) {
        echo "❌ API error: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ API router missing<br>";
}

// Check error logs
echo "<h3>Recent Error Logs:</h3>";
$errorLogPaths = [
    'error_log',
    'php_errors.log',
    '../logs/error.log',
    '/var/log/apache2/error.log'
];

$foundLogs = false;
foreach ($errorLogPaths as $logPath) {
    if (file_exists($logPath) && is_readable($logPath)) {
        $foundLogs = true;
        echo "<strong>Log: $logPath</strong><br>";
        $lines = array_slice(file($logPath), -10); // Last 10 lines
        foreach ($lines as $line) {
            echo htmlspecialchars(trim($line)) . "<br>";
        }
        echo "<br>";
    }
}

if (!$foundLogs) {
    echo "⚠️ No error logs found or accessible<br>";
}

// Test database connection
echo "<h3>Database Connection Test:</h3>";
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=huybpdpxra;charset=utf8mb4",
        'huybpdpxra',
        '6PDsQKwJzS',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Database connection successful<br>";
    
    // Check if tables exist
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "📊 Tables found: " . count($tables) . "<br>";
    foreach ($tables as $table) {
        echo "  • $table<br>";
    }
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Check permissions
echo "<h3>File Permissions:</h3>";
$checkFiles = ['.', '.htaccess', 'index.html', 'api', 'api/index.php'];
foreach ($checkFiles as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        echo "$file: " . substr(sprintf('%o', $perms), -4) . "<br>";
    }
}

// Test direct access methods
echo "<h3>Direct Access Tests:</h3>";
echo "<a href='/index.html' target='_blank'>Test index.html directly</a><br>";
echo "<a href='/api/status' target='_blank'>Test API status endpoint</a><br>";
echo "<a href='/' target='_blank'>Test root URL</a><br>";

?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2, h3 { color: #333; border-bottom: 2px solid #eee; padding-bottom: 5px; }
a { color: #007cba; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>