<?php
// install.php - Improved Installation Script
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    
    try {
        // Step 1: Create .env file if it doesn't exist
        if (!file_exists('.env')) {
            $envContent = "# Database Configuration
DB_HOST=localhost
DB_NAME=huybpdpxra
DB_USER=huybpdpxra
DB_PASS=6PDsQKwJzS
DB_PORT=3306

# Application Settings
APP_ENV=production
APP_DEBUG=false
APP_URL=https://phpstack-1503280-5757345.cloudwaysapps.com
APP_NAME=\"CRM Framework\"

# Security
JWT_SECRET=crm-jwt-secret-key-change-this-in-production
API_KEY=your-api-key-for-webhooks
ENCRYPTION_KEY=your-32-character-encryption-key

# Email Configuration
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@domain.com
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME=\"CRM System\"
";
            
            if (file_put_contents('.env', $envContent) === false) {
                throw new Exception('Failed to create .env file');
            }
        }
        
        // Step 2: Test database connection with multiple methods
        $connectionSuccess = false;
        $pdo = null;
        
        // Method 1: localhost
        try {
            $pdo = new PDO(
                "mysql:host=localhost;dbname=huybpdpxra;charset=utf8mb4",
                'huybpdpxra',
                '6PDsQKwJzS',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            $connectionSuccess = true;
        } catch (PDOException $e) {
            // Method 2: 127.0.0.1
            try {
                $pdo = new PDO(
                    "mysql:host=127.0.0.1;dbname=huybpdpxra;charset=utf8mb4",
                    'huybpdpxra',
                    '6PDsQKwJzS',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
                $connectionSuccess = true;
            } catch (PDOException $e2) {
                // Method 3: with port
                try {
                    $pdo = new PDO(
                        "mysql:host=localhost;port=3306;dbname=huybpdpxra;charset=utf8mb4",
                        'huybpdpxra',
                        '6PDsQKwJzS',
                        [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            PDO::ATTR_EMULATE_PREPARES => false
                        ]
                    );
                    $connectionSuccess = true;
                } catch (PDOException $e3) {
                    throw new Exception('Database connection failed. Tried localhost, 127.0.0.1, and with port. Last error: ' . $e3->getMessage());
                }
            }
        }
        
        if (!$connectionSuccess || !$pdo) {
            throw new Exception('Failed to establish database connection');
        }
        
        // Step 3: Create tables if they don't exist
        $createTables = "
        -- Users table for authentication
        CREATE TABLE IF NOT EXISTS users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'user', 'manager') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        );

        -- Customers table
        CREATE TABLE IF NOT EXISTS customers (
            id VARCHAR(50) PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            phone VARCHAR(50),
            company VARCHAR(255),
            status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
            address TEXT,
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_status (status)
        );

        -- Leads table
        CREATE TABLE IF NOT EXISTS leads (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            company VARCHAR(255),
            source VARCHAR(100),
            status ENUM('new', 'contacted', 'qualified', 'converted', 'lost') DEFAULT 'new',
            value DECIMAL(10,2),
            notes TEXT,
            assigned_to INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_email (email)
        );

        -- Deals table
        CREATE TABLE IF NOT EXISTS deals (
            id INT PRIMARY KEY AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            customer_id VARCHAR(50),
            value DECIMAL(10,2) NOT NULL,
            stage ENUM('prospecting', 'qualification', 'proposal', 'negotiation', 'closed_won', 'closed_lost') DEFAULT 'prospecting',
            probability INT DEFAULT 50,
            expected_close_date DATE,
            notes TEXT,
            assigned_to INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_stage (stage),
            INDEX idx_customer (customer_id)
        );

        -- Tasks table
        CREATE TABLE IF NOT EXISTS tasks (
            id INT PRIMARY KEY AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            type ENUM('call', 'email', 'meeting', 'follow_up', 'other') DEFAULT 'other',
            priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
            status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
            due_date DATETIME,
            customer_id VARCHAR(50),
            deal_id INT,
            assigned_to INT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_assigned (assigned_to)
        );

        -- API Keys table
        CREATE TABLE IF NOT EXISTS api_keys (
            id INT PRIMARY KEY AUTO_INCREMENT,
            key_name VARCHAR(100) NOT NULL,
            api_key VARCHAR(255) UNIQUE NOT NULL,
            permissions JSON,
            is_active BOOLEAN DEFAULT TRUE,
            last_used_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );

        -- Audit log table
        CREATE TABLE IF NOT EXISTS audit_log (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            table_name VARCHAR(50) NOT NULL,
            record_id VARCHAR(50) NOT NULL,
            old_values JSON,
            new_values JSON,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user (user_id),
            INDEX idx_table (table_name)
        );
        ";
        
        // Execute table creation
        $statements = array_filter(array_map('trim', explode(';', $createTables)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // Step 4: Check if admin user already exists
        $userCount = $pdo->query('SELECT COUNT(*) as count FROM users')->fetch()['count'];
        
        if ($userCount > 0) {
            http_response_code(400);
            echo json_encode(['error' => 'System already has users. Installation already completed.']);
            exit;
        }
        
        // Step 5: Create admin user
        $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        $result = $stmt->execute([$input['name'], $input['email'], $hashedPassword, 'admin']);
        
        if (!$result) {
            throw new Exception('Failed to create admin user');
        }
        
        // Step 6: Create sample data if requested
        if ($input['sample_data'] ?? false) {
            createSampleData($pdo);
        }
        
        echo json_encode([
            'message' => 'Installation completed successfully!',
            'next_steps' => [
                'Visit your CRM at: ' . $_SERVER['HTTP_HOST'],
                'Login with your admin credentials',
                'Start adding customers and leads'
            ]
        ]);
        
    } catch (Exception $e) {
        error_log('Installation error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'error' => 'Installation failed: ' . $e->getMessage(),
            'debug_info' => [
                'php_version' => phpversion(),
                'pdo_available' => extension_loaded('pdo'),
                'pdo_mysql_available' => extension_loaded('pdo_mysql'),
                'env_file_exists' => file_exists('.env'),
                'api_folder_exists' => is_dir('api')
            ]
        ]);
    }
    
    exit;
}

function createSampleData($pdo) {
    try {
        // Create sample customers
        $customers = [
            ['CUST-001', 'John Smith', 'john@example.com', '+1-555-0101', 'Tech Solutions Inc', 'active'],
            ['CUST-002', 'Sarah Johnson', 'sarah@company.com', '+1-555-0102', 'Digital Marketing Pro', 'active'],
            ['CUST-003', 'Mike Wilson', 'mike@startup.io', '+1-555-0103', 'Startup Innovations', 'pending']
        ];
        
        $customerStmt = $pdo->prepare('INSERT INTO customers (id, name, email, phone, company, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
        
        foreach ($customers as $customer) {
            $customerStmt->execute([
                $customer[0], $customer[1], $customer[2], 
                $customer[3], $customer[4], $customer[5], 1
            ]);
        }
        
        // Create sample leads
        $leads = [
            ['Alice Brown', 'alice@potential.com', '+1-555-0201', 'Potential Corp', 'website', 'new', 5000],
            ['Bob Davis', 'bob@prospect.net', '+1-555-0202', 'Prospect LLC', 'referral', 'contacted', 7500],
            ['Carol White', 'carol@lead.org', '+1-555-0203', 'Lead Organization', 'social', 'qualified', 10000]
        ];
        
        $leadStmt = $pdo->prepare('INSERT INTO leads (name, email, phone, company, source, status, value, assigned_to) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        
        foreach ($leads as $lead) {
            $leadStmt->execute([
                $lead[0], $lead[1], $lead[2], $lead[3], 
                $lead[4], $lead[5], $lead[6], 1
            ]);
        }
        
    } catch (Exception $e) {
        // Don't fail the installation if sample data fails
        error_log('Sample data creation failed: ' . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>CRM Installation</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            max-width: 600px; 
            margin: 50px auto; 
            padding: 20px; 
            background: #f8fafc;
            color: #334155;
        }
        .container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);
        }
        h1 { color: #1e293b; margin-bottom: 2rem; text-align: center; }
        .form-group { margin-bottom: 1.5rem; }
        label { 
            display: block; 
            margin-bottom: 0.5rem; 
            font-weight: 600; 
            color: #374151;
        }
        input[type="text"], input[type="email"], input[type="password"] { 
            width: 100%; 
            padding: 0.75rem; 
            border: 2px solid #e5e7eb; 
            border-radius: 8px; 
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgb(59 130 246 / 0.1);
        }
        button { 
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white; 
            padding: 0.875rem 2rem; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: 600;
            font-size: 1rem;
            width: 100%;
            transition: transform 0.2s;
        }
        button:hover { 
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgb(59 130 246 / 0.4);
        }
        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        .error { 
            color: #ef4444; 
            background: #fef2f2;
            border: 1px solid #fecaca;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        .success { 
            color: #059669; 
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid #ffffff40;
            border-radius: 50%;
            border-top-color: #ffffff;
            animation: spin 1s ease-in-out infinite;
            margin-left: 0.5rem;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 CRM System Installation</h1>
        
        <form id="installForm">
            <div class="form-group">
                <label for="name">Administrator Name:</label>
                <input type="text" id="name" name="name" required placeholder="John Doe">
            </div>
            
            <div class="form-group">
                <label for="email">Administrator Email:</label>
                <input type="email" id="email" name="email" required placeholder="admin@yourcompany.com">
            </div>
            
            <div class="form-group">
                <label for="password">Administrator Password:</label>
                <input type="password" id="password" name="password" required minlength="8" placeholder="Strong password (min 8 characters)">
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="sample_data" name="sample_data" checked>
                    <label for="sample_data">Install sample customers and leads for testing</label>
                </div>
            </div>
            
            <button type="submit" id="installBtn">
                Install CRM System
                <span id="loading" class="loading" style="display: none;"></span>
            </button>
        </form>
        
        <div id="message"></div>
    </div>
    
    <script>
        document.getElementById('installForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const btn = document.getElementById('installBtn');
            const loading = document.getElementById('loading');
            const messageEl = document.getElementById('message');
            
            // Show loading state
            btn.disabled = true;
            loading.style.display = 'inline-block';
            btn.innerHTML = 'Installing... <span class="loading"></span>';
            messageEl.innerHTML = '';
            
            const formData = new FormData(e.target);
            const data = {
                name: formData.get('name'),
                email: formData.get('email'),
                password: formData.get('password'),
                sample_data: formData.get('sample_data') === 'on'
            };
            
            try {
                const response = await fetch('/install.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (response.ok) {
                    messageEl.innerHTML = `
                        <div class="success">
                            <strong>✅ ${result.message}</strong><br><br>
                            <strong>Next Steps:</strong><br>
                            ${result.next_steps ? result.next_steps.map(step => `• ${step}`).join('<br>') : ''}
                            <br><br>
                            <a href="/" style="color: #059669; font-weight: 600;">🚀 Launch Your CRM</a>
                        </div>
                    `;
                    document.getElementById('installForm').style.display = 'none';
                } else {
                    let errorMsg = result.error;
                    if (result.debug_info) {
                        errorMsg += '<br><br><strong>Debug Information:</strong><br>';
                        Object.entries(result.debug_info).forEach(([key, value]) => {
                            errorMsg += `• ${key}: ${value}<br>`;
                        });
                    }
                    messageEl.innerHTML = `<div class="error"><strong>❌ Installation Failed</strong><br><br>${errorMsg}</div>`;
                }
            } catch (error) {
                messageEl.innerHTML = `<div class="error"><strong>❌ Installation Failed</strong><br><br>Network error: ${error.message}</div>`;
            } finally {
                // Reset button state
                btn.disabled = false;
                btn.innerHTML = 'Install CRM System';
                loading.style.display = 'none';
            }
        });
    </script>
</body>
</html>