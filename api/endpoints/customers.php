<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/validation.php';

function handleCustomersRequest($method, $id = '') {
    switch ($method) {
        case 'GET':
            if ($id) {
                getCustomer($id);
            } else {
                getCustomers();
            }
            break;
        case 'POST':
            createCustomer();
            break;
        case 'PUT':
            if ($id) {
                updateCustomer($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Customer ID required']);
            }
            break;
        case 'DELETE':
            if ($id) {
                deleteCustomer($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Customer ID required']);
            }
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function getCustomers() {
    try {
        $db = Database::getInstance();
        
        // Get query parameters for filtering and pagination
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 50);
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $sort = $_GET['sort'] ?? 'created_at';
        $order = $_GET['order'] ?? 'DESC';
        
        $offset = ($page - 1) * $limit;
        
        // Build WHERE clause
        $where = ['1 = 1'];
        $params = [];
        
        if ($search) {
            $where[] = '(name LIKE ? OR email LIKE ? OR company LIKE ?)';
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        if ($status) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Validate sort column
        $allowedSortColumns = ['id', 'name', 'email', 'company', 'status', 'created_at'];
        if (!in_array($sort, $allowedSortColumns)) {
            $sort = 'created_at';
        }
        
        $orderClause = $order === 'ASC' ? 'ASC' : 'DESC';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM customers WHERE {$whereClause}";
        $total = $db->fetch($countSql, $params)['total'];
        
        // Get customers
        $sql = "SELECT * FROM customers WHERE {$whereClause} ORDER BY {$sort} {$orderClause} LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $customers = $db->fetchAll($sql, $params);
        
        echo json_encode([
            'data' => $customers,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => (int)$total,
                'pages' => ceil($total / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve customers']);
    }
}

function getCustomer($id) {
    try {
        $db = Database::getInstance();
        $customer = $db->fetch('SELECT * FROM customers WHERE id = ?', [$id]);
        
        if (!$customer) {
            http_response_code(404);
            echo json_encode(['error' => 'Customer not found']);
            return;
        }
        
        echo json_encode(['data' => $customer]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve customer']);
    }
}

function createCustomer() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate input
        $validator = new Validator();
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'string|max:50',
            'company' => 'string|max:255',
            'status' => 'in:active,inactive,pending'
        ];
        
        if (!$validator->validate($input, $rules)) {
            http_response_code(400);
            echo json_encode(['error' => 'Validation failed', 'details' => $validator->getErrors()]);
            return;
        }
        
        $db = Database::getInstance();
        
        // Check if email already exists
        $existing = $db->fetch('SELECT id FROM customers WHERE email = ?', [$input['email']]);
        if ($existing) {
            http_response_code(409);
            echo json_encode(['error' => 'Email already exists']);
            return;
        }
        
        // Generate customer ID
        $customerId = 'CUST-' . strtoupper(substr(uniqid(), -6));
        
        // Insert customer
        $sql = 'INSERT INTO customers (id, name, email, phone, company, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $params = [
            $customerId,
            $input['name'],
            $input['email'],
            $input['phone'] ?? null,
            $input['company'] ?? null,
            $input['status'] ?? 'active',
            1 // TODO: Get from authenticated user
        ];
        
        $db->execute($sql, $params);
        
        // Get the created customer
        $customer = $db->fetch('SELECT * FROM customers WHERE id = ?', [$customerId]);
        
        // Log the action
        logAudit(1, 'create', 'customers', $customerId, null, $customer);
        
        http_response_code(201);
        echo json_encode(['data' => $customer]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create customer']);
    }
}

function updateCustomer($id) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $db = Database::getInstance();
        
        // Check if customer exists
        $existing = $db->fetch('SELECT * FROM customers WHERE id = ?', [$id]);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['error' => 'Customer not found']);
            return;
        }
        
        // Validate input
        $validator = new Validator();
        $rules = [
            'name' => 'string|max:255',
            'email' => 'email|max:255',
            'phone' => 'string|max:50',
            'company' => 'string|max:255',
            'status' => 'in:active,inactive,pending'
        ];
        
        if (!$validator->validate($input, $rules)) {
            http_response_code(400);
            echo json_encode(['error' => 'Validation failed', 'details' => $validator->getErrors()]);
            return;
        }
        
        // Build update query
        $updateFields = [];
        $params = [];
        
        foreach (['name', 'email', 'phone', 'company', 'status'] as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "{$field} = ?";
                $params[] = $input[$field];
            }
        }
        
        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid fields to update']);
            return;
        }
        
        $updateFields[] = 'updated_at = CURRENT_TIMESTAMP';
        $params[] = $id;
        
        $sql = 'UPDATE customers SET ' . implode(', ', $updateFields) . ' WHERE id = ?';
        $db->execute($sql, $params);
        
        // Get the updated customer
        $customer = $db->fetch('SELECT * FROM customers WHERE id = ?', [$id]);
        
        // Log the action
        logAudit(1, 'update', 'customers', $id, $existing, $customer);
        
        echo json_encode(['data' => $customer]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update customer']);
    }
}

function deleteCustomer($id) {
    try {
        $db = Database::getInstance();
        
        // Check if customer exists
        $existing = $db->fetch('SELECT * FROM customers WHERE id = ?', [$id]);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['error' => 'Customer not found']);
            return;
        }
        
        // Soft delete (you might want to implement this instead)
        $result = $db->execute('DELETE FROM customers WHERE id = ?', [$id]);
        
        if ($result === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Customer not found']);
            return;
        }
        
        // Log the action
        logAudit(1, 'delete', 'customers', $id, $existing, null);
        
        echo json_encode(['message' => 'Customer deleted successfully']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete customer']);
    }
}