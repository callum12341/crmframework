<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/validation.php';

function handleLogin() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate input
        $validator = new Validator();
        $rules = [
            'email' => 'required|email',
            'password' => 'required|string'
        ];
        
        if (!$validator->validate($input, $rules)) {
            http_response_code(400);
            echo json_encode(['error' => 'Validation failed', 'details' => $validator->getErrors()]);
            return;
        }
        
        $db = Database::getInstance();
        $user = $db->fetch('SELECT * FROM users WHERE email = ?', [$input['email']]);
        
        if (!$user || !password_verify($input['password'], $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            return;
        }
        
        // Generate token
        $token = Auth::generateToken($user['id'], $user['email'], $user['role']);
        
        // Update last login (you might want to add this column)
        // $db->execute('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?', [$user['id']]);
        
        echo json_encode([
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Login failed']);
    }
}

function handleLogout() {
    // In a stateless JWT system, logout is handled client-side
    // But you might want to blacklist tokens here
    echo json_encode(['message' => 'Logged out successfully']);
}

function handleMe() {
    $user = Auth::requireAuth();
    
    try {
        $db = Database::getInstance();
        $userData = $db->fetch('SELECT id, name, email, role, created_at FROM users WHERE id = ?', [$user['user_id']]);
        
        if (!$userData) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }
        
        echo json_encode(['data' => $userData]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve user data']);
    }
}