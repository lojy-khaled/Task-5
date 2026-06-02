<?php
require_once 'Database.php';
require_once 'Response.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $stmt = $db->prepare("SELECT * FROM airlines WHERE airline_id = ?");
            $stmt->execute([$_GET['id']]);
            $airline = $stmt->fetch();
            
            if ($airline) {
                Response::json(200, $airline);
            } else {
                Response::json(404, ["message" => "Airline not found."]);
            }
        } elseif (isset($_GET['name'])) {
            $stmt = $db->prepare("SELECT * FROM airlines WHERE airline_name LIKE ?");
            $stmt->execute(["%" . $_GET['name'] . "%"]);
            Response::json(200, $stmt->fetchAll());
        } else {
            $stmt = $db->query("SELECT * FROM airlines");
            Response::json(200, $stmt->fetchAll());
        }
    } 
    elseif ($method === 'POST') {
        $json_data = file_get_contents("php://input");
        $data = json_decode($json_data, true);
        
        $required_fields = ['airline_name', 'address', 'contact_person', 'phone_number'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
        
        if (!empty($errors)) {
            Response::json(422, null, $errors); 
        }
        
        $query = "INSERT INTO airlines (airline_name, address, contact_person, phone_number, current_balance) 
                  VALUES (:airline_name, :address, :contact_person, :phone_number, :current_balance)";
                  
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':airline_name'   => $data['airline_name'],
            ':address'        => $data['address'],
            ':contact_person' => $data['contact_person'],
            ':phone_number'   => $data['phone_number'],
            ':current_balance'=> $data['current_balance'] ?? 0.00
        ]);
        
        Response::json(200, ["message" => "Airline added successfully!"]);
    } else {
        Response::json(400, ["message" => "HTTP Method not allowed."]);
    }
} catch (Exception $e) {
    Response::json(500, ["message" => $e->getMessage()]);
}