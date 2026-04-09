<?php
// api.php - Backend adaptado para Farmacias Cruz Azul
// Recibe JSON desde fetch(), se conecta a MariaDB privada y responde en JSON.

header('Content-Type: application/json');

// ══════════════════════════════════════════
// CONFIGURACIÓN DE MARIADB (Cambia los datos)
// ══════════════════════════════════════════
$host     = "10.0.130.89"; // Ej: 10.0.130.89
$db       = "inventario";
$user     = "root";
$password = "1234";

// ══════════════════════════════════════════
// CONEXIÓN A LA BASE DE DATOS
// ══════════════════════════════════════════
$conn = new mysqli($host, $user, $password, $db);

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Error de conexión a la BD: " . $conn->connect_error]);
    exit();
}

$metodo = $_SERVER['REQUEST_METHOD'];

// ══════════════════════════════════════════
// RUTA: POST (Insertar Producto)
// ══════════════════════════════════════════
if ($metodo === 'POST') {
    // PHP recibe JSON desde fetch(), hay que decodificarlo
    $inputJSON = file_get_contents('php://input');
    $datos = json_decode($inputJSON, TRUE);

    if (!$datos) {
        echo json_encode(["success" => false, "message" => "Cuerpo de solicitud vacío o JSON inválido"]);
        exit();
    }

    $id          = $conn->real_escape_string(trim($datos['id']));
    $nombre      = $conn->real_escape_string(trim($datos['nombre']));
    $descripcion = $conn->real_escape_string(trim($datos['descripcion']));
    $cantidad    = intval($datos['cantidad']);
    $precio      = floatval($datos['precio']);

    if (empty($id) || empty($nombre) || !isset($datos['cantidad']) || !isset($datos['precio'])) {
        echo json_encode(["success" => false, "message" => "Faltan campos obligatorios"]);
        exit();
    }

    // Insertar (o actualizar si el ID ya existe, replicando el ON DUPLICATE KEY del Python)
    $sql = "INSERT INTO productos (id, nombre, descripcion, cantidad, precio) 
            VALUES ('$id', '$nombre', '$descripcion', $cantidad, $precio)
            ON DUPLICATE KEY UPDATE 
            nombre='$nombre', descripcion='$descripcion', cantidad=$cantidad, precio=$precio";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["success" => true, "message" => "Producto registrado correctamente", "id" => $id]);
    } else {
        echo json_encode(["success" => false, "message" => "Error al guardar en la BD: " . $conn->error]);
    }
} 
// ══════════════════════════════════════════
// RUTA: GET (Listar Productos)
// ══════════════════════════════════════════
elseif ($metodo === 'GET') {
    $sql = "SELECT id, nombre, descripcion, cantidad, precio, DATE_FORMAT(creado_en, '%Y-%m-%d %H:%i') AS creado_en FROM productos ORDER BY creado_en DESC";
    $result = $conn->query($sql);
    
    $productos = [];
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
    }
    
    echo json_encode([
        "success" => true,
        "total" => count($productos),
        "productos" => $productos
    ]);
} 
else {
    echo json_encode(["success" => false, "message" => "Método no soportado"]);
}

$conn->close();
?>