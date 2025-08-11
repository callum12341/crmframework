<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/validation.php';

function handleLeadsRequest($method, $id = '') {
    switch ($method) {
        case 'GET':
            if ($id) {
                getLead($id);
            } else {
                getLeads();
            }
            break;
        case 'POST':
            createLead();
            break;
        case 'PUT':
            if ($id) {
                updateLead($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Lead ID required']);
            }
            break;
        case 'DELETE':
            if ($id) {
                deleteLead($id);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Lead ID required']);
            }
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function getLeads() {
    try {
        $db = Database::getInstance();
        
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 50);
        $status = $_GET['status'] ?? '';
        $source = $_GET['source'] ?? '';
        
        $offset = ($page - 1) * $limit;
        $where = ['1 = 1'];
        $params = [];
        
        if ($status) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        
        if ($source) {
            $where[] = 'source = ?';
            $params[] = $source;
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Get total count
        $total = $db->fetch("SELECT COUNT(*) as total FROM leads WHERE {$whereClause}", $params)['total'];
        
        // Get leads with assigned user info
        $sql = "SELECT l.*, u.name as assigned_name 
                FROM leads l 
                LEFT JOIN users u ON l.assigned_to = u.id 
                WHERE {$whereClause} 
                ORDER BY l.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $leads = $db->fetchAll($sql, $params);
        
        echo json_encode([
            'data' => $leads,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => (int)$total,
                'pages' => ceil($total / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve leads']);
    }
}

function createLead() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate input
        $validator = new Validator();
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'string|max:50',
            'company' => 'string|max:255',
            'source' => 'string|max:100',
            'status' => 'in:new,contacted,qualified,converted,lost',
            'value' => 'numeric'
        ];
        
        if (!$validator->validate($input, $rules)) {
            http_response_code(400);
            echo json_encode(['error' => 'Validation failed', 'details' => $validator->getErrors()]);
            return;
        }
        
        $db = Database::getInstance();
        
        $sql = 'INSERT INTO leads (name, email, phone, company, source, status, value, notes, assigned_to) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
        
        $params = [
            $input['name'],
            $input['email'],
            $input['phone'] ?? null,
            $input['company'] ?? null,
            $input['source'] ?? null,
            $input['status'] ?? 'new',
            $input['value'] ?? null,
            $input['notes'] ?? null,
            $input['assigned_to'] ?? null
        ];
        
        $db->execute($sql, $params);
        $leadId = $db->lastInsertId();
        
        // Get the created lead
        $lead = $db->fetch('SELECT * FROM leads WHERE id = ?', [$leadId]);
        
        logAudit(1, 'create', 'leads', $leadId, null, $lead);
        
        http_response_code(201);
        echo json_encode(['data' => $lead]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create lead']);
    }
}