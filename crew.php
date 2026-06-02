<?php
require_once 'Database.php';
require_once 'Response.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $query = "SELECT * FROM crews";
        $stmt = $db->query($query);
        Response::json(200, $stmt->fetchAll());
    }
    elseif ($method === 'POST') {
        $json_data = file_get_contents("php:input");
        $data = json_decode($json_data, true);
        
        $required_fields = ['aircraft_id', 'major_pilot', 'assistant_pilot', 'hostess_1', 'hostess_2'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
        
        if (!empty($errors)) {
            Response::json(422, null, $errors);
        }
        
        $query = "INSERT INTO crews (aircraft_id, major_pilot, assistant_pilot, hostess_1, hostess_2) 
                  VALUES (:aircraft_id, :major_pilot, :assistant_pilot, :hostess_1, :hostess_2)";
                  
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':aircraft_id'     => $data['aircraft_id'], 
            ':major_pilot'     => $data['major_pilot'], 
            ':assistant_pilot' => $data['assistant_pilot'],
            ':hostess_1'       => $data['hostess_1'],
            ':hostess_2'       => $data['hostess_2']
        ]);
        
        Response::json(200, ["message" => "Crew assigned to aircraft successfully!"]);
    } else {
        Response::json(400, ["message" => "HTTP Method not allowed."]);
    }
} catch (PDOException $e) {
    Response::json(500, ["message" => "Database Error: " . $e->getMessage()]);
}