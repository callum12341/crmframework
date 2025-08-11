<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Simple error handling
error_reporting(E_ALL);
if (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') {
    ini_set('display_errors', 1);
}

// Load environment variables manually (no Composer dependency)
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
        }
    }
}

// Simple database class
class SimpleDB {
    private static $connection = null;
    
    public static function connect() {
        if (self::$connection === null) {
            try {
                $host = $_ENV['DB_HOST'] ?? 'localhost';
                $dbname = $_ENV['DB_NAME'] ?? 'huybpdpxra';
                $username = $_ENV['DB_USER'] ?? 'huybpdpxra';
                $password = $_ENV['DB_PASS'] ?? '6PDsQKwJzS';
                
                self::$connection = new PDO(
                    "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
                    $username,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );
            } catch (PDOException $e) {
                throw new Exception('Database connection failed: ' . $e->getMessage());
            }
        }
        return self::$connection;
    }
}

// Get request path
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = preg_replace('#^/api/?#', '', $path);
$path = trim($path, '/');

// Simple routing
try {
    switch ($path) {
        case '':
        case 'status':
            echo json_encode([
                'status' => 'OK',
                'message' => 'CRM API is running',
                'version' => '1.0',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'customers':
            handleCustomers();
            break;
            
        case 'test-db':
            testDatabase();
            break;
            
        case 'tasks':
            require_once __DIR__ . '/endpoints/tasks.php';
            handleTasks();
            break;
            case 'migrate':
            require_once __DIR__ . '/endpoints/migrate.php';
            handleMigrate();
            break;
            default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Server error',
        'message' => $e->getMessage()
    ]);
}

function handleCustomers() {
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            getCustomers();
            break;
        case 'POST':
            createCustomer();
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function getCustomers() {
    try {
        $db = SimpleDB::connect();
        
        // Check if customers table exists
        $tables = $db->query("SHOW TABLES LIKE 'customers'")->fetchAll();
        if (empty($tables)) {
            // Return sample data if table doesn't exist yet
            echo json_encode([
                'data' => [
                    [
                        'id' => 'CUST-001',
                        'name' => 'John Smith',
                        'email' => 'john@example.com',
                        'phone' => '+1-555-0101',
                        'company' => 'Tech Solutions Inc',
                        'status' => 'active',
                        'created_at' => date('Y-m-d H:i:s')
                    ],
                    [
                        'id' => 'CUST-002',
                        'name' => 'Sarah Johnson',
                        'email' => 'sarah@company.com',
                        'phone' => '+1-555-0102',
                        'company' => 'Digital Marketing Pro',
                        'status' => 'active',
                        'created_at' => date('Y-m-d H:i:s')
                    ]
                ],
                'message' => 'Sample data - database tables not yet created'
            ]);
            return;
        }
        
        $customers = $db->query('SELECT * FROM customers ORDER BY created_at DESC LIMIT 50')->fetchAll();
        echo json_encode(['data' => $customers]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve customers: ' . $e->getMessage()]);
    }
}

function createCustomer() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['name']) || !isset($input['email'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Name and email are required']);
            return;
        }
        
        $db = SimpleDB::connect();
        
        // Check if customers table exists, create if not
        $tables = $db->query("SHOW TABLES LIKE 'customers'")->fetchAll();
        if (empty($tables)) {
            $createTable = "
                CREATE TABLE customers (
                    id VARCHAR(50) PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    email VARCHAR(255) UNIQUE NOT NULL,
                    phone VARCHAR(50),
                    company VARCHAR(255),
                    status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
            ";
            $db->exec($createTable);
        }
        
        // Generate customer ID
        $customerId = 'CUST-' . strtoupper(substr(uniqid(), -6));
        
        // Insert customer
        $stmt = $db->prepare('INSERT INTO customers (id, name, email, phone, company, status) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $customerId,
            $input['name'],
            $input['email'],
            $input['phone'] ?? null,
            $input['company'] ?? null,
            $input['status'] ?? 'active'
        ]);
        
        // Return the created customer
        $customer = $db->prepare('SELECT * FROM customers WHERE id = ?');
        $customer->execute([$customerId]);
        
        http_response_code(201);
        echo json_encode(['data' => $customer->fetch()]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create customer: ' . $e->getMessage()]);
    }
}

function testDatabase() {
    try {
        $db = SimpleDB::connect();
        $result = $db->query('SELECT NOW() as current_time, VERSION() as mysql_version')->fetch();
        
        echo json_encode([
            'status' => 'Database connection successful',
            'current_time' => $result['current_time'],
            'mysql_version' => $result['mysql_version'],
            'database' => $_ENV['DB_NAME'] ?? 'huybpdpxra'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database test failed: ' . $e->getMessage()]);
    }
}

<?php