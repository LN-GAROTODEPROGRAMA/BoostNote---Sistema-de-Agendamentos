<?php
session_start();
include 'conexao.php'; 

// CRÍTICO: Acesso, Nível e Escola ID
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_nivel']) || !isset($_SESSION['escola_id'])) {
    header("Location: login.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']);
$isAdmin = ($_SESSION['usuario_nivel'] == 1); // FIX: Define $isAdmin
$usuario_id = intval($_SESSION['usuario_id']);
$mensagem = '';
$mensagem_tipo = 'green';

// === LÓGICA DE POST (Relatar Problema) - USANDO PREPARED STATEMENTS ===
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id']) && isset($_POST['obs'])) {
    $equipamento_id = intval($_POST['id']);
    $obs = $_POST['obs']; 

    if (empty($equipamento_id) || empty($obs)) {
        $mensagem = "Selecione o equipamento e detalhe o problema.";
        $mensagem_tipo = 'red';
    } else {
        // CRÍTICO: status = 2 significa "Problema Reportado/Em Manutenção"
        // Filtra pelo ID do equipamento E pela escola do usuário logado para segurança.
        $sql_update = "UPDATE equipamentos SET obs = ?, status = 2 WHERE id = ? AND escola_id = ?"; 
        
        $stmt = $conexao->prepare($sql_update);
        
        if ($stmt) {
            $stmt->bind_param("sii", $obs, $equipamento_id, $escola_id);
            
            if ($stmt->execute()) {
                $mensagem = "Problema reportado com sucesso! O ADM foi notificado.";
                
                // Redirecionamento após sucesso
                $redirect_url = $isAdmin ? "tela_adm.php?msg=" . urlencode($mensagem) : "problema.php?sucesso=1";
                header("Location: " . $redirect_url);
                exit();

            } else {
                $mensagem = "Erro ao relatar problema: " . $stmt->error;
                $mensagem_tipo = 'red';
            }
            $stmt->close();
        } else {
            $mensagem = "Erro interno na preparação da query: " . $conexao->error;
            $mensagem_tipo = 'red';
        }
    }
}

// Lógica para mostrar mensagem de sucesso após o redirect
if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1) {
    $mensagem = "Problema reportado com sucesso! O ADM irá verificar.";
    $mensagem_tipo = 'green';
} elseif (isset($_GET['erro'])) {
    $mensagem = htmlspecialchars($_GET['erro']);
    $mensagem_tipo = 'red';
}


// === LÓGICA DE LISTAGEM DE EQUIPAMENTOS PARA O SELECT ===

// Filtra equipamentos APENAS da escola do usuário logado
$sql_equipamentos = "
    SELECT id, nome, status 
    FROM equipamentos 
    WHERE escola_id = ?
    ORDER BY nome ASC
";
$stmt_equipamentos = $conexao->prepare($sql_equipamentos);
$stmt_equipamentos->bind_param("i", $escola_id);
$stmt_equipamentos->execute();
$result_equipamentos = $stmt_equipamentos->get_result();
$stmt_equipamentos->close();
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatar Problemas - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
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
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50">
        <div class="text-2xl md:text-3xl font-bold tracking-widest drop-shadow-lg">BoostNote</div>
        <?php
        $backLink = $isAdmin ? "tela_adm.php" : "tela_inicial.php";
        echo "
        <a href=\"$backLink\" class=\"bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base\">
            <i class=\"bi bi-box-arrow-left\"></i> Voltar
        </a>";
        ?> 
    </nav>
    
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Relatar Problemas</h1>

        <?php if ($mensagem): ?>
            <div class="bg-<?php echo $mensagem_tipo === 'red' ? 'red-500' : 'green-500'; ?>/80 rounded-xl p-4 mb-6 text-sm font-semibold text-white">
                <p><?php echo htmlspecialchars($mensagem); ?></p>
            </div>
        <?php endif; ?>

        <!-- Formulário -->
        <div class="bg-white/10 p-6 rounded-2xl mb-8">
            <h2 class="text-2xl font-bold mb-4">Relatar um novo problema</h2>
            <form method="POST" action="problema.php" class="space-y-4">
                <div class="flex flex-col text-left">
                    <label for="equipamento_id" class="font-medium text-white/80">Escolha o Equipamento:</label>
                    <select id="equipamento_id" name="id" class="form-select bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300">
                        <option class="bg-gray-800" value="">-- Escolha --</option>
                        <?php
                        // Lista equipamentos filtrados pela escola do usuário
                        while ($equipamento = $result_equipamentos->fetch_assoc()) {
                            $status_texto = "";
                            if ($equipamento['status'] == 1) {
                                $status_texto = " (EM USO)";
                            } elseif ($equipamento['status'] == 2) {
                                $status_texto = " (COM PROBLEMA REPORTADO)";
                            }
                            echo "<option class='bg-gray-800' value='{$equipamento['id']}'>ID {$equipamento['id']} - {$equipamento['nome']} {$status_texto}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="flex flex-col text-left">
                    <label for="obs" class="font-medium text-white/80">Detalhe o Problema (Máx. 100 caracteres):</label>
                    <textarea id="obs" name="obs" maxlength="100" class="form-textarea bg-white/20 border-none rounded-xl py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300 resize-none" rows="3" required></textarea>
                </div>
                <button type="submit" class="bg-[#FF0000] hover:bg-[#CC0000] text-white py-3 px-8 rounded-full font-bold shadow-lg transition-colors duration-300 flex items-center justify-center w-full sm:w-auto mx-auto">
                    <i class="bi bi-exclamation-triangle-fill mr-2"></i> Relatar Problema
                </button>
            </form>
        </div>

        <?php
        $backLink = $isAdmin ? "tela_adm.php" : "tela_inicial.php";
        ?> 
        <a href="<?php echo $backLink; ?>" class="mt-4 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">
            Voltar ao Painel
        </a>
    </div>
</body>
</html>
