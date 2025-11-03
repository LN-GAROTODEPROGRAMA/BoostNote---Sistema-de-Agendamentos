<?php
include 'conexao.php';
session_start();

$mensagem = '';
$mensagem_tipo = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $senha_digitada = $_POST['senha'];

    $stmt = $conexao->prepare("SELECT id, nome, senha, nivel, escola_id, forcar_troca_senha FROM usuarios WHERE email = ?");
    
    if (!$stmt) {
        $mensagem = "Erro na preparação da consulta: " . $conexao->error;
        $mensagem_tipo = 'erro';
    } else {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();
        $stmt->close();
        
        if ($usuario && password_verify($senha_digitada, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_nivel'] = $usuario['nivel'];
            $_SESSION['escola_id'] = $usuario['escola_id']; 

            if ($usuario['forcar_troca_senha'] == 1) {
                header("Location: forcar_troca_senha.php");
                exit();
            }
            
            if ($usuario['nivel'] == 3) {
                header("Location: tela_master.php"); 
            } elseif ($usuario['nivel'] == 1) {
                header("Location: tela_adm.php");
            } else {
                header("Location: tela_inicial.php");
            }
            exit();
        } else {
            $mensagem = "Login ou senha incorretos!";
            $mensagem_tipo = 'erro';
        }
    }
}

if (isset($_GET['msg'])) {
    $mensagem = htmlspecialchars($_GET['msg']);
    $mensagem_tipo = 'sucesso';
} elseif (isset($_GET['erro'])) {
    $mensagem = htmlspecialchars($_GET['erro']);
    $mensagem_tipo = 'erro';
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        
        body { font-family: 'Inter', sans-serif; }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Definição do efeito Glassmorphism */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 40px 0 rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center justify-center p-4 md:p-8">

    <div class="glass-card rounded-[2rem] p-8 md:p-14 max-w-lg w-full text-center shadow-2xl animate-[fadeInUp_0.8s_ease-out_forwards]">
        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg text-cyan-300">Bem-vindo(a)!</h1>
        
        <?php if ($mensagem): 
            $is_error = $mensagem_tipo === 'erro';
            $bg_class = $is_error ? 'bg-red-900/40 border-red-500/50' : 'bg-green-900/40 border-green-500/50';
            $icon_class = $is_error ? 'bi-x-circle-fill text-red-400' : 'bi-check-circle-fill text-green-400';
        ?>
            <div class="glass-card p-4 rounded-xl shadow-xl flex items-center justify-center gap-3 <?php echo $bg_class; ?> text-sm font-medium border mb-6 mx-auto max-w-sm">
                <i class="bi <?php echo $icon_class; ?> text-xl"></i>
                <p><?php echo $mensagem; ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="flex flex-col items-center">
            <div class="mb-6 w-full text-left">
                <label for="email" class="block text-lg font-semibold mb-2">E-mail</label>
                <input type="email" id="email" name="email" required 
                        class="w-full px-4 py-3 rounded-lg bg-white/20 border border-white/30 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-cyan-400 transition-colors duration-200">
            </div>

            <div class="mb-2 w-full text-left">
                <label for="senha" class="block text-lg font-semibold mb-2">Senha</label>
                <input type="password" id="senha" name="senha" required 
                        class="w-full px-4 py-3 rounded-lg bg-white/20 border border-white/30 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-cyan-400 transition-colors duration-200">
            </div>

            <div class="w-full text-right mb-6">
                <a href="solicitar_reset.php" class="text-sm text-cyan-300 hover:text-cyan-200 transition-colors duration-200 underline">
                    Esqueceu a senha?
                </a>
            </div>

            <button type="submit" class="w-full py-3 md:py-4 font-bold rounded-full bg-cyan-500 text-white transition-all duration-300 hover:bg-cyan-600 hover:scale-[1.02] shadow-lg">
                <i class="bi bi-box-arrow-in-right mr-2"></i> Entrar
            </button>
        </form>

        <a href="boostnote.php" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">
            <i class="bi bi-house-door-fill mr-2"></i> Voltar à Página Inicial
        </a>
    </div>

</body>
</html>
