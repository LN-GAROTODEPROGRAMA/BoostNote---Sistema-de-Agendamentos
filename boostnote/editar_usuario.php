<?php
session_start();
include 'conexao.php'; 

// Segurança: Acesso restrito ao ADM (Nível 1) e com escola_id definida
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: login.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']);
$adm_id = intval($_SESSION['usuario_id']);
$mensagem = '';
$usuario_data = null;

// --- LÓGICA DE PROCESSAMENTO DE FORMULÁRIO (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario_id'], $_POST['novo_nivel'])) {
    $usuario_id = intval($_POST['usuario_id']);
    $novo_nivel = intval($_POST['novo_nivel']);
    $usuario_nome_editado = htmlspecialchars($_POST['usuario_nome'] ?? 'Usuário');

    // Validação básica do nível (0 ou 1)
    if ($novo_nivel !== 0 && $novo_nivel !== 1) {
        $mensagem = "ERRO: Nível de usuário inválido.";
    } 
    // Validação: Prevenir que o ADM logado altere a própria conta por aqui (se quiser se rebaixar)
    else if ($usuario_id == $adm_id) {
         $mensagem = "ERRO: Você não pode alterar o nível da sua própria conta nesta tela.";
    } 
    else {
        // Atualiza o nível do usuário, filtrando pela ID e pela escola
        $stmt_update = $conexao->prepare("
            UPDATE usuarios 
            SET nivel = ? 
            WHERE id = ? AND escola_id = ?
        ");
        
        if ($stmt_update) {
            $stmt_update->bind_param("iii", $novo_nivel, $usuario_id, $escola_id);
            $stmt_update->execute();
            
            if ($stmt_update->affected_rows > 0) {
                $status = ($novo_nivel == 1) ? 'promovido a Administrador' : 'rebaixado a Professor';
                $mensagem = "Sucesso! Usuário **{$usuario_nome_editado}** foi {$status}.";
            } else {
                $mensagem = "ATENÇÃO: Nenhum dado alterado. O usuário pode já ter o nível selecionado.";
            }
            $stmt_update->close();

            // Redireciona para gerenciar_usuarios.php para ver a lista atualizada
            header("Location: gerenciar_usuarios.php?msg=" . urlencode($mensagem));
            exit();

        } else {
            error_log("Erro de preparação UPDATE: " . $conexao->error);
            $mensagem = "Erro interno ao tentar atualizar o usuário.";
        }
    }
}

// --- LÓGICA DE CARREGAMENTO DE DADOS (GET) ---
if (isset($_GET['id']) && !isset($_POST['usuario_id'])) {
    $usuario_id_carregar = intval($_GET['id']);
    
    // Consulta para carregar os dados do usuário, garantindo que ele pertença à escola do ADM
    $stmt_load = $conexao->prepare("
        SELECT id, nome, email, nivel 
        FROM usuarios 
        WHERE id = ? AND escola_id = ?
    ");
    
    if ($stmt_load) {
        $stmt_load->bind_param("ii", $usuario_id_carregar, $escola_id);
        $stmt_load->execute();
        $result = $stmt_load->get_result();
        
        if ($result->num_rows === 1) {
            $usuario_data = $result->fetch_assoc();
            
            // Verifica se está tentando editar a própria conta
            if ($usuario_data['id'] == $adm_id) {
                 $mensagem = "ATENÇÃO: Você está editando sua própria conta. Recomenda-se fazer isso pelo 'Meu Perfil' ou evitar se rebaixar, pois perderá acesso ao ADM.";
            }

        } else {
            $mensagem = "ERRO: Usuário não encontrado ou você não tem permissão para editá-lo.";
            $usuario_data = false; // Sinaliza que não há dados válidos
        }
        $stmt_load->close();
    } else {
        die("Erro na query de carregamento: " . $conexao->error);
    }
}

// Se não houver dados válidos para exibir, redireciona de volta
if (!$usuario_data && !isset($_POST['usuario_id'])) {
    header("Location: gerenciar_usuarios.php?erro=" . urlencode("ID do usuário não fornecido ou inválido."));
    exit();
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuário - BoostNote</title>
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

        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 40px 0 rgba(0, 0, 0, 0.4);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50 glass-card bg-white/5 rounded-none md:rounded-b-3xl">
        <div class="text-2xl md:text-3xl font-extrabold tracking-widest drop-shadow-lg text-cyan-300">BoostNote</div>
        
        <a href="gerenciar_usuarios.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]">
            <i class="bi bi-box-arrow-left"></i> Voltar aos Usuários
        </a>
    </nav>

    <div class="glass-card rounded-[2rem] p-8 md:p-14 max-w-lg w-full text-left shadow-2xl mt-24 md:mt-32 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl font-extrabold mb-2 text-center drop-shadow-lg">
            <i class="bi bi-person-gear text-yellow-400"></i> Editar Nível
        </h1>
        <p class="text-lg font-light mb-8 text-white/80 text-center">
            Ajustando permissões do usuário ID: <?php echo htmlspecialchars($usuario_data['id'] ?? 'N/A'); ?>
        </p>

        <?php if ($mensagem): 
            $is_error = strpos($mensagem, 'ERRO') !== false || strpos($mensagem, 'ATENÇÃO') !== false;
            $bg_color = $is_error ? 'bg-red-900/40 border-red-500/50' : 'bg-green-900/40 border-green-500/50';
            $icon = $is_error ? 'bi-exclamation-triangle-fill text-red-400' : 'bi-check-circle-fill text-green-400';
        ?>
            <div class="glass-card p-4 rounded-xl shadow-xl flex items-center gap-3 <?php echo $bg_color; ?> text-sm font-medium border mb-6">
                <i class="bi <?php echo $icon; ?> text-xl"></i>
                <p><?php echo $mensagem; ?></p>
            </div>
        <?php endif; ?>

        <?php if ($usuario_data): ?>
            <div class="mb-6 p-4 rounded-xl bg-white/10 border border-white/20">
                <p class="font-bold text-xl text-cyan-300"><?php echo htmlspecialchars($usuario_data['nome']); ?></p>
                <p class="text-sm text-white/70"><?php echo htmlspecialchars($usuario_data['email']); ?></p>
            </div>

             <form method="POST" action="editar_usuario.php">
                <input type="hidden" name="usuario_id" value="<?php echo htmlspecialchars($usuario_data['id']); ?>">
                <input type="hidden" name="usuario_nome" value="<?php echo htmlspecialchars($usuario_data['nome']); ?>">
                
                <label for="novo_nivel" class="block mb-2 text-white/90 font-semibold">Alterar Nível de Acesso:</label>
                
                <select name="novo_nivel" id="novo_nivel" required 
                        class="w-full p-3 rounded-xl bg-white/10 border border-white/20 text-white focus:ring-2 focus:ring-cyan-400 focus:outline-none transition-colors duration-300">
                    
                    <option value="0" <?php echo $usuario_data['nivel'] == 0 ? 'selected' : ''; ?> class="bg-gray-800 text-white">Professor (Nível 0)</option>
                    <option value="1" <?php echo $usuario_data['nivel'] == 1 ? 'selected' : ''; ?> class="bg-gray-800 text-white">Administrador (Nível 1)</option>
                </select>
                
                <p class="mt-4 text-sm text-yellow-400/80">
                    <i class="bi bi-lightbulb-fill mr-1"></i> Usuários Nível 1 têm acesso total ao painel administrativo.
                </p>

                <div class="mt-8 flex justify-end gap-3">
                    <a href="gerenciar_usuarios.php" class="py-3 px-6 font-bold border-2 border-white/30 rounded-full bg-transparent text-white no-underline transition-all duration-300 hover:bg-white/10 hover:border-white/50">
                        Cancelar
                    </a>
                    <button type="submit" class="py-3 px-6 font-bold rounded-full bg-cyan-500 text-white transition-all duration-300 hover:bg-cyan-600 hover:scale-[1.05] shadow-lg">
                        <i class="bi bi-save-fill mr-1"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        <?php else: ?>
            <p class="text-center text-xl text-red-400/80 font-semibold">
                Não foi possível carregar os dados do usuário.
            </p>
        <?php endif; ?>
    </div>
</body>
</html>