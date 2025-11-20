<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// VERIFICAR TOKEN
$headers = getallheaders();
if (!isset($headers["Authorization"])) {
    http_response_code(401);
    echo json_encode(["error" => "Token não enviado"]);
    exit;
}

$token = str_replace("Bearer ", "", $headers["Authorization"]);

if ($token !== "admintoken123") {
    http_response_code(401);
    echo json_encode(["error" => "Token inválido"]);
    exit;
}

// VERIFICAR ARQUIVO
if (!isset($_FILES["file"])) {
    echo json_encode(["error" => "Nenhuma imagem enviada"]);
    exit;
}

$arquivo = $_FILES["file"];
$extensao = strtolower(pathinfo($arquivo["name"], PATHINFO_EXTENSION));

$permitidos = ["jpg", "jpeg", "png"];

if (!in_array($extensao, $permitidos)) {
    echo json_encode(["error" => "Formato não permitido"]);
    exit;
}

$nomeFinal = uniqid() . "." . $extensao;
$caminho = "../uploads/" . $nomeFinal;

// GARANTIR DIRETÓRIO
if (!is_dir("../uploads")) {
    mkdir("../uploads", 0777, true);
}

if (move_uploaded_file($arquivo["tmp_name"], $caminho)) {
    echo json_encode(["success" => true, "url" => "/uploads/" . $nomeFinal]);
} else {
    echo json_encode(["error" => "Falha ao salvar imagem"]);
}
?>
