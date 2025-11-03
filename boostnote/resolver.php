<?php
session_start();
include 'conexao.php';

// CRÍTICO: Acesso, Nível e Escola ID
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: tela_inicial.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']);
$mensagem = '';
$mensagem_tipo = 'green';

// Lógica para mostrar mensagem de sucesso/erro após o redirect
if (isset($_GET['resolvido']) && $_GET['resolvido'] == 1) {
    $mensagem = "Problema resolvido! O equipamento está novamente Disponível (Status 0) e liberado para uso.";
    $mensagem_tipo = 'green';
} elseif (isset($_GET['erro'])) {
    $mensagem = htmlspecialchars($_GET['erro']);
    $mensagem_tipo = 'red';
}


// === LÓGICA DE AÇÃO (Resolver Problema) - USANDO PREPARED STATEMENTS ===
if (isset($_GET['resolver'])) {
    $id = intval($_GET['resolver']);

    // CRÍTICO: Atualiza status para 0 (Disponível), limpa obs E professor, 
    // e garante que a atualização seja apenas para equipamentos da escola do ADM.
    $sql_update = "UPDATE equipamentos SET obs = '', status = 0, professor = NULL WHERE id = ? AND escola_id = ?";
    
    $stmt_update = $conexao->prepare($sql_update);
    
    if ($stmt_update) {
        $stmt_update->bind_param("ii", $id, $escola_id);
        
        if ($stmt_update->execute()) {
            if ($stmt_update->affected_rows > 0) {
                 // Sucesso na atualização
                 header("Location: resolver.php?resolvido=1");
            } else {
                 // ID não encontrado ou não pertence a esta escola
                 header("Location: resolver.php?erro=" . urlencode("Erro: Equipamento não encontrado ou não pertence à sua escola."));
            }
        } else {
            // Erro de execução do SQL
            header("Location: resolver.php?erro=" . urlencode("Erro ao executar atualização: " . $stmt_update->error));
        }
        $stmt_update->close();
        exit();
    } else {
        // Erro de preparação do SQL
        header("Location: resolver.php?erro=" . urlencode("Erro interno na preparação da query de atualização: " . $conexao->error));
        exit();
    }
}

// === LÓGICA DE LISTAGEM DE PROBLEMAS PENDENTES ===

$filtro_tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';

// Base da query: Lista equipamentos da escola com status = 2 (Problema Reportado)
$sql = "SELECT * FROM equipamentos WHERE escola_id = ? AND status = 2"; 
$params = [$escola_id];
$types = "i"; 

if (!empty($filtro_tipo)) {
    // Adiciona filtro de tipo, se houver
    $sql .= " AND tipo = ?";
    $params[] = $filtro_tipo;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt_list = $conexao->prepare($sql);

if ($stmt_list) {
    $stmt_list->bind_param($types, ...$params); 
    $stmt_list->execute();
    $res = $stmt_list->get_result();
} else {
    $mensagem = "Erro na query de listagem: " . $conexao->error;
    $mensagem_tipo = 'red';
    $res = false; 
}


// Query para preencher o filtro de tipos (opcionalmente)
// Esta query não precisa de prepared statement se não usa variáveis externas
$tipos = $conexao->query("SELECT DISTINCT tipo FROM equipamentos WHERE tipo IS NOT NULL AND tipo != '' AND escola_id = $escola_id ORDER BY tipo ASC");

?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resolver Problemas - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @keyframes gradientBG {
            0% { background-position: 0% 50% }
            50% { background-position: 100% 50% }
            100% { background-position: 0% 50% }
        }
        @keyframes fadeInUp {
            from { opacity:0; transform: translateY(25px) }
            to { opacity:1; transform: translateY(0) }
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
    
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-5xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Resolver Problemas</h1>

        <?php if ($mensagem): ?>
            <div class="bg-<?php echo $mensagem_tipo === 'red' ? 'red-500' : 'green-500'; ?>/80 rounded-xl p-4 mb-6 text-sm font-semibold text-white">
                <p><?php echo htmlspecialchars($mensagem); ?></p>
            </div>
        <?php endif; ?>

        <div class="table-responsive w-full overflow-x-auto">
            <form method="GET" action="resolver.php" class="mb-4 flex justify-end">
                <div class="flex items-center space-x-2">
                    <label for="tipo_filtro" class="text-white font-semibold">Filtrar Tipo:</label>
                    <select id="tipo_filtro" name="tipo" onchange="this.form.submit()" class="ml-2 bg-white/20 border-none rounded-full py-1 px-3 text-white text-sm focus:outline-none focus:ring-2 focus:ring-white">
                        <option class="bg-gray-800" value="">Todos</option>
                        <?php
                        if ($tipos && $tipos->num_rows > 0) {
                            while ($t = $tipos->fetch_assoc()) {
                                $selected = ($filtro_tipo == $t['tipo']) ? "selected" : "";
                                echo "<option class='bg-gray-800' value='{$t['tipo']}' $selected>{$t['tipo']}</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
            </form>
            
            <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
                <thead class="bg-white/20">
                    <tr>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nome</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Tipo</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Problema</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90 text-center">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($res && $res->num_rows > 0) {
                        while ($row = $res->fetch_assoc()) {
                            echo "<tr class='hover:bg-white/10 transition-colors duration-200'>
                                    <td class='p-4 border-t border-white/10'>" . htmlspecialchars($row['nome']) . "</td>
                                    <td class='p-4 border-t border-white/10'>" . htmlspecialchars($row['tipo']) . "</td>
                                    <td class='p-4 border-t border-white/10 text-red-300'>" . htmlspecialchars($row['obs']) . "</td>
                                    <td class='p-4 border-t border-white/10 text-center'>
                                      <a href='resolver.php?resolver={$row['id']}' class='bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded-full font-bold transition-colors duration-300'>
                                        Resolver
                                      </a>
                                    </td>
                                </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhum problema pendente.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <a href="tela_adm.php" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Voltar</a>
    </div>
</body>
</html>
