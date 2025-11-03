<?php
include 'conexao.php';
session_start();

// CRÍTICO: Garante que apenas administradores (nível 1) possam acessar a página
// E que o ID da escola esteja definido na sessão.
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: tela_inicial.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']); // Pega o ID da escola do administrador logado

$tipoSelecionado = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$tiposPermitidos = ["Chromebook", "Positivo"];

// Inicializa parâmetros para a declaração preparada
// O ID da escola SEMPRE é o primeiro parâmetro necessário
$params = [$escola_id];
$types = "i"; 

// Construir a consulta SQL: Filtra obrigatoriamente pelo ID da Escola
$sql = "SELECT * FROM equipamentos WHERE escola_id = ?"; 

// Adiciona o filtro de tipo, se um tipo válido foi selecionado
if (!empty($tipoSelecionado) && in_array($tipoSelecionado, $tiposPermitidos)) {
    $sql .= " AND tipo = ?";
    $params[] = $tipoSelecionado; // Adiciona o tipo aos parâmetros
    $types .= "s";              // Adiciona o tipo de dado 's' (string)
}

// Adicionar a ordenação
$sql .= " ORDER BY nome ASC";

// Usar prepared statement para executar a consulta
$stmt = $conexao->prepare($sql);
if ($stmt) {
    // Liga os parâmetros dinamicamente (escola_id e opcionalmente o tipo)
    $stmt->bind_param($types, ...$params); 
    
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    // Em caso de erro na preparação, redireciona ou loga
    header("Location: tela_adm.php?erro=" . urlencode("Erro na query de equipamentos: " . $conexao->error));
    exit();
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lista de Equipamentos - BoostNote</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { font-family: 'Inter', sans-serif; }
@keyframes gradientBG { 0% { background-position:0% 50% } 50% { background-position:100% 50% } 100% { background-position:0% 50% } }
@keyframes fadeInUp { from {opacity:0; transform:translateY(25px);} to {opacity:1; transform:translateY(0);} }
</style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

<nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50">
    <div class="text-2xl md:text-3xl font-bold tracking-widest drop-shadow-lg">BoostNote</div>
    <a href="tela_adm.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base">
        <i class="bi bi-arrow-left"></i> Voltar
    </a>
</nav>

<div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-5xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

    <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg"> Lista de Equipamentos</h1>

    <div class="flex flex-col sm:flex-row items-center justify-between mb-6 space-y-4 sm:space-y-0">
        <label for="filterSelect" class="font-medium text-lg">Filtrar por Tipo:</label>
        <form method="get" action="lista.php" class="w-full sm:w-auto">
            <select class="form-select bg-white/20 border-none rounded-full py-2 px-4 text-white w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300" id="filterSelect" name="tipo" onchange="this.form.submit()">
                <option class="bg-gray-800" value="" <?= $tipoSelecionado == '' ? 'selected' : '' ?>>Todos</option>
                <option class="bg-gray-800" value="Chromebook" <?= $tipoSelecionado == 'Chromebook' ? 'selected' : '' ?>>Chromebook</option>
                <option class="bg-gray-800" value="Positivo" <?= $tipoSelecionado == 'Positivo' ? 'selected' : '' ?>>Positivo</option>
            </select>
        </form>
    </div>

    <div class="table-responsive w-full overflow-x-auto">
        <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
            <thead class="bg-white/20">
                <tr>
                    <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nome</th>
                    <th class="p-4 text-sm md:text-base font-semibold text-white/90">Tipo</th>
                    <th class="p-4 text-sm md:text-base font-semibold text-white/90">Status</th>
                    <th class="p-4 text-sm md:text-base font-semibold text-white/90">Observação</th>
                    <th class="p-4 text-sm md:text-base font-semibold text-white/90">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($resultado && $resultado->num_rows > 0) {
                    while ($equip = $resultado->fetch_assoc()) {
                        
                        $status = $equip['status'];
                        $statusTexto = '';
                        $statusTextClass = 'text-white/90';
                        $actionButton = '';

                        // Define o status e a cor
                        if ($status == 0) {
                            $statusTexto = 'Disponível';
                            $statusTextClass = 'text-green-400';
                        } elseif ($status == 1) {
                            $statusTexto = 'Indisponível (Em Uso)';
                            $statusTextClass = 'text-yellow-400';
                        } elseif ($status == 2) {
                            $statusTexto = 'Indisponível (Com Problema)';
                            $statusTextClass = 'text-red-400';
                            
                            // Ação "Resolver" só aparece para status = 2 (Problema Reportado)
                            $actionButton = '<a href="resolver.php?id=' . $equip['id'] . '" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-3 rounded-full text-xs transition-colors duration-200">Resolver</a>';
                        }
                        
                        echo "<tr class='hover:bg-white/10 transition-colors duration-200'>
                                <td class='p-4 border-t border-white/10'>" . htmlspecialchars($equip['nome']) . "</td>
                                <td class='p-4 border-t border-white/10'>" . htmlspecialchars($equip['tipo']) . "</td>
                                <td class='p-4 border-t border-white/10'><span class='font-bold $statusTextClass'>$statusTexto</span></td>
                                <td class='p-4 border-t border-white/10'>" . htmlspecialchars($equip['obs']) . "</td>
                                <td class='p-4 border-t border-white/10'>$actionButton</td>
                            </tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhum equipamento cadastrado para esta escola.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <a href="tela_adm.php" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Voltar</a>
</div>

</body>
</html>
