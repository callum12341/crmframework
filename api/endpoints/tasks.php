<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/validation.php';

/**
 * Tasks API Endpoint
 * Routes handled by api/index.php via handleTasks()
 *
 * Query params supported on GET /tasks:
 *  - page (default 1), limit (default 25, max 100)
 *  - search (matches title/description)
 *  - status (open|in_progress|done|archived) or CSV list
 *  - priority (low|normal|high|urgent)
 *  - customer_id (int)
 *  - assigned_to (int user id placeholder)
 *  - sort (id,title,status,priority,due_date,created_at) default created_at
 *  - dir (asc|desc) default desc
 */
function handleTasks() {
    $method = $_SERVER['REQUEST_METHOD'];
    $id = $_GET['id'] ?? '';
    switch ($method) {
        case 'GET':
            if ($id !== '') {
                getTask((int)$id);
            } else {
                getTasks();
            }
            break;
        case 'POST':
            createTask();
            break;
        case 'PUT':
        case 'PATCH':
            if ($id === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Task id is required']);
                return;
            }
            updateTask((int)$id);
            break;
        case 'DELETE':
            if ($id === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Task id is required']);
                return;
            }
            deleteTask((int)$id);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function getTasks() {
    $db = Database::getInstance();

    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = min(100, max(1, (int)($_GET['limit'] ?? 25)));
    $offset = ($page - 1) * $limit;

    $search      = trim($_GET['search'] ?? '');
    $statusParam = trim($_GET['status'] ?? '');
    $priority    = trim($_GET['priority'] ?? '');
    $customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : null;
    $assigned_to = isset($_GET['assigned_to']) ? (int)$_GET['assigned_to'] : null;
    $due_before  = trim($_GET['due_before'] ?? '');
    $due_after   = trim($_GET['due_after'] ?? '');

    $allowedSort = ['id','title','status','priority','due_date','created_at'];
    $sort = in_array($_GET['sort'] ?? 'created_at', $allowedSort, true) ? $_GET['sort'] : 'created_at';
    $dir  = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

    $where = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[] = '(title LIKE ? OR description LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    if ($statusParam !== '') {
        $statuses = array_filter(array_map('trim', explode(',', $statusParam)));
        $in = implode(',', array_fill(0, count($statuses), '?'));
        $where[] = "status IN ($in)";
        foreach ($statuses as $s) $params[] = $s;
    }

    if ($priority !== '') {
        $where[] = 'priority = ?';
        $params[] = $priority;
    }

    if ($customer_id) {
        $where[] = 'customer_id = ?';
        $params[] = $customer_id;
    }

    if ($assigned_to) {
        $where[] = 'assigned_to = ?';
        $params[] = $assigned_to;
    }

    if ($due_before !== '') {
        $where[] = 'due_date IS NOT NULL AND due_date <= ?';
        $params[] = $due_before;
    }
    if ($due_after !== '') {
        $where[] = 'due_date IS NOT NULL AND due_date >= ?';
        $params[] = $due_after;
    }

    $whereSql = implode(' AND ', $where);

    // Total count
    $countSql = "SELECT COUNT(*) AS cnt FROM tasks WHERE $whereSql";
    $total = (int)$db->query($countSql, $params)->fetch()['cnt'];

    // Page data
    $sql = "SELECT * FROM tasks WHERE $whereSql ORDER BY $sort $dir LIMIT $limit OFFSET $offset";
    $rows = $db->query($sql, $params)->fetchAll();

    echo json_encode([
        'data' => $rows,
        'meta' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => (int)ceil($total / max(1,$limit))
        ]
    ]);
}

function getTask(int $id) {
    $db = Database::getInstance();
    $row = $db->query('SELECT * FROM tasks WHERE id = ?', [$id])->fetch();
    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Task not found']);
        return;
    }
    echo json_encode(['data' => $row]);
}

function createTask() {
    $db = Database::getInstance();
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) $input = $_POST;

    $required = ['title'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            http_response_code(422);
            echo json_encode(['error' => "Missing or empty field: $field"]);
            return;
        }
    }

    $title       = trim($input['title']);
    $description = trim($input['description'] ?? '');
    $status      = $input['status'] ?? 'open';
    $priority    = $input['priority'] ?? 'normal';
    $customer_id = isset($input['customer_id']) ? (int)$input['customer_id'] : null;
    $assigned_to = isset($input['assigned_to']) ? (int)$input['assigned_to'] : null;
    $due_date    = isset($input['due_date']) && $input['due_date'] !== '' ? $input['due_date'] : null;
    $created_by  = 1; // TODO: replace with auth user id

    $sql = 'INSERT INTO tasks (title, description, status, priority, customer_id, assigned_to, due_date, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    $params = [$title, $description, $status, $priority, $customer_id, $assigned_to, $due_date, $created_by];
    $db->execute($sql, $params);
    $id = (int)$db->lastInsertId();

    if (function_exists('logAudit')) {
        @logAudit($created_by, 'create', 'tasks', $id, null, $input);
    }

    echo json_encode(['message' => 'Task created', 'data' => ['id' => $id]]);
}

function updateTask(int $id) {
    $db = Database::getInstance();
    $existing = $db->query('SELECT * FROM tasks WHERE id = ?', [$id])->fetch();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['error' => 'Task not found']);
        return;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) $input = $_POST;

    $fields = ['title','description','status','priority','customer_id','assigned_to','due_date'];
    $set = [];
    $params = [];
    foreach ($fields as $f) {
        if (array_key_exists($f, $input)) {
            $set[] = "$f = ?";
            $params[] = ($f === 'customer_id' || $f === 'assigned_to') ? ( ($input[$f] === null || $input[$f] === '') ? null : (int)$input[$f] )
                        : $input[$f];
        }
    }
    if (!$set) {
        http_response_code(400);
        echo json_encode(['error' => 'No valid fields to update']);
        return;
    }
    $params[] = $id;
    $sql = 'UPDATE tasks SET ' . implode(', ', $set) . ', updated_at = CURRENT_TIMESTAMP WHERE id = ?';
    $db->execute($sql, $params);

    if (function_exists('logAudit')) {
        @logAudit(1, 'update', 'tasks', $id, $existing, $input);
    }

    echo json_encode(['message' => 'Task updated']);
}

function deleteTask(int $id) {
    $db = Database::getInstance();
    $existing = $db->query('SELECT * FROM tasks WHERE id = ?', [$id])->fetch();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['error' => 'Task not found']);
        return;
    }
    $db->execute('DELETE FROM tasks WHERE id = ?', [$id]);

    if (function_exists('logAudit')) {
        @logAudit(1, 'delete', 'tasks', $id, $existing, null);
    }

    echo json_encode(['message' => 'Task deleted']);
}
