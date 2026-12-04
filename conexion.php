<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Pon tu contraseña de MySQL en XAMPP si tienes una
$db   = 'asesoria_bot_up';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('Error de conexión a MySQL: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');