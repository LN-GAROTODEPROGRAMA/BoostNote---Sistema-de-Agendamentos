<?php
session_start();
include 'conexao.php'; 

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

$usuario_id = intval($_SESSION['usuario_id']);

// NOVO: Obtém o ID da escola do usuário logado
if (!isset($_SESSION['escola_id'])) {
    die("Erro de sessão: ID da escola não definido. Faça login novamente.");
}
$escola_id = intval($_SESSION['escola_id']);


// === Função para processar a retirada de equipamentos ===
// CORREÇÃO: A função agora recebe o ID da escola
function processarRetirada($conexao, $usuario_id, $escola_id, $equipamentos_ids) {
    // Filtra e valida os IDs
    $equipamentos_ids_validos = array_filter($equipamentos_ids, 'is_numeric');

    if (empty($equipamentos_ids_validos)) {
        return;
    }

    // Constrói a lista de marcadores de interrogação para a cláusula IN
    $placeholders = implode(',', array_fill(0, count($equipamentos_ids_validos), '?'));
    
    // Constrói a string de tipos para bind_param (IDs dos equipamentos)
    $types = str_repeat('i', count($equipamentos_ids_validos));
    
    // Prepara a query para atualizar o status dos equipamentos
    // CORREÇÃO: Adiciona o filtro 'AND escola_id = ?' na condição
    $stmt_equipamento = $conexao->prepare("
        UPDATE equipamentos 
        SET status = 1, professor = ? 
        WHERE id IN ($placeholders) AND status = 0 AND escola_id = ?
    ");

    // Tipos: 'i' para usuario_id, 'i' para cada ID de equipamento, 'i' para escola_id
    $types_update = "i" . $types . "i";

    if ($stmt_equipamento) {
        // Une os parâmetros (ID do usuário + IDs dos equipamentos + ID da escola)
        $params = array_merge([$usuario_id], $equipamentos_ids_validos, [$escola_id]);
        $stmt_equipamento->bind_param($types_update, ...$params);
        $stmt_equipamento->execute();
        $stmt_equipamento->close();
    } else {
        die("Erro na preparação da query de equipamento: " . $conexao->error);
    }

    // Prepara a query para inserir múltiplos registros no histórico
    // CORREÇÃO: Adiciona a coluna 'escola_id' na inserção
    $sql_historico = "INSERT INTO historico_emprestimos (equipamento_id, usuario_id, data_retirada, escola_id) VALUES ";
    $values_parts = [];
    $params_historico = [];
    $types_historico = "";

    foreach ($equipamentos_ids_validos as $id) {
        // CORREÇÃO: Adiciona o marcador '?' para a escola_id
        $values_parts[] = "(?, ?, NOW(), ?)"; 
        $params_historico[] = $id;
        $params_historico[] = $usuario_id;
        $params_historico[] = $escola_id; // Adiciona o ID da escola
        $types_historico .= "iii"; // Tipos: int, int, int
    }
    
    if (!empty($values_parts)) {
        $sql_historico .= implode(", ", $values_parts);
        $stmt_historico = $conexao->prepare($sql_historico);
        
        if ($stmt_historico) {
            $stmt_historico->bind_param($types_historico, ...$params_historico);
            $stmt_historico->execute();
            $stmt_historico->close();
        } else {
            die("Erro na preparação da query de histórico: " . $conexao->error);
        }
    }
}

// === Lógica para retirada individual via GET ===
if (isset($_GET['retirar'])) {
    $id = intval($_GET['retirar']);
    // CORREÇÃO: Passa o ID da escola para a função
    processarRetirada($conexao, $usuario_id, $escola_id, [$id]);
    header("Location: retirar.php");
    exit();
}

// === Lógica para retirada múltipla via POST ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['equipamentos_selecionados'])) {
    // CORREÇÃO: Passa o ID da escola para a função
    processarRetirada($conexao, $usuario_id, $escola_id, $_POST['equipamentos_selecionados']);
    header("Location: retirar.php");
    exit();
}

// === Lógica para exibir os equipamentos disponíveis ===
$tipoSelecionado = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$tiposPermitidos = ["Chromebook", "Positivo"];
// CORREÇÃO PRINCIPAL: Usa prepared statement e o filtro escola_id
$sql = "SELECT id, nome, tipo, obs FROM equipamentos WHERE status = 0 AND escola_id = ?";
$params = [$escola_id];
$types = "i"; 

if (!empty($tipoSelecionado) && in_array($tipoSelecionado, $tiposPermitidos)) {
    $sql .= " AND tipo = ?";
    $params[] = $tipoSelecionado;
    $types .= "s";
}
$sql .= " ORDER BY nome ASC"; 

$stmt = $conexao->prepare($sql);
if ($stmt) {
    if ($types) { // Garante que bind_param é chamado
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    die("Erro na preparação da query: " . $conexao->error);
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retirar Equipamentos - BoostNote</title>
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
        <a href="tela_inicial.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base">
            <i class="bi bi-box-arrow-left"></i> Voltar
        </a>
    </nav>

    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Retirar Equipamento</h1>
        
        <div class="flex flex-col sm:flex-row items-center justify-between mb-6 space-y-4 sm:space-y-0">
            <form method="get" action="retirar.php" class="w-full sm:w-auto flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-4">
                <label for="filterSelect" class="font-medium text-lg">Filtrar por Tipo:</label>
                <select class="form-select bg-white/20 border-none rounded-full py-2 px-4 text-white w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300" id="filterSelect" name="tipo" onchange="this.form.submit()">
                    <option class="bg-gray-800" value="" <?= $tipoSelecionado == '' ? 'selected' : '' ?>>Todos</option>
                    <option class="bg-gray-800" value="Chromebook" <?= $tipoSelecionado == 'Chromebook' ? 'selected' : '' ?>>Chromebook</option>
                    <option class="bg-gray-800" value="Positivo" <?= $tipoSelecionado == 'Positivo' ? 'selected' : '' ?>>Positivo</option>
                </select>
            </form>
            
            <div class="w-full sm:w-auto flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-4">
                <div class="text-lg font-medium">Intervalo (ID):</div>
                <input type="number" id="intervalo_inicio" placeholder="De" class="bg-white/20 border-none rounded-full py-2 px-4 text-white placeholder-white/50 w-24 focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300" min="1">
                <input type="number" id="intervalo_fim" placeholder="Até" class="bg-white/20 border-none rounded-full py-2 px-4 text-white placeholder-white/50 w-24 focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300" min="1">
                <button type="button" id="btnRetirarIntervalo" class="bg-[#2575fc] hover:bg-[#6a11cb] text-white py-2 px-4 rounded-full font-bold transition-colors duration-300">
                    Selecionar
                </button>
            </div>
        </div>

        <form method="post" action="retirar.php" id="formRetirar">
            <div class="table-responsive w-full overflow-x-auto">
                <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
                    <thead class="bg-white/20">
                        <tr>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90 w-12">
                                <input type="checkbox" id="selecionarTodos" class="rounded text-[#00BCD4] focus:ring-[#00BCD4]">
                            </th>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90">ID</th>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nome</th>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90">Tipo</th>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90">Obs</th>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90 text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                          if ($resultado && $resultado->num_rows > 0) {
                              while ($equipamento = $resultado->fetch_assoc()) {
                                  echo "<tr>
                                          <td class='p-4 border-t border-white/10'>
                                            <input type='checkbox' name='equipamentos_selecionados[]' value='{$equipamento['id']}' class='equipamento-checkbox rounded text-[#00BCD4] focus:ring-[#00BCD4]'>
                                          </td>
                                          <td class='p-4 border-t border-white/10'>{$equipamento['id']}</td>
                                          <td class='p-4 border-t border-white/10'>{$equipamento['nome']}</td>
                                          <td class='p-4 border-t border-white/10'>{$equipamento['tipo']}</td>
                                          <td class='p-4 border-t border-white/10'>{$equipamento['obs']}</td>
                                          <td class='p-4 border-t border-white/10 text-center'>
                                            <a href='retirar.php?retirar={$equipamento['id']}' class='bg-[#00BCD4] hover:bg-[#0097A7] text-white py-2 px-4 rounded-full font-bold transition-colors duration-300' onclick='return confirm(\"Tem certeza que deseja retirar este equipamento?\");'>
                                              Retirar
                                            </a>
                                          </td>
                                        </tr>";
                              }
                          } else {
                              echo "<tr><td colspan='6' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhum equipamento disponível.</td></tr>";
                          }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-8 flex flex-col sm:flex-row justify-center items-center space-y-4 sm:space-y-0 sm:space-x-4">
                <button type="submit" class="bg-[#00BCD4] hover:bg-[#0097A7] text-white py-3 px-8 rounded-full font-bold transition-colors duration-300">
                    Retirar Selecionados
                </button>
            </div>
        </form>
        <a href="tela_inicial.php" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Voltar</a>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selecionarTodos = document.getElementById('selecionarTodos');
            const checkboxes = document.querySelectorAll('.equipamento-checkbox');
            const btnRetirarIntervalo = document.getElementById('btnRetirarIntervalo');
            const intervaloInicio = document.getElementById('intervalo_inicio');
            const intervaloFim = document.getElementById('intervalo_fim');

            selecionarTodos.addEventListener('change', function() {
                checkboxes.forEach(checkbox => {
                    checkbox.checked = selecionarTodos.checked;
                });
            });

            btnRetirarIntervalo.addEventListener('click', function() {
                const inicio = parseInt(intervaloInicio.value, 10);
                const fim = parseInt(intervaloFim.value, 10);

                if (isNaN(inicio) || isNaN(fim) || inicio > fim) {
                    alert('Por favor, insira um intervalo de numeração válido.');
                    return;
                }
                
                checkboxes.forEach(checkbox => {
                    const id = parseInt(checkbox.value, 10);
                    if (id >= inicio && id <= fim) {
                        checkbox.checked = true;
                    } else {
                        checkbox.checked = false;
                    }
                });

                const todosSelecionados = [...checkboxes].every(checkbox => checkbox.checked);
                selecionarTodos.checked = todosSelecionados;
            });

            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const todosMarcados = [...checkboxes].every(cb => cb.checked);
                    const nenhumMarcado = [...checkboxes].every(cb => !cb.checked);
                    selecionarTodos.checked = todosMarcados;
                    selecionarTodos.indeterminate = !todosMarcados && !nenhumMarcado;
                });
            });
        });
    </script>
</body>
</html>