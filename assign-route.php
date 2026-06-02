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
        
        $required_fields = ['aircraft_id', 'route_id', 'departure_datetime', 'arrival_datetime', 'ticket_price'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
        if (!empty($errors)) {
            Response::json(422, null, $errors);
        }
        
        // التأكد من وجود الطائرة والخط أولاً
        $chk1 = $db->prepare("SELECT aircraft_id FROM aircraft WHERE aircraft_id = ?");
        $chk1->execute([$data['aircraft_id']]);
        $chk2 = $db->prepare("SELECT route_id FROM routes WHERE route_id = ?");
        $chk2->execute([$data['route_id']]);

        if (!$chk1->fetch() || !$chk2->fetch()) {
            Response::json(404, ["message" => "Aircraft or Route resources do not exist."]);
        }
        
        $query = "INSERT INTO aircraft_routes (aircraft_id, route_id, departure_datetime, arrival_datetime, number_of_passengers, ticket_price) 
                  VALUES (:aircraft_id, :route_id, :departure_datetime, :arrival_datetime, :number_of_passengers, :ticket_price)";
                  
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':aircraft_id'          => $data['aircraft_id'],
            ':route_id'             => $data['route_id'],
            ':departure_datetime'   => $data['departure_datetime'],
            ':arrival_datetime'     => $data['arrival_datetime'],
            ':number_of_passengers' => $data['number_of_passengers'] ?? 0,
            ':ticket_price'         => $data['ticket_price']
        ]);
        
        Response::json(200, ["message" => "Aircraft successfully linked to the route!"]);
    }
    else {
        Response::json(400, ["message" => "HTTP Method not allowed."]);
    }
} catch (PDOException $e) {
    Response::json(500, ["message" => "Database Error: " . $e->getMessage()]);
}
