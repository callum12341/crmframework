-- Sample Users (password is 'password123' for all)
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@crm.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Sales Manager', 'manager@crm.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager'),
('Sales Rep', 'sales@crm.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Sample Customers
INSERT INTO customers (id, name, email, phone, company, status, address, notes, created_by) VALUES
('CUST-001', 'John Smith', 'john.smith@techsolutions.com', '+1-555-0101', 'Tech Solutions Inc', 'active', '123 Tech Street, Silicon Valley, CA 94000', 'High-value customer, prefers email communication', 1),
('CUST-002', 'Sarah Johnson', 'sarah@digitalmarketing.pro', '+1-555-0102', 'Digital Marketing Pro', 'active', '456 Marketing Ave, Austin, TX 73301', 'Monthly retainer client, very responsive', 1),
('CUST-003', 'Mike Wilson', 'mike.wilson@startup.io', '+1-555-0103', 'Startup Innovations', 'pending', '789 Innovation Blvd, Seattle, WA 98101', 'New startup, potential for growth', 2),
('CUST-004', 'Emma Davis', 'emma@consulting.net', '+1-555-0104', 'Davis Consulting', 'active', '321 Business Row, Chicago, IL 60601', 'Long-term client, excellent payment history', 1),
('CUST-005', 'Robert Brown', 'rob@manufacturing.com', '+1-555-0105', 'Brown Manufacturing', 'inactive', '654 Industrial Way, Detroit, MI 48201', 'Contract ended, possible renewal next year', 2);

-- Sample Leads
INSERT INTO leads (name, email, phone, company, source, status, value, notes, assigned_to) VALUES
('Alice Thompson', 'alice@potential.com', '+1-555-0201', 'Potential Corp', 'website', 'new', 5000.00, 'Downloaded whitepaper, interested in enterprise solution', 2),
('Bob Martinez', 'bob@prospect.net', '+1-555-0202', 'Prospect LLC', 'referral', 'contacted', 7500.00, 'Referred by existing customer, scheduled demo', 3),
('Carol White', 'carol@leadorg.org', '+1-555-0203', 'Lead Organization', 'social', 'qualified', 10000.00, 'Very engaged on LinkedIn, budget confirmed', 2),
('David Lee', 'david@newbiz.biz', '+1-555-0204', 'New Business Solutions', 'cold_call', 'contacted', 3000.00, 'Interested but needs approval from board', 3),
('Eva Rodriguez', 'eva@growth.co', '+1-555-0205', 'Growth Company', 'trade_show', 'new', 12000.00, 'Met at trade show, requested follow-up', 2);

-- Sample Deals
INSERT INTO deals (title, customer_id, value, stage, probability, expected_close_date, notes, assigned_to) VALUES
('Tech Solutions - CRM Implementation', 'CUST-001', 25000.00, 'proposal', 75, '2025-09-15', 'Proposal submitted, waiting for decision', 2),
('Digital Marketing - Annual License', 'CUST-002', 18000.00, 'negotiation', 90, '2025-08-30', 'Price negotiations ongoing, very likely to close', 1),
('Startup Innovations - Pilot Project', 'CUST-003', 8000.00, 'qualification', 50, '2025-10-01', 'Pilot project to prove value before full implementation', 3),
('Davis Consulting - Expansion', 'CUST-004', 35000.00, 'prospecting', 25, '2025-11-15', 'Expansion of current services, early stage', 2),
('Manufacturing Integration', 'CUST-005', 45000.00, 'closed_lost', 0, '2025-07-01', 'Lost to competitor, price was main factor', 3);

-- Sample Tasks
INSERT INTO tasks (title, description, type, priority, status, due_date, customer_id, deal_id, assigned_to, created_by) VALUES
('Call John Smith', 'Follow up on CRM implementation proposal