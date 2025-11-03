<?php
session_start();
include 'conexao.php';

// 1. Segurança e Verificação de Status
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['escola_id'])) {
    header("Location: login.php?erro=" . urlencode("Sua sessão expirou. Faça login novamente."));
    exit();
}

$usuario_id = intval($_SESSION['usuario_id']);
$escola_id = intval($_SESSION['escola_id']);
$mensagem = '';
$mensagem_tipo = '';

// Verifica se a troca de senha é realmente obrigatória
$stmt_check = $conexao->prepare("SELECT forcar_troca_senha FROM usuarios WHERE id = ?");
$stmt_check->bind_param("i", $usuario_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
$usuario = $result_check->fetch_assoc();
$stmt_check->close();

// Se o campo forcar_troca_senha não for 1, redireciona para a tela inicial
if (!isset($usuario['forcar_troca_senha']) || $usuario['forcar_troca_senha'] != 1) {
    // Redireciona com base no nível de acesso normal, se a troca não for mais obrigatória
    if (isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] == 1) {
        header("Location: tela_adm.php");
    } else {
        header("Location: tela_inicial.php");
    }
    exit();
}


// 2. Lógica de Processamento da Nova Senha
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nova_senha'])) {
    $nova_senha = $_POST['nova_senha'];
    $confirma_senha = $_POST['confirma_senha'];
    
    // Validação básica
    if (empty($nova_senha) || empty($confirma_senha)) {
        $mensagem = "Todos os campos são obrigatórios.";
        $mensagem_tipo = 'erro';
    } elseif ($nova_senha !== $confirma_senha) {
        $mensagem = "A nova senha e a confirmação não coincidem.";
        $mensagem_tipo = 'erro';
    } elseif (strlen($nova_senha) < 6) {
        $mensagem = "A senha deve ter no mínimo 6 caracteres.";
        $mensagem_tipo = 'erro';
    } else {
        // Criptografa a nova senha
        $nova_senha_hashed = password_hash($nova_senha, PASSWORD_DEFAULT);
        
        // 3. Atualiza a senha e desativa a flag de troca obrigatória (forcar_troca_senha = 0)
        $stmt_update = $conexao->prepare("
            UPDATE usuarios 
            SET senha = ?, forcar_troca_senha = 0 
            WHERE id = ? AND escola_id = ?
        ");
        
        if ($stmt_update) {
            $stmt_update->bind_param("sii", $nova_senha_hashed, $usuario_id, $escola_id);
            $stmt_update->execute();
            
            if ($stmt_update->affected_rows > 0) {
                // Sucesso: Redireciona o usuário para a tela inicial
                $mensagem_redirecionar = "SUCESSO: Sua senha foi atualizada! Você já pode acessar o sistema.";
                
                if ($_SESSION['usuario_nivel'] == 1) {
                    header("Location: tela_adm.php?msg=" . urlencode($mensagem_redirecionar));
                } else {
                    header("Location: tela_inicial.php?msg=" . urlencode($mensagem_redirecionar));
                }
                exit();
            } else {
                $mensagem = "ERRO: Falha ao atualizar a senha. Tente novamente.";
                $mensagem_tipo = 'erro';
            }
            $stmt_update->close();
        } else {
            $mensagem = "Erro interno ao preparar a atualização: " . $conexao->error;
            $mensagem_tipo = 'erro';
        }
    }
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Troca Obrigatória de Senha - BoostNote</title>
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

    <div class="glass-card rounded-[2rem] p-8 md:p-14 max-w-lg w-full text-center shadow-2xl">
        <h1 class="text-4xl md:text-5xl font-extrabold mb-4 drop-shadow-lg text-red-400">
            <i class="bi bi-shield-lock-fill mr-2"></i> Senha Provisória
        </h1>
        <p class="mb-8 text-white/80 text-lg font-light">
            Sua senha foi resetada para um valor temporário. Por segurança, você deve criar uma nova senha antes de continuar.
        </p>
        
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

        <form method="POST" action="forcar_troca_senha.php" class="flex flex-col items-center">
            
            <div class="mb-6 w-full text-left">
                <label for="nova_senha" class="block text-lg font-semibold mb-2">Nova Senha</label>
                <input type="password" id="nova_senha" name="nova_senha" required minlength="6"
                        class="w-full px-4 py-3 rounded-lg bg-white/20 border border-white/30 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-cyan-400 transition-colors duration-200">
                <p class="text-xs text-white/60 mt-1">Mínimo de 6 caracteres.</p>
            </div>

            <div class="mb-8 w-full text-left">
                <label for="confirma_senha" class="block text-lg font-semibold mb-2">Confirmar Nova Senha</label>
                <input type="password" id="confirma_senha" name="confirma_senha" required minlength="6"
                        class="w-full px-4 py-3 rounded-lg bg-white/20 border border-white/30 text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-cyan-400 transition-colors duration-200">
            </div>

            <button type="submit" class="w-full py-3 md:py-4 font-bold rounded-full bg-cyan-500 text-white transition-all duration-300 hover:bg-cyan-600 hover:scale-[1.02] shadow-lg">
                <i class="bi bi-arrow-repeat mr-2"></i> Criar Nova Senha
            </button>
        </form>
    </div>

</body>
</html>
