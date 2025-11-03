<?php
session_start();
include 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['novo_nome'])) {
    $usuario_id = intval($_SESSION['usuario_id']);
    $novo_nome = trim($_POST['novo_nome']);

    if (empty($novo_nome)) {
        header("Location: perfil.php?erro=nome_vazio");
        exit();
    }
    
    // Preparar a consulta para atualizar o nome do usuário
    $stmt = $conexao->prepare("UPDATE usuarios SET nome = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("si", $novo_nome, $usuario_id);
        if ($stmt->execute()) {
            $_SESSION['usuario_nome'] = $novo_nome; // Atualiza a sessão
            header("Location: perfil.php?sucesso=nome_atualizado");
        } else {
            header("Location: perfil.php?erro=db_erro");
        }
        $stmt->close();
    } else {
        header("Location: perfil.php?erro=stmt_erro");
    }
    exit();
} else {
    header("Location: perfil.php");
    exit();
}
?>
