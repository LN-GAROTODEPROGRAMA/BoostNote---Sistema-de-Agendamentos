<?php
session_start();
include 'conexao.php'; // Certifique-se de que este arquivo conecta corretamente ao banco de dados

// 1. Redirecionamento de segurança
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['avatar'])) {
    $usuario_id = $_SESSION['usuario_id'];
    $arquivo = $_FILES['avatar'];

    // Variáveis de arquivo
    $avatar_original = $arquivo['name'];
    $avatar_temp = $arquivo['tmp_name'];
    $avatar_erro = $arquivo['error'];
    $avatar_tamanho = $arquivo['size'];
    $pasta_destino = 'uploads/avatares/';
    $extensao = strtolower(pathinfo($avatar_original, PATHINFO_EXTENSION));

    // Validações de segurança
    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
    $limite_tamanho = 2000000; // 2MB

    // 2. Tratamento de Erro de Upload Inicial
    if ($avatar_erro !== UPLOAD_ERR_OK) {
        // Códigos de erro PHP
        if ($avatar_erro == UPLOAD_ERR_INI_SIZE || $avatar_erro == UPLOAD_ERR_FORM_SIZE) {
             $mensagem = "O arquivo excede o limite permitido pelo servidor/formulário. Limite: 2MB.";
        } else {
             $mensagem = "Erro desconhecido durante o upload do arquivo. Código: " . $avatar_erro;
        }
    } elseif (!in_array($extensao, $extensoes_permitidas)) {
        $mensagem = "Tipo de arquivo não permitido. Apenas JPG, JPEG, PNG e GIF são aceitos.";
    } elseif ($avatar_tamanho > $limite_tamanho) { 
        $mensagem = "O arquivo é muito grande. O limite é de 2MB.";
    } else {
        // 3. Processamento do arquivo
        if (!is_dir($pasta_destino)) {
            mkdir($pasta_destino, 0777, true);
        }

        // Gera um nome único para o arquivo
        $avatar_final = uniqid() . '.' . $extensao;
        $caminho_completo = $pasta_destino . $avatar_final;

        if (move_uploaded_file($avatar_temp, $caminho_completo)) {
            // 4. Atualiza o caminho no banco de dados
            $stmt = $conexao->prepare("UPDATE usuarios SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $avatar_final, $usuario_id);
            
            if ($stmt->execute()) {
                $mensagem = "Avatar atualizado com sucesso!";
            } else {
                $mensagem = "Erro ao salvar no banco de dados: " . $conexao->error;
            }
            $stmt->close();
        } else {
            $mensagem = "Erro fatal ao mover o arquivo para o destino final. Verifique as permissões da pasta 'uploads/avatares/'.";
        }
    }
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atualizar Avatar - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes gradientBG {
            0% {background-position: 0% 50%;}
            50% {background-position: 100% 50%;}
            100% {background-position: 0% 50%;}
        }
        body { font-family: 'Inter', sans-serif; }
        .animate-\[gradientBG_15s_ease-infinite\] {
            animation: gradientBG 15s ease infinite;
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease-infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-lg w-full text-center shadow-2xl mt-20 md:mt-28">
        <h1 class="text-4xl font-extrabold mb-8 drop-shadow-lg">Atualizar Avatar</h1>
        <?php if ($mensagem): ?>
            <p class="mb-4 text-xl font-semibold p-3 rounded-lg <?= strpos($mensagem, 'sucesso') !== false ? 'bg-green-600/30 text-green-300' : 'bg-red-600/30 text-red-300' ?>"><?= $mensagem ?></p>
        <?php endif; ?>
        <form action="upload_foto.php" method="post" enctype="multipart/form-data">
            <label for="avatar" class="block text-xl font-medium mb-2 text-left">Escolha uma nova imagem de perfil (Máx. 2MB):</label>
            <input type="file" name="avatar" id="avatar" accept="image/jpeg,image/png,image/gif" required class="block w-full text-sm text-white/70 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-white/20 file:text-white hover:file:bg-white/30 cursor-pointer mb-6">
            <button type="submit" class="w-full bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Salvar Avatar</button>
        </form>
        <a href="perfil.php" class="mt-4 inline-block bg-transparent text-white/80 hover:text-white transition-colors duration-300 hover:underline">Voltar para o Perfil</a>
    </div>
</body>
</html>