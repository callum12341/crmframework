<?php
function handleWebhook($type) {
    // Verify webhook signature
    if (!verifyWebhookSignature()) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($type) {
        case 'customer':
            handleCustomerWebhook($input);
            break;
        case 'lead':
            handleLeadWebhook($input);
            break;
        case 'payment':
            handlePaymentWebhook($input);
            break;
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Webhook type not found']);
    }
}

function verifyWebhookSignature() {
    $signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
    $payload = file_get_contents('php://input');
    $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $_ENV['WEBHOOK_SECRET'] ?? 'secret');
    
    return hash_equals($expectedSignature, $signature);
}

function handleCustomerWebhook($data) {
    try {
        // Process customer webhook
        switch ($data['event']) {
            case 'customer.created':
                // Handle new customer from external source
                processExternalCustomer($data['customer']);
                break;
            case 'customer.updated':
                // Handle customer update
                updateCustomerFromWebhook($data['customer']);
                break;
        }
        
        echo json_encode(['status' => 'processed']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Webhook processing failed']);
    }
}

function processExternalCustomer($customerData) {
    $db = Database::getInstance();
    
    // Check if customer already exists
    $existing = $db->fetch('SELECT id FROM customers WHERE email = ?', [$customerData['email']]);
    
    if (!$existing) {
        // Create new customer
        $customerId = 'CUST-' . strtoupper(substr(uniqid(), -6));
        
        $sql = 'INSERT INTO customers (id, name, email, phone, company, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $params = [
            $customerId,
            $customerData['name'],
            $customerData['email'],
            $customerData['phone'] ?? null,
            $customerData['company'] ?? null,
            'active',
            null // External source
        ];
        
        $db->execute($sql, $params);
    }
}