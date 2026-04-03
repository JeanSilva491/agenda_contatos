<?php
session_start();
require "conexao.php";

$email = $_POST['email'];
$senha = sha1($_POST['password']);

// 1. Primeiro busca só pelo email
$sql = "SELECT * FROM usuarios WHERE email = '$email'";
$resultado = mysqli_query($conn, $sql);

if (mysqli_num_rows($resultado) == 0) {
    // Email não existe no banco
    header("Location: index.html?erro=email_nao_encontrado");
    exit();
}

// 2. Email existe — agora verifica a senha
$usuario = mysqli_fetch_object($resultado);

if ($usuario->senha !== $senha) {
    // Senha está errada
    header("Location: index.html?erro=senha_incorreta");
    exit();
}

// 3. Tudo certo — faz login
$_SESSION['logado'] = true;
header("Location: index.php");
exit();
?>