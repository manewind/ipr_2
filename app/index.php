<?php
header("Content-Type: application/json; charset=UTF-8");

require_once 'config/Database.php';
require_once 'config/Auth.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, X-API-Key, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

$database = new Database();
$db = $database->getConnection();
$auth = new Auth();

$apiKey = $auth->getApiKeyFromHeader();

if (!$auth->authenticate($apiKey)) {
    http_response_code(401);
    echo json_encode(["message" => "Unauthorized. Invalid or missing API key."]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);
$path_parts = explode('/', $path);

$id = null;
if (isset($path_parts[3]) && is_numeric($path_parts[3])) {
    $id = (int)$path_parts[3];
}

try {
    switch ($method) {
        case 'GET':
            if ($id) {
                getTransaction($id);
            } else {
                getTransactions();
            }
            break;
        
        case 'POST':
            createTransaction();
            break;
        
        case 'PUT':
            if ($id) {
                updateTransaction($id);
            } else {
                throw new Exception("ID required for update");
            }
            break;
        
        case 'DELETE':
            if ($id) {
                deleteTransaction($id);
            } else {
                throw new Exception("ID required for delete");
            }
            break;
        
        default:
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => $e->getMessage()]);
}

function getTransactions() {
    global $db;
    
    $query = "SELECT * FROM transactions ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $transactions = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $transactions[] = [
            'id' => (int)$row['id'],
            'order_id' => (int)$row['order_id'],
            'amount' => (float)$row['amount'],
            'payment_method' => $row['payment_method'],
            'status' => $row['status'],
            'created_at' => $row['created_at']
        ];
    }
    
    echo json_encode($transactions);
}

function getTransaction($id) {
    global $db;
    
    $query = "SELECT * FROM transactions WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(["message" => "Transaction not found"]);
        return;
    }
    
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $transaction = [
        'id' => (int)$row['id'],
        'order_id' => (int)$row['order_id'],
        'amount' => (float)$row['amount'],
        'payment_method' => $row['payment_method'],
        'status' => $row['status'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at']
    ];
    
    echo json_encode($transaction);
}

function createTransaction() {
    global $db;
    
    $data = json_decode(file_get_contents("php://input"), true);
    
    $required = ['order_id', 'amount', 'payment_method', 'status'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            http_response_code(400);
            echo json_encode(["message" => "Missing required field: $field"]);
            return;
        }
    }
    
    $order_id = (int)$data['order_id'];
    $amount = (float)$data['amount'];
    $payment_method = htmlspecialchars(strip_tags($data['payment_method']));
    $status = htmlspecialchars(strip_tags($data['status']));
    
    $query = "INSERT INTO transactions (order_id, amount, payment_method, status) 
              VALUES (:order_id, :amount, :payment_method, :status)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':amount', $amount);
    $stmt->bindParam(':payment_method', $payment_method);
    $stmt->bindParam(':status', $status);
    
    if ($stmt->execute()) {
        $lastId = $db->lastInsertId();
        http_response_code(201);
        echo json_encode([
            "message" => "Transaction created successfully",
            "id" => $lastId
        ]);
    } else {
        throw new Exception("Unable to create transaction");
    }
}

function updateTransaction($id) {
    global $db;
    
    $checkQuery = "SELECT id FROM transactions WHERE id = :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();
    
    if ($checkStmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(["message" => "Transaction not found"]);
        return;
    }
    
    $data = json_decode(file_get_contents("php://input"), true);
    
    $fields = [];
    $params = [':id' => $id];
    
    if (isset($data['order_id'])) {
        $fields[] = "order_id = :order_id";
        $params[':order_id'] = (int)$data['order_id'];
    }
    if (isset($data['amount'])) {
        $fields[] = "amount = :amount";
        $params[':amount'] = (float)$data['amount'];
    }
    if (isset($data['payment_method'])) {
        $fields[] = "payment_method = :payment_method";
        $params[':payment_method'] = htmlspecialchars(strip_tags($data['payment_method']));
    }
    if (isset($data['status'])) {
        $fields[] = "status = :status";
        $params[':status'] = htmlspecialchars(strip_tags($data['status']));
    }
    
    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(["message" => "No fields to update"]);
        return;
    }
    
    $query = "UPDATE transactions SET " . implode(', ', $fields) . " WHERE id = :id";
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => &$value) {
        $stmt->bindParam($key, $value);
    }
    
    if ($stmt->execute()) {
        echo json_encode(["message" => "Transaction updated successfully"]);
    } else {
        throw new Exception("Unable to update transaction");
    }
}

function deleteTransaction($id) {
    global $db;
    
    $query = "DELETE FROM transactions WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(["message" => "Transaction deleted successfully"]);
        } else {
            http_response_code(404);
            echo json_encode(["message" => "Transaction not found"]);
        }
    } else {
        throw new Exception("Unable to delete transaction");
    }
}
?>
