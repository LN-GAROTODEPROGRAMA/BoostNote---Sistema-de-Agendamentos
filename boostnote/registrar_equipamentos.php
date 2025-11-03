<?php
session_start();
include 'conexao.php'; 

// CRÍTICO: Garante que apenas administradores (nível 1) possam acessar a página
// E que o ID da escola esteja definido na sessão.
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: tela_inicial.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']); // Obtém o ID da escola do administrador logado

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['nome']) && isset($_POST['tipo'])) {
    $nome = trim($_POST['nome']);
    $tipo = trim($_POST['tipo']);
    $obs = trim($_POST['obs']);

    // --- LÓGICA CORRIGIDA: Checar nome apenas na escola atual (Usando Prepared Statements) ---
    $sql_check = "SELECT id FROM equipamentos WHERE nome = ? AND escola_id = ?";
    $stmt_check = $conexao->prepare($sql_check);
    
    if ($stmt_check) {
        $stmt_check->bind_param("si", $nome, $escola_id);
        $stmt_check->execute();
        $resultado_check = $stmt_check->get_result();
        $stmt_check->close();

        if ($resultado_check->num_rows > 0) {
            // Nome duplicado NA MESMA ESCOLA
            header("Location: registrar_equipamentos.php?erro=nome_duplicado");
            exit();
        } else {
            // --- LÓGICA CORRIGIDA: Inserir com o ID da escola (Usando Prepared Statements) ---
            // Adiciona escola_id na inserção
            $sql_insert = "INSERT INTO equipamentos (nome, tipo, obs, status, professor, escola_id) VALUES (?, ?, ?, 0, NULL, ?)";
            $stmt_insert = $conexao->prepare($sql_insert);
            
            if ($stmt_insert) {
                // Tipos: s (nome), s (tipo), s (obs), i (escola_id)
                $stmt_insert->bind_param("sssi", $nome, $tipo, $obs, $escola_id);
                
                if ($stmt_insert->execute()) {
                    $stmt_insert->close();
                    header("Location: registrar_equipamentos.php?sucesso=1");
                    exit();
                } else {
                    echo "Erro ao registrar: " . $conexao->error;
                }
            } else {
                echo "Erro na preparação do registro: " . $conexao->error;
            }
        }
    } else {
        echo "Erro na preparação da checagem: " . $conexao->error;
    }
}

// --- LÓGICA CORRIGIDA: Listar apenas equipamentos da escola atual (Usando Prepared Statements) ---
$filtro_tipo = "";
$params_query = [$escola_id];
$types_query = "i"; 

$query = "SELECT * FROM equipamentos WHERE escola_id = ?";

if (isset($_GET['filtro_tipo']) && $_GET['filtro_tipo'] != "") {
    $filtro_tipo = trim($_GET['filtro_tipo']);
    $query .= " AND tipo = ?";
    $params_query[] = $filtro_tipo;
    $types_query .= "s"; 
}

$query .= " ORDER BY id DESC";

$stmt_query = $conexao->prepare($query);
$res = null;

if ($stmt_query) {
    // Liga os parâmetros dinamicamente (escola_id e opcionalmente o tipo)
    $stmt_query->bind_param($types_query, ...$params_query); 
    $stmt_query->execute();
    $res = $stmt_query->get_result();
    $stmt_query->close();
} else {
    // Em caso de erro, $res permanece null, e a tabela abaixo exibirá "Nenhum equipamento..."
}
?>


<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Equipamentos - BoostNote</title>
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
    <a href="tela_adm.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base">
        <i class="bi bi-box-arrow-right"></i> Voltar
    </a>
    </nav>
    
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Registrar Equipamentos</h1>

        <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
            <div class="bg-green-500/80 p-3 rounded-xl mb-4 text-white font-semibold flex items-center justify-center gap-2">
                <i class="bi bi-check-circle-fill"></i> Equipamento registrado com sucesso!
            </div>
        <?php elseif (isset($_GET['erro']) && $_GET['erro'] == 'nome_duplicado'): ?>
            <div class="bg-red-500/80 p-3 rounded-xl mb-4 text-white font-semibold flex items-center justify-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i> Erro: Um equipamento com este nome já existe.
            </div>
        <?php endif; ?>

        <div class="bg-white/10 p-6 rounded-2xl mb-8">
            <h2 class="text-2xl font-bold mb-4">Adicionar um novo equipamento</h2>
            <form method="POST" action="registrar_equipamentos.php" class="space-y-4">
                <div class="flex flex-col text-left">
                    <label for="nome" class="font-medium text-white/80">Nome do Equipamento:</label>
                    <input type="text" id="nome" name="nome" required
                        class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white transition-all">
                </div>
                <div class="flex flex-col text-left">
                    <label for="tipo" class="font-medium text-white/80">Tipo:</label>
                    <select id="tipo" name="tipo" required
                        class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white transition-all">
                        <option class="bg-gray-800" value="">-- Escolha --</option>
                        <option class="bg-gray-800" value="Chromebook">Chromebook</option>
                        <option class="bg-gray-800" value="Positivo">Positivo</option>
                    </select>
                </div>
                <div class="flex flex-col text-left">
                    <label for="obs" class="font-medium text-white/80">Observação:</label>
                    <textarea id="obs" name="obs"
                        class="bg-white/20 border-none rounded-xl py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white resize-none"
                        rows="3"></textarea>
                </div>
                <button type="submit"
                    class="bg-[#00BCD4] hover:bg-[#0097A7] text-white py-2 px-6 rounded-full font-bold shadow-lg transition-colors">
                    Cadastrar
                </button>
            </form>
        </div>

        <a href="tela_adm.php"
            class="mt-8 inline-block bg-white/20 hover:bg-white/30 rounded-full py-3 px-8 text-sm md:text-base font-semibold">
            Voltar
        </a>
    </div>
</body>
</html>