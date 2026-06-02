<?php
require_once 'Database.php';
require_once 'Response.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $query = "SELECT * FROM routes";
        $stmt = $db->query($query);
        $routes = $stmt->fetchAll();
        
        Response::json(200, $routes);
    }
    elseif ($method === 'POST') {
        $json_data = file_get_contents("php://input");
        $data = json_decode($json_data, true);
        
        $required_fields = ['departure_location', 'arrival_location', 'distance'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
        
        if (!empty($errors)) {
            Response::json(422, null, $errors);
        }
        $query = "INSERT INTO routes (departure_location, arrival_location, distance) 
                  VALUES (:departure, :arrival, :distance)";
                  
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            ':departure' => $data['departure_location'],
            ':arrival'   => $data['arrival_location'],
            ':distance'  => $data['distance']
        ]);
        
        Response::json(200, ["message" => "Route created successfully!"]);
    }
    
    else {
        Response::json(400, ["message" => "HTTP Method not allowed."]);
    }

} catch (PDOException $e) {
    Response::json(500, ["message" => "Database Error: " . $e->getMessage()]);
}