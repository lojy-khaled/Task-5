<?php
class Response {
    public static function json($code, $data = null, $errors = null) {
        header("Content-Type: application/json; charset=UTF-8");
        http_response_code($code);
        
        $response = ["status" => $code];
        if ($data !== null) $response["data"] = $data;
        if ($errors !== null) $response["errors"] = $errors;
        
        echo json_encode($response);
        exit();
    }
}