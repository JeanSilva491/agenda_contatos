<?php
//credenciais do banco de dados
$host = "localhost";
$user = "root";
$pass = "";
$db = "agenda_contatos";

// conectar no banco de dados
$conn = new mysqli($host, $user, $pass, $db );

// teste de conexão
if ($conn->connect_error) {
    die("Erro na conexão" . $conn ->connect_error);
}
