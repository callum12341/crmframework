<?php
// debug_db.php - Create this file to test database connection
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

// Test 1: Check if .env file exists and is readable
if (file_exists('.env')) {
    echo "✅ .env file exists<br>";
    $envContent = file_get_contents('.env');
    if ($envContent !== false) {
        echo "✅ .env file is readable<br>";
        
        // Parse .env manually
        $lines = explode("\n", $envContent);
        $config = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $config[trim($key)] = trim($value);
            }
        }
        
        echo "✅ Environment variables parsed<br>";
        echo "DB_HOST: " . ($config['DB_HOST'] ?? 'NOT SET') . "<br>";
        echo "DB_NAME: " . ($config['DB_NAME'] ?? 'NOT SET') . "<br>";
        echo "DB_USER: " . ($config['DB_USER'] ?? 'NOT SET') . "<br>";
        echo "DB_PASS: " . (isset($config['DB_PASS']) ? '[SET]' : 'NOT SET') . "<br>";
        
        // Test 2: Try direct PDO connection
        try {
            $host = $config['DB_HOST'] ?? 'localhost';
            $dbname = $config['DB_NAME'] ?? 'huybpdpxra';
            $username = $config['DB_USER'] ?? 'huybpdpxra';
            $password = $config['DB_PASS'] ?? '6PDsQKwJzS';
            $port = $config['DB_PORT'] ?? '3306';
            
            echo "<br><h3>Testing Direct Connection:</h3>";
            echo "Host: $host<br>";
            echo "Database: $dbname<br>";
            echo "Username: $username<br>";
            echo "Port: $port<br>";
            
            $pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            
            echo "✅ <strong>Database connection successful!</strong><br>";
            
            // Test 3: Check if tables exist
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            echo "<br><h3>Existing Tables:</h3>";
            if (empty($tables)) {
                echo "⚠️ No tables found - schema needs to be imported<br>";
            } else {
                foreach ($tables as $table) {
                    echo "- $table<br>";
                }
            }
            
        } catch (PDOException $e) {
            echo "❌ <strong>Database connection failed:</strong><br>";
            echo "Error: " . $e->getMessage() . "<br>";
            echo "Code: " . $e->getCode() . "<br>";
        }
        
    } else {
        echo "❌ .env file is not readable<br>";
    }
} else {
    echo "❌ .env file does not exist<br>";
    echo "Create .env file with:<br>";
    echo "<pre>";
    echo "DB_HOST=localhost\n";
    echo "DB_NAME=huybpdpxra\n";
    echo "DB_USER=huybpdpxra\n";
    echo "DB_PASS=6PDsQKwJzS\n";
    echo "DB_PORT=3306\n";
    echo "</pre>";
}

// Test 4: Check if we can access Cloudways database directly (common issue)
echo "<br><h3>Testing Alternative Connection Methods:</h3>";

// Method 1: Try with 127.0.0.1 instead of localhost
try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=huybpdpxra;charset=utf8mb4",
        'huybpdpxra',
        '6PDsQKwJzS',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Connection with 127.0.0.1 successful<br>";
    $pdo = null;
} catch (PDOException $e) {
    echo "❌ Connection with 127.0.0.1 failed: " . $e->getMessage() . "<br>";
}

// Method 2: Try without port specification
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=huybpdpxra;charset=utf8mb4",
        'huybpdpxra',
        '6PDsQKwJzS',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Connection without port specification successful<br>";
    $pdo = null;
} catch (PDOException $e) {
    echo "❌ Connection without port failed: " . $e->getMessage() . "<br>";
}

// Test 5: Check PHP extensions
echo "<br><h3>PHP Environment Check:</h3>";
echo "PDO Extension: " . (extension_loaded('pdo') ? '✅ Loaded' : '❌ Not loaded') . "<br>";
echo "PDO MySQL Driver: " . (extension_loaded('pdo_mysql') ? '✅ Loaded' : '❌ Not loaded') . "<br>";
echo "PHP Version: " . phpversion() . "<br>";

// Test 6: Check file permissions
echo "<br><h3>File Permissions:</h3>";
if (file_exists('.env')) {
    $perms = fileperms('.env');
    echo ".env permissions: " . substr(sprintf('%o', $perms), -4) . "<br>";
}
if (file_exists('api/config/database.php')) {
    echo "✅ database.php exists<br>";
} else {
    echo "❌ database.php missing<br>";
}

?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
pre { background: #f5f5f5; padding: 10px; border-radius: 4px; }
</style>