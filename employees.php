<?php
require_once 'Database.php';
require_once 'Response.php';
$database = new Database();
$db = $database->getConnection();


$method = $_SERVER['REQUEST_METHOD'];

try {
    
    if ($method === 'GET') {
        if (isset($_GET['name']) && !empty($_GET['name'])) {
            $searchName = "%" . $_GET['name'] . "%";
            
            $query = "SELECT * FROM employees WHERE name LIKE :search_name";
            $stmt = $db->prepare($query);
            $stmt->execute([':search_name' => $searchName]);
            
            $employees = $stmt->fetchAll();
            
            if (empty($employees)) {
                Response::json(404, ["message" => "No employees found matching that name."]);
            } else {
                Response::json(200, $employees); 
            }
        } else {
            $query = "SELECT * FROM employees";
            $stmt = $db->query($query);
            Response::json(200, $stmt->fetchAll());
        }
    }


    elseif ($method === 'POST') {
        $json_data = file_get_contents("php://input");
                $data = json_decode($json_data, true);
                $required_fields = ['name', 'birth_date', 'gender', 'position', 'airline_id'];
        $errors = [];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[] = "The field '$field' is required.";
            }
        }
                if (!empty($errors)) {
            Response::json(422, null, $errors);
        }
                $query = "INSERT INTO employees (name, birth_date, gender, position, airline_id) 
                  VALUES (:name, :birth_date, :gender, :position, :airline_id)";
                  
        $stmt = $db->prepare($query);
        
        $stmt->execute([
            ':name'       => $data['name'],
            ':birth_date' => $data['birth_date'],
            ':gender'     => $data['gender'],
            ':position'   => $data['position'],
            ':airline_id' => $data['airline_id'] 
        ]);
        
        Response::json(200, ["message" => "Employee added successfully!"]);
    }
        else {
        Response::json(400, ["message" => "HTTP Method not allowed on this endpoint."]);
    }

} catch (PDOException $e) {
    Response::json(500, ["message" => "Database Error: " . $e->getMessage()]);
} catch (Exception $e) {
    Response::json(500, ["message" => "General Error: " . $e->getMessage()]);
}