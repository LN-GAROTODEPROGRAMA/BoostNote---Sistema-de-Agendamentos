<?php
session_start();
include 'conexao.php'; 

$mensagem = '';
$mensagem_tipo = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email_solicitante = trim($_POST['email']);
    $nome_solicitante = trim($_POST['nome']);

    if (empty($email_solicitante) || empty($nome_solicitante) || !filter_var($email_solicitante, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "ERRO: Por favor, preencha seu nome e um e-mail válido.";
        $mensagem_tipo = 'erro';
    } else {
        // --- Lógica de Marcar o Usuário para Reset (Melhor Prática) ---
        
        // 1. Verifica se o usuário existe
        $stmt_check = $conexao->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->bind_param("s", $email_solicitante);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            $usuario = $result_check->fetch_assoc();
            $usuario_id = $usuario['id'];
            
            // 2. Registra o pedido em uma nova tabela 'reset_solicitacoes'
            // O ADM verá essa tabela para processar o pedido.
            // Para isso, você precisará criar a tabela:
            // CREATE TABLE reset_solicitacoes (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, nome_contato VARCHAR(255), email_contato VARCHAR(255), data_solicitacao DATETIME DEFAULT CURRENT_TIMESTAMP, status VARCHAR(50) DEFAULT 'Pendente');

            $stmt_insert = $conexao->prepare("
                INSERT INTO reset_solicitacoes (user_id, nome_contato, email_contato)
                VALUES (?, ?, ?)
            ");
            
            if ($stmt_insert) {
                $stmt_insert->bind_param("iss", $usuario_id, $nome_solicitante, $email_solicitante);
                $stmt_insert->execute();
                $stmt_insert->close();
                
                $mensagem = "SUCESSO: Sua solicitação de recuperação de acesso foi enviada ao Administrador. Por favor, aguarde o contato do ADM para prosseguir.";
                $mensagem_tipo = 'sucesso';
            } else {
                 $mensagem = "ERRO: Não foi possível registrar a solicitação. Verifique se a tabela 'reset_solicitacoes' foi criada.";
                 $mensagem_tipo = 'erro';
            }
            
        } else {
            // Mensagem genérica para segurança
            $mensagem = "SUCESSO: Sua solicitação de recuperação de acesso foi enviada ao Administrador. Por favor, aguarde o contato do ADM para prosseguir.";
            $mensagem_tipo = 'sucesso';
        }
    }
}
?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Solicitação de Acesso - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        
        body { font-family: 'Inter', sans-serif; }
        @keyframes gradientBG { /* ... estilos de gradiente ... */ }
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 40px 0 rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] flex justify-center items-center min-h-screen text-white p-4">

    <div class="glass-card rounded-[2rem] p-8 md:p-14 max-w-lg w-full text-center shadow-2xl">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-4 drop-shadow-lg text-red-400">
            <i class="bi bi-exclamation-triangle-fill mr-2"></i> ACESSO BLOQUEADO
        </h1>
        <p class="mb-8 text-xl font-light text-white/90">
            A recuperação de senha é controlada pelo Administrador da sua escola por motivos de segurança.
        </p>
        
        <?php if ($mensagem): 
            $is_error = $mensagem_tipo === 'erro';
            $bg_class = $is_error ? 'bg-red-900/40 border-red-500/50' : 'bg-green-900/40 border-green-500/50';
            $icon_class = $is_error ? 'bi-x-circle-fill text-red-400' : 'bi-check-circle-fill text-green-400';
        ?>
            <div class="glass-card p-4 rounded-xl shadow-xl flex items-center justify-center gap-3 <?php echo $bg_class; ?> text-sm font-medium border mb-8 mx-auto">
                <i class="bi <?php echo $icon_class; ?> text-xl"></i>
                <p><?php echo $mensagem; ?></p>
            </div>
        <?php endif; ?>

        <form action="solicitar_reset.php" method="POST" class="space-y-6">
            <div class="text-left">
                 <label for="nome" class="block text-sm font-medium text-white/80 mb-1">Seu Nome Completo</label>
                <input type="text" name="nome" id="nome" required 
                       class="w-full p-4 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/50 focus:ring-2 focus:ring-cyan-400 focus:outline-none transition-colors duration-300" 
                       placeholder="Nome para contato">
            </div>
             <div class="text-left">
                 <label for="email" class="block text-sm font-medium text-white/80 mb-1">E-mail de Cadastro</label>
                <input type="email" name="email" id="email" required 
                       class="w-full p-4 rounded-xl bg-white/10 border border-white/20 text-white placeholder-white/50 focus:ring-2 focus:ring-cyan-400 focus:outline-none transition-colors duration-300" 
                       placeholder="E-mail que você usa no sistema">
            </div>

            <button type="submit" class="w-full py-3 font-bold rounded-full bg-red-500 text-white transition-all duration-300 hover:bg-red-600 hover:scale-[1.02] shadow-lg">
                <i class="bi bi-person-fill-lock mr-2"></i> Solicitar Ajuda do ADM
            </button>
        </form>

        <a href="login.php" class="block mt-6 text-sm text-white/70 hover:text-white transition-colors duration-300 underline">
            Voltar para o Login
        </a>

    </div>

</body>
</html>