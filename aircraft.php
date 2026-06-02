<?php
require_once 'Database.php';
require_once 'Response.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $query = "SELECT * FROM aircraft";
        $stmt = $db->query($query);
        $aircrafts = $stmt->fetchAll();
        Response::json(200, $aircrafts); 
    }
    elseif ($method === 'POST') {
        $json_data = file_get_contents("php://input");
        $data = json_decode($json_data, true);
        $required_fields = ['model', 'capacity', 'airline_id'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
        
        if (!empty($errors)) {
            Response::json(422, null, $errors); 
        }
        
        $query = "INSERT INTO aircraft (model, capacity, airline_id) 
                  VALUES (:model, :capacity, :airline_id)";
                  
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':model'      => $data['model'],
            ':capacity'   => $data['capacity'],
            ':airline_id' => $data['airline_id'] 
        ]);
        
        Response::json(200, ["message" => "Aircraft added successfully!"]);
    } else {
        Response::json(400, ["message" => "HTTP Method not allowed."]);
    }
} catch (PDOException $e) {
    Response::json(500, ["message" => "Database Error: " . $e->getMessage()]);
}
