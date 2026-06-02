<?php
require_once 'Database.php';
require_once 'Response.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $query = "SELECT * FROM aircraft_routes";
        $stmt = $db->query($query);
        $aircraft_routes = $stmt->fetchAll();

        Response::json(200, $aircraft_routes);
    }
    elseif ($method === 'POST') {
    
        $json_data = file_get_contents("php://input");
        $data = json_decode($json_data, true);
        $required_fields = ['aircraft_id', 'route_id'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
        if (!empty($errors)) {
            Response::json(422, null, $errors);
        }
        
        $query = "INSERT INTO aircraft_routes (aircraft_id, route_id) 
                  VALUES (:aircraft_id, :route_id)";
                  
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            ':aircraft_id' => $data['aircraft_id'],
            ':route_id'    => $data['route_id']   
        ]);
        
        Response::json(200, ["message" => "Aircraft successfully linked to the route!"]);
    }
    else {
        Response::json(400, ["message" => "HTTP Method not allowed on this endpoint."]);
    }

} catch (PDOException $e) {
    Response::json(500, ["message" => "Database Error: " . $e->getMessage()]);
} catch (Exception $e) {
    Response::json(500, ["message" => "General Error: " . $e->getMessage()]);
}