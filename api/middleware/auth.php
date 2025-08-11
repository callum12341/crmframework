<?php
// api/middleware/auth.php - Authentication Middleware
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth {
    private static $secretKey;
    
    public static function init() {
        self::$secretKey = $_ENV['JWT_SECRET'] ?? 'your-secret-key-change-this';
    }
    
    public static function generateToken($userId, $email, $role = 'user') {
        $payload = [
            'iss' => $_ENV['APP_URL'] ?? 'localhost',
            'aud' => $_ENV['APP_URL'] ?? 'localhost',
            'iat' => time(),
            'exp' => time() + (24 * 60 * 60), // 24 hours
            'user_id' => $userId,
            'email' => $email,
            'role' => $role
        ];
        
        return JWT::encode($payload, self::$secretKey, 'HS256');
    }
    
    public static function verifyToken($token) {
        try {
            $decoded = JWT::decode($token, new Key(self::$secretKey, 'HS256'));
            return (array) $decoded;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public static function getAuthUser() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return false;
        }
        
        return self::verifyToken($matches[1]);
    }
    
    public static function requireAuth() {
        $user = self::getAuthUser();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentication required']);
            exit;
        }
        return $user;
    }
    
    public static function requireRole($roles) {
        $user = self::requireAuth();
        
        if (!in_array($user['role'], (array)$roles)) {
            http_response_code(403);
            echo json_encode(['error' => 'Insufficient permissions']);
            exit;
        }
        
        return $user;
    }
}

Auth::init();