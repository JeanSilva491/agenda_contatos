<?php
require_once "conexao.php";

// Guardando os valores dos inputs em variaveis
$email = $_POST["email"];
$senha = sha1($_POST["senha"]);
$confirmacao_senha = sha1($_POST["confirmacao_senha"]);

if ($senha === $confirmacao_senha) {
    // Query SQL de inserção no banco de dados
    $sql = "INSERT INTO usuarios (email, senha) VALUES ('$email', '$senha')";

    // Se deu certo, volta para a tela de cadastro
    // Senão, exibe mensagem de erro na tela
    if ($conn->query($sql)) {
        header('Location: index.html');
    } else {
        echo "Deu erro: " . $conn->error;
    }
} else {
    // Redireciona de volta com um aviso na URL
    header('Location: cadastrar.html?erro=senhas_diferentes');
    exit();
}
?>