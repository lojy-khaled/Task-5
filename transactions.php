<?php
require_once 'Database.php';
require_once 'Response.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    $required = ['airline_id', 'transaction_type', 'amount', 'description'];
    $errors = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            $errors[] = "$field field missing.";
        }
    }

    if (!empty($errors)) {
        Response::json(422, null, $errors);
    }

    $type = ucfirst(strtolower($data['transaction_type']));
    if (!in_array($type, ['Buy', 'Sell'])) {
        Response::json(422, null, ["Transaction type must be either 'Buy' or 'Sell'."]);
    }

    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT current_balance FROM airlines WHERE airline_id = ? FOR UPDATE");
        $stmt->execute([$data['airline_id']]);
        $airline = $stmt->fetch();

        if (!$airline) {
            $db->rollBack();
            Response::json(404, ["message" => "Target airline not found."]);
        }

        $currentBalance = (float)$airline['current_balance'];
        $amount = (float)$data['amount'];

        if ($type === 'Sell') {
            $newBalance = $currentBalance + $amount; 
        } else {
            if ($currentBalance < $amount) {
                $db->rollBack();
                Response::json(400, ["message" => "Insufficient airline balance for this operational buy transaction."]);
            }
            $newBalance = $currentBalance - $amount; 

        $updateLog = $db->prepare("UPDATE airlines SET current_balance = ? WHERE airline_id = ?");
        $updateLog->execute([$newBalance, $data['airline_id']]);

        $insertLog = $db->prepare("INSERT INTO transactions (airline_id, transaction_type, amount, description, date) VALUES (?, ?, ?, ?, NOW())");
        $insertLog->execute([
            $data['airline_id'],
            $type,
            $amount,
            $data['description']
        ]);

        $db->commit();
        Response::json(200, ["message" => "Transaction completed and balancing updated successfully."]);

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        Response::json(500, ["message" => "Critical Processing Error: " . $e->getMessage()]);
    }
}

if ($method === 'GET' && isset($_SERVER['PATH_INFO']) && $_SERVER['PATH_INFO'] === '/summary') {
    try {
        $summaryQuery = "
            SELECT 
                SUM(CASE WHEN transaction_type = 'Sell' THEN amount ELSE 0 END) AS total_sales,
                SUM(CASE WHEN transaction_type = 'Buy' THEN amount ELSE 0 END) AS total_purchases,
                COUNT(transaction_id) as total_transactions
            FROM transactions";
        
        $statement = $db->query($summaryQuery);
        Response::json(200, $statement->fetch());
    } catch (Exception $e) {
        Response::json(500, ["message" => $e->getMessage()]);
    }
}