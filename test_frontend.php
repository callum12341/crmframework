<?php
// test_frontend.php - Upload this to test frontend issues
?>
<!DOCTYPE html>
<html>
<head>
    <title>Frontend Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { background: #f5f5f5; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .loading { display: none; }
    </style>
</head>
<body>
    <h1>🔍 Frontend Diagnostic</h1>
    
    <div class="test-section">
        <h3>1. Basic HTML Loading</h3>
        <p>✅ HTML is loading properly</p>
        <p>Current URL: <script>document.write(window.location.href)</script></p>
    </div>
    
    <div class="test-section">
        <h3>2. JavaScript Test</h3>
        <button onclick="testJS()">Test JavaScript</button>
        <div id="js-result">⏳ Click button to test</div>
    </div>
    
    <div class="test-section">
        <h3>3. External CDN Test</h3>
        <div id="cdn-test">Testing CDN resources...</div>
    </div>
    
    <div class="test-section">
        <h3>4. Alpine.js Test</h3>
        <div x-data="{ message: 'Alpine.js not loaded' }" x-init="message = 'Alpine.js working!'">
            <p x-text="message">Loading...</p>
        </div>
    </div>
    
    <div class="test-section">
        <h3>5. Font Awesome Test</h3>
        <i class="fas fa-check-circle" style="color: green; font-size: 24px;"></i>
        <span>Font icons should appear</span>
    </div>
    
    <div class="test-section">
        <h3>6. AJAX Test</h3>
        <button onclick="testAJAX()">Test API Call</button>
        <div id="ajax-result">⏳ Click button to test</div>
    </div>
    
    <div class="test-section">
        <h3>7. Browser Console Errors</h3>
        <p>Press F12 and check Console tab for errors</p>
        <button onclick="checkConsole()">Check Console</button>
        <div id="console-result"></div>
    </div>

    <!-- Load external resources -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.13.3/cdn.min.js" defer></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <script>
        function testJS() {
            document.getElementById('js-result').innerHTML = '✅ JavaScript is working!';
            document.getElementById('js-result').className = 'success';
        }
        
        function testAJAX() {
            fetch('test_frontend.php?api=test')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('ajax-result').innerHTML = '✅ AJAX working: ' + data;
                    document.getElementById('ajax-result').className = 'success';
                })
                .catch(error => {
                    document.getElementById('ajax-result').innerHTML = '❌ AJAX failed: ' + error;
                    document.getElementById('ajax-result').className = 'error';
                });
        }
        
        function checkConsole() {
            const hasErrors = window.console && console.error;
            document.getElementById('console-result').innerHTML = 
                hasErrors ? '✅ Console available - Check F12 for errors' : '❌ Console not available';
        }
        
        // Test CDN loading
        window.addEventListener('load', function() {
            setTimeout(function() {
                const alpine = window.Alpine;
                const fontAwesome = document.querySelector('.fas');
                
                let cdnStatus = '';
                if (alpine) cdnStatus += '✅ Alpine.js loaded<br>';
                else cdnStatus += '❌ Alpine.js failed to load<br>';
                
                if (fontAwesome && getComputedStyle(fontAwesome).fontFamily.includes('Font Awesome')) {
                    cdnStatus += '✅ Font Awesome loaded<br>';
                } else {
                    cdnStatus += '❌ Font Awesome failed to load<br>';
                }
                
                document.getElementById('cdn-test').innerHTML = cdnStatus;
            }, 2000);
        });
    </script>
</body>
</html>

<?php
// Handle API test request
if (isset($_GET['api']) && $_GET['api'] === 'test') {
    exit('API endpoint working');
}
?>

<?php
// simple_working_crm.php - Create this as a guaranteed working version
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Working CRM</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; 
            background: #f8fafc; 
            color: #334155; 
            line-height: 1.6;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { 
            background: white; 
            padding: 20px; 
            border-radius: 12px; 
            margin-bottom: 20px; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .content { 
            background: white; 
            padding: 20px; 
            border-radius: 12px; 
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
        }
        .nav { display: flex; gap: 20px; margin-bottom: 20px; }
        .nav-item { 
            padding: 10px 20px; 
            background: #e2e8f0; 
            border-radius: 8px; 
            cursor: pointer; 
            transition: all 0.2s;
        }
        .nav-item:hover, .nav-item.active { background: #3b82f6; color: white; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; color: #64748b; }
        tr:hover { background: #f8fafc; }
        .btn { 
            padding: 8px 16px; 
            background: #3b82f6; 
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn:hover { background: #2563eb; transform: translateY(-1px); }
        .btn-secondary { background: #6b7280; }
        .btn-secondary:hover { background: #4b5563; }
        .status { 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 12px; 
            font-weight: 500;
        }
        .status.active { background: #dcfce7; color: #166534; }
        .status.pending { background: #fef3c7; color: #92400e; }
        .status.inactive { background: #fee2e2; color: #991b1b; }
        .loading { 
            text-align: center; 
            padding: 40px; 
            color: #64748b; 
        }
        .message { 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
        }
        .success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .hidden { display: none; }
        .avatar {
            width: 32px;
            height: 32px;
            background: #3b82f6;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            margin-right: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>🚀 Simple CRM</h1>
                <p>Working CRM without complex dependencies</p>
            </div>
            <div>
                <button class="btn" onclick="refreshData()">🔄 Refresh</button>
                <button class="btn btn-secondary" onclick="testConnection()">🔌 Test API</button>
            </div>
        </div>

        <div class="content">
            <div class="nav">
                <div class="nav-item active" onclick="switchTab('customers', this)">👥 Customers</div>
                <div class="nav-item" onclick="switchTab('leads', this)">🎯 Leads</div>
                <div class="nav-item" onclick="switchTab('deals', this)">🤝 Deals</div>
                <div class="nav-item" onclick="switchTab('reports', this)">📊 Reports</div>
            </div>

            <div id="message-area"></div>
            <div id="loading-area" class="loading hidden">Loading data...</div>

            <!-- Customers Tab -->
            <div id="customers-tab">
                <h2>Customer Management</h2>
                <div id="customers-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Company</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="customers-body">
                            <!-- Data will be inserted here -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Other Tabs -->
            <div id="leads-tab" class="hidden">
                <h2>Lead Management</h2>
                <p>Lead management functionality ready for development.</p>
            </div>

            <div id="deals-tab" class="hidden">
                <h2>Deal Pipeline</h2>
                <p>Deal pipeline functionality ready for development.</p>
            </div>

            <div id="reports-tab" class="hidden">
                <h2>Reports & Analytics</h2>
                <p>Reporting functionality ready for development.</p>
            </div>
        </div>
    </div>

    <script>
        // Simple CRM without external dependencies
        let currentTab = 'customers';
        let customersData = [
            {
                id: 'CUST-001',
                name: 'John Smith',
                email: 'john@example.com',
                phone: '+1 (555) 123-4567',
                company: 'Tech Solutions Inc',
                status: 'active'
            },
            {
                id: 'CUST-002',
                name: 'Sarah Johnson',
                email: 'sarah@company.com',
                phone: '+1 (555) 234-5678',
                company: 'Digital Marketing Pro',
                status: 'active'
            },
            {
                id: 'CUST-003',
                name: 'Mike Wilson',
                email: 'mike@startup.io',
                phone: '+1 (555) 345-6789',
                company: 'Startup Innovations',
                status: 'pending'
            }
        ];

        function showMessage(message, type = 'success') {
            const messageArea = document.getElementById('message-area');
            messageArea.innerHTML = `<div class="message ${type}">${message}</div>`;
            setTimeout(() => {
                messageArea.innerHTML = '';
            }, 3000);
        }

        function showLoading(show = true) {
            const loading = document.getElementById('loading-area');
            loading.classList.toggle('hidden', !show);
        }

        function switchTab(tabName, element) {
            // Hide all tabs
            document.querySelectorAll('[id$="-tab"]').forEach(tab => {
                tab.classList.add('hidden');
            });
            
            // Remove active class from all nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.remove('hidden');
            element.classList.add('active');
            
            currentTab = tabName;
        }

        function renderCustomers() {
            const tbody = document.getElementById('customers-body');
            tbody.innerHTML = '';
            
            customersData.forEach(customer => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>
                        <div style="display: flex; align-items: center;">
                            <div class="avatar">${customer.name.charAt(0)}</div>
                            <div>
                                <div style="font-weight: 600;">${customer.name}</div>
                                <div style="font-size: 14px; color: #64748b;">${customer.id}</div>
                            </div>
                        </div>
                    </td>
                    <td>${customer.email}</td>
                    <td>${customer.phone}</td>
                    <td>${customer.company}</td>
                    <td><span class="status ${customer.status}">${customer.status}</span></td>
                    <td>
                        <button class="btn btn-secondary" style="padding: 4px 8px;" onclick="editCustomer('${customer.id}')">
                            ✏️ Edit
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        async function testConnection() {
            showLoading(true);
            try {
                const response = await fetch('api.php?action=status');
                const data = await response.json();
                
                if (data.status === 'OK') {
                    showMessage('✅ API connection successful!', 'success');
                } else {
                    showMessage('⚠️ API responded but with unexpected data', 'error');
                }
            } catch (error) {
                showMessage('❌ API connection failed: ' + error.message, 'error');
            } finally {
                showLoading(false);
            }
        }

        async function refreshData() {
            showLoading(true);
            try {
                // Try to fetch from API
                const response = await fetch('api.php?action=customers');
                const data = await response.json();
                
                if (data.data && Array.isArray(data.data)) {
                    customersData = data.data;
                    showMessage('✅ Data refreshed from API', 'success');
                } else {
                    showMessage('ℹ️ Using sample data - API not fully configured', 'error');
                }
            } catch (error) {
                showMessage('ℹ️ Using sample data - API not available', 'error');
            } finally {
                renderCustomers();
                showLoading(false);
            }
        }

        function editCustomer(customerId) {
            const customer = customersData.find(c => c.id === customerId);
            if (customer) {
                showMessage(`✏️ Edit functionality for ${customer.name} - Ready for implementation`, 'success');
            }
        }

        // Initialize the app
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Simple CRM initialized');
            renderCustomers();
            
            // Test API connection on startup
            setTimeout(testConnection, 1000);
        });
    </script>
</body>
</html>