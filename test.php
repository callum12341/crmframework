<?php
// ==============================================
// test.php - Simple test page to verify setup
// ==============================================
?>
<!DOCTYPE html>
<html>
<head>
    <title>CRM Test Page</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
        .test { margin: 20px 0; padding: 15px; border-radius: 5px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
        button { padding: 10px 20px; margin: 10px 0; cursor: pointer; }
    </style>
</head>
<body>
    <h1>🧪 CRM System Test</h1>
    
    <div class="test info">
        <h3>Environment Check</h3>
        <p>PHP Version: <?php echo phpversion(); ?></p>
        <p>PDO Available: <?php echo extension_loaded('pdo') ? '✅ Yes' : '❌ No'; ?></p>
        <p>Current Time: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
    
    <div class="test">
        <h3>API Tests</h3>
        <button onclick="testAPI()">Test API Status</button>
        <button onclick="testDatabase()">Test Database</button>
        <button onclick="testCustomers()">Test Customers API</button>
        <div id="api-results"></div>
    </div>
    
    <div class="test">
        <h3>Frontend Test</h3>
        <p><a href="/">Go to Main CRM Interface</a></p>
        <p><a href="/install.php">Run Installation</a></p>
    </div>
    
    <script>
        async function testAPI() {
            try {
                const response = await fetch('/api/status');
                const data = await response.json();
                document.getElementById('api-results').innerHTML = 
                    `<div class="success"><strong>API Status:</strong> ${JSON.stringify(data, null, 2)}</div>`;
            } catch (error) {
                document.getElementById('api-results').innerHTML = 
                    `<div class="error"><strong>API Error:</strong> ${error.message}</div>`;
            }
        }
        
        async function testDatabase() {
            try {
                const response = await fetch('/api/test-db');
                const data = await response.json();
                document.getElementById('api-results').innerHTML = 
                    `<div class="success"><strong>Database Test:</strong> ${JSON.stringify(data, null, 2)}</div>`;
            } catch (error) {
                document.getElementById('api-results').innerHTML = 
                    `<div class="error"><strong>Database Error:</strong> ${error.message}</div>`;
            }
        }
        
        async function testCustomers() {
            try {
                const response = await fetch('/api/customers');
                const data = await response.json();
                document.getElementById('api-results').innerHTML = 
                    `<div class="success"><strong>Customers API:</strong> ${JSON.stringify(data, null, 2)}</div>`;
            } catch (error) {
                document.getElementById('api-results').innerHTML = 
                    `<div class="error"><strong>Customers Error:</strong> ${error.message}</div>`;
            }
        }
    </script>
</body>
</html>