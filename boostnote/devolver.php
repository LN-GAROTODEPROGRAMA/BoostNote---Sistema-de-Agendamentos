<?php 
session_start(); 
include 'conexao.php'; 

// --- CORREÇÃO DE PERMISSÃO ---
// Agora permite acesso se o usuário for Nível 1 (Admin) OU Nível 0 (Professor).
$allowed_levels = [0, 1];
if (!isset($_SESSION['usuario_nivel']) || !in_array($_SESSION['usuario_nivel'], $allowed_levels) || !isset($_SESSION['escola_id'])) {
    header("Location: tela_inicial.php?erro=Você não tem permissão para acessar esta página.");
    exit();
}
// -----------------------------

$escola_id = intval($_SESSION['escola_id']); // Pega o ID da escola do usuário logado

if (!isset($_SESSION['usuario_id'])) { 
    header("Location: login.php"); 
    exit(); 
} 

$usuario_id = intval($_SESSION['usuario_id']); 
$isAdmin = $_SESSION['usuario_nivel'] == 1; // Verifica se o usuário é um administrador

// === Função para processar a devolução de equipamentos (Individual ou Múltipla) ===
function processarDevolucao($conexao, $usuario_id, $isAdmin, $equipamentos_ids, $escola_id) {
    // Inicia a transação para garantir que todas as operações sejam atômicas
    $conexao->begin_transaction();
    $sucesso = true;

    // Filtra e valida os IDs para garantir que sejam inteiros
    $equipamentos_ids_validos = array_filter($equipamentos_ids, 'is_numeric');

    if (empty($equipamentos_ids_validos)) {
        return; // Retorna se não houver IDs válidos
    }

    try {
        // 1. Atualizar equipamentos (status=0, professor=NULL)
        $placeholders = implode(',', array_fill(0, count($equipamentos_ids_validos), '?'));
        $types = str_repeat('i', count($equipamentos_ids_validos));
        
        // Adiciona o filtro de escola e status 1 (emprestado)
        $sql_update_equip = "UPDATE equipamentos 
                             SET status = 0, professor = NULL 
                             WHERE id IN ($placeholders) AND status = 1 AND escola_id = ?";

        $types .= "i"; // Adiciona o tipo para escola_id

        $params = $equipamentos_ids_validos;
        $params[] = $escola_id; // Adiciona escola_id ao final

        // Professor só pode devolver o que ele retirou. O admin devolve de qualquer professor.
        if (!$isAdmin) {
            $sql_update_equip .= " AND professor = ?";
            $types .= "i"; // Adiciona o tipo para o usuario_id
            $params[] = $usuario_id;
        }

        $stmt_equipamento = $conexao->prepare($sql_update_equip);
        
        if ($stmt_equipamento) { 
            // Combina o array de tipos e o array de parâmetros
            $stmt_equipamento->bind_param($types, ...$params); 
            $stmt_equipamento->execute(); 
            // Não é necessário checar row_count aqui, pois o passo 2 tratará os IDs válidos para histórico
            $stmt_equipamento->close(); 
        } else { 
            throw new Exception("Erro na preparação da query de equipamento: " . $conexao->error); 
        }

        // 2. Atualizar histórico (data_devolucao = NOW()) para cada ID
        foreach ($equipamentos_ids_validos as $id) {
            
            // 2a. Buscar o ID do professor correto no histórico (o último que retirou e não devolveu)
            $professor_id_historico = $usuario_id; 

            // Se for ADM, tentamos encontrar quem retirou para atualizar o histórico DELE.
            if ($isAdmin) {
                $stmt_get_user = $conexao->prepare("
                    SELECT usuario_id FROM historico_emprestimos
                    WHERE equipamento_id = ? AND data_devolucao IS NULL
                    ORDER BY data_retirada DESC
                    LIMIT 1
                ");
                
                if ($stmt_get_user) {
                    $stmt_get_user->bind_param("i", $id);
                    $stmt_get_user->execute();
                    $result_user = $stmt_get_user->get_result();
                    
                    if ($result_user->num_rows > 0) {
                        $row = $result_user->fetch_assoc();
                        $professor_id_historico = $row['usuario_id'];
                    }
                    $stmt_get_user->close();
                }
            }

            // 2b. Atualiza o registro no histórico com a data de devolução
            $stmt_historico = $conexao->prepare("
                UPDATE historico_emprestimos
                SET data_devolucao = NOW()
                WHERE equipamento_id = ? AND usuario_id = ? AND data_devolucao IS NULL
                ORDER BY data_retirada DESC
                LIMIT 1
            ");
            
            if ($stmt_historico) {
                $stmt_historico->bind_param("ii", $id, $professor_id_historico);
                $stmt_historico->execute();
                $stmt_historico->close();
            } else {
                throw new Exception("Erro na preparação da query do histórico: " . $conexao->error); 
            }
        }
        
        // Se tudo correu bem, faz o COMMIT
        $conexao->commit();
    } catch (Exception $e) {
        // Se algo falhou, faz o ROLLBACK
        $conexao->rollback();
        error_log("Erro na devolução (Transação desfeita): " . $e->getMessage()); 
        // Define sucesso como false para evitar redirecionamento de sucesso
        $sucesso = false;
    }

    return $sucesso;
}

// === Lógica para devolução individual via GET ===
if (isset($_GET['devolver'])) {
    $id = intval($_GET['devolver']);
    if (processarDevolucao($conexao, $usuario_id, $isAdmin, [$id], $escola_id)) {
        header("Location: devolver.php?sucesso=devolvido");
        exit();
    }
    // Adiciona um redirecionamento de erro se a transação falhar
    header("Location: devolver.php?erro=transacao");
    exit();
}

// === Lógica para devolução múltipla via POST ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['equipamentos_selecionados'])) {
    if (processarDevolucao($conexao, $usuario_id, $isAdmin, $_POST['equipamentos_selecionados'], $escola_id)) {
        header("Location: devolver.php?sucesso=devolvido");
        exit();
    }
    // Adiciona um redirecionamento de erro se a transação falhar
    header("Location: devolver.php?erro=transacao");
    exit();
}

// === Lógica para exibir os equipamentos que podem ser devolvidos ===
$tipoSelecionado = isset($_GET['tipo']) ? trim($_GET['tipo']) : ''; 
$tiposPermitidos = ["Chromebook", "Positivo"]; 

// Filtra sempre por escola_id, garantindo que o admin só veja o seu equipamento.
$sql = "SELECT id, nome, tipo, obs, professor FROM equipamentos WHERE status = 1 AND escola_id = ?";
$params = [$escola_id];
$types = "i";

// Se não for admin, filtra adicionalmente por professor
if (!$isAdmin) {
    $sql .= " AND professor = ?";
    $params[] = $usuario_id;
    $types .= "i";
} 

// Filtra por tipo se selecionado
if (!empty($tipoSelecionado) && in_array($tipoSelecionado, $tiposPermitidos)) { 
    $sql .= " AND tipo = ?"; 
    $params[] = $tipoSelecionado; 
    $types .= "s"; 
} 

$sql .= " ORDER BY nome ASC"; 

$stmt = $conexao->prepare($sql); 
if (!$stmt) { 
    // Em produção, isso deve ser apenas um log, não um die
    error_log("Erro na query de listagem: " . $conexao->error);
    $resultado = false;
} else { 
    if ($types) {
        $stmt->bind_param($types, ...$params); 
    }
    $stmt->execute(); 
    $resultado = $stmt->get_result(); 
}

// === Buscar apenas nomes de professores da escola do administrador logado ===
$mapa_nomes = [];
if ($isAdmin) {
    $sql_nomes = "SELECT id, nome FROM usuarios WHERE escola_id = ?";
    $stmt_nomes = $conexao->prepare($sql_nomes);
    
    if ($stmt_nomes) {
        $stmt_nomes->bind_param("i", $escola_id); // Filtra pela escola_id
        $stmt_nomes->execute();
        $result_nomes = $stmt_nomes->get_result();
        
        if ($result_nomes) {
            while ($row = $result_nomes->fetch_assoc()) {
                $mapa_nomes[$row['id']] = $row['nome'];
            }
        }
        $stmt_nomes->close();
    }
}
?> 

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devolver Equipamentos - BoostNote</title>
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
        .animate-\[gradientBG_15s_ease_infinite\] {
            animation: gradientBG 15s ease infinite;
        }
        .animate-\[fadeInUp_0\.8s_ease-out_forwards\] {
            animation: fadeInUp 0.8s ease-out forwards;
        }
        /* Estilo do modal personalizado */
        .modal {
            transition: opacity 0.3s ease-in-out, visibility 0.3s ease-in-out;
        }
        .modal.hidden {
            opacity: 0;
            visibility: hidden;
        }
        .modal.visible {
            opacity: 1;
            visibility: visible;
        }
         /* Estilo para mensagem de sucesso/erro */
        .message {
            animation: fadeInUp 0.5s ease-out forwards;
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50">
        <div class="text-2xl md:text-3xl font-bold tracking-widest drop-shadow-lg">BoostNote</div>
          <?php
        $backLink = $isAdmin ? "tela_adm.php" : "tela_inicial.php";
      echo"
        <a href=\"$backLink\" class=\"bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base\">
            <i class=\"bi bi-box-arrow-left\"></i> Voltar
        </a>";
          ?> 
    </nav>
    
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Devolver Equipamentos</h1>
        
        <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 'devolvido'): ?>
            <div class="message bg-green-500/80 p-4 rounded-xl mb-6 font-semibold text-lg flex items-center justify-center gap-2">
                <i class="bi bi-check-circle-fill"></i> Equipamento(s) devolvido(s) com sucesso!
            </div>
        <?php elseif (isset($_GET['erro']) && $_GET['erro'] == 'transacao'): ?>
            <div class="message bg-red-500/80 p-4 rounded-xl mb-6 font-semibold text-lg flex items-center justify-center gap-2">
                <i class="bi bi-x-circle-fill"></i> Erro ao processar a devolução. Tente novamente ou verifique logs.
            </div>
        <?php endif; ?>

        <div class="flex flex-col sm:flex-row items-center justify-between mb-6 space-y-4 sm:space-y-0">
            <form method="get" action="devolver.php" class="w-full sm:w-auto flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-4">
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
                <button type="button" id="btnDevolverIntervalo" class="bg-[#2575fc] hover:bg-[#6a11cb] text-white py-2 px-4 rounded-full font-bold transition-colors duration-300">
                    Selecionar
                </button>
            </div>
        </div>

        <form method="post" action="devolver.php" id="formDevolver">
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
                             <?php if ($isAdmin): ?>
                                 <th class="p-4 text-sm md:text-base font-semibold text-white/90">Retirado por</th>
                            <?php endif; ?>
                            <th class="p-4 text-sm md:text-base font-semibold text-white/90 text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                          if ($resultado && $resultado->num_rows > 0) {
                              while ($equipamentos = $resultado->fetch_assoc()) {
                                  // Exibe o nome do professor se for Admin
                                  $professor_nome = 'Desconhecido'; // Default name for safety
                                  if ($isAdmin && isset($equipamentos['professor']) && isset($mapa_nomes[$equipamentos['professor']])) {
                                      // Como $mapa_nomes agora só tem nomes da escola certa, a correção funciona.
                                      $professor_nome = htmlspecialchars($mapa_nomes[$equipamentos['professor']]);
                                  } else if (!$isAdmin && isset($equipamentos['professor']) && $equipamentos['professor'] == $usuario_id) {
                                      // Se não é admin, mostra o nome dele mesmo (já que é o item que ele pegou)
                                      $professor_nome = $_SESSION['usuario_nome']; 
                                  }

                                  echo "<tr>
                                      <td class='p-4 border-t border-white/10'>
                                        <input type='checkbox' name='equipamentos_selecionados[]' value='{$equipamentos['id']}' class='equipamento-checkbox rounded text-[#00BCD4] focus:ring-[#00BCD4]'>
                                      </td>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['id']}</td>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['nome']}</td>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['tipo']}</td>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['obs']}</td>";
                                  
                                  if ($isAdmin) {
                                      echo "<td class='p-4 border-t border-white/10'>{$professor_nome}</td>";
                                  }
                                  
                                  // Botão de Devolução Individual usa JS para abrir o modal
                                  echo "       <td class='p-4 border-t border-white/10 text-center'>
                                        <button type='button' data-id='{$equipamentos['id']}' class='btn-devolver-individual bg-[#00BCD4] hover:bg-[#0097A7] text-white py-2 px-4 rounded-full font-bold transition-colors duration-300'>
                                            Devolver
                                        </button>
                                      </td>
                                     </tr>";
                              }
                          } else {
                              $colspan = $isAdmin ? 7 : 6;
                              echo "<tr><td colspan='{$colspan}' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhum equipamento para devolver.</td></tr>";
                          }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-8 flex flex-col sm:flex-row justify-center items-center space-y-4 sm:space-y-0 sm:space-x-4">
                <button type="submit" class="bg-[#00BCD4] hover:bg-[#0097A7] text-white py-3 px-8 rounded-full font-bold transition-colors duration-300">
                    Devolver Selecionados
                </button>
            </div>
        </form>

        <?php
        $backLink = $isAdmin ? "tela_adm.php" : "tela_inicial.php";
        ?> 
        <a href="<?= $backLink ?>" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Voltar</a>
    </div>

    <!-- Modal de Confirmação de Devolução (Substitui confirm()) -->
    <div id="modalConfirmacao" class="modal hidden fixed inset-0 bg-black/70 z-50 flex justify-center items-center p-4">
        <div class="bg-white/10 backdrop-blur-md rounded-3xl p-8 max-w-sm w-full text-center shadow-2xl animate-[fadeInUp_0.3s_ease-out_forwards]">
            <h2 class="text-2xl font-semibold mb-6">Confirmar Devolução</h2>
            <p class="mb-8 text-white/80">Tem certeza que deseja devolver este equipamento?</p>
            <div class="flex justify-center gap-4">
                <button id="btnCancelarDevolucao" class="py-2 px-6 font-bold border-2 border-white rounded-full bg-transparent text-white no-underline transition-all duration-300 hover:bg-white hover:text-purple-600">Cancelar</button>
                <a href="#" id="btnConfirmarDevolucao" class="py-2 px-6 font-bold border-2 border-white rounded-full bg-[#00BCD4] text-white no-underline select-none transition-all duration-300 hover:bg-[#0097A7] hover:border-[#0097A7]">Confirmar</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selecionarTodos = document.getElementById('selecionarTodos');
            const checkboxes = document.querySelectorAll('.equipamento-checkbox');
            const btnDevolverIntervalo = document.getElementById('btnDevolverIntervalo');
            const intervaloInicio = document.getElementById('intervalo_inicio');
            const intervaloFim = document.getElementById('intervalo_fim');
            const modalConfirmacao = document.getElementById('modalConfirmacao');
            const btnConfirmarDevolucao = document.getElementById('btnConfirmarDevolucao');
            const btnCancelarDevolucao = document.getElementById('btnCancelarDevolucao');
            const btnDevolverIndividual = document.querySelectorAll('.btn-devolver-individual');

            // === Lógica do Modal de Confirmação ===
            
            // Abre o modal ao clicar no botão de devolução individual
            btnDevolverIndividual.forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    btnConfirmarDevolucao.href = 'devolver.php?devolver=' + id;
                    modalConfirmacao.classList.remove('hidden');
                    modalConfirmacao.classList.add('visible');
                });
            });

            // Fecha o modal
            btnCancelarDevolucao.addEventListener('click', function() {
                modalConfirmacao.classList.remove('visible');
                modalConfirmacao.classList.add('hidden');
            });
            // O botão Confirmar já navega para o link correto (setado acima)

            // === Lógica para Selecionar Todos ===
            selecionarTodos.addEventListener('change', function() {
                checkboxes.forEach(checkbox => {
                    checkbox.checked = selecionarTodos.checked;
                });
            });

            // === Lógica para Seleção por Intervalo ===
            btnDevolverIntervalo.addEventListener('click', function() {
                const inicio = parseInt(intervaloInicio.value, 10);
                const fim = parseInt(intervaloFim.value, 10);

                if (isNaN(inicio) || isNaN(fim) || inicio > fim) {
                    console.error('Erro: Por favor, insira um intervalo de numeração válido.');
                    return; 
                }
                
                checkboxes.forEach(checkbox => {
                    const id = parseInt(checkbox.value, 10);
                    // Apenas marca se o ID estiver no intervalo
                    if (id >= inicio && id <= fim) {
                        checkbox.checked = true;
                    } else {
                        checkbox.checked = false;
                    }
                });

                const todosSelecionados = [...checkboxes].every(checkbox => checkbox.checked);
                const nenhumMarcado = [...checkboxes].every(cb => !cb.checked);
                selecionarTodos.checked = todosSelecionados;
                selecionarTodos.indeterminate = !todosSelecionados && !nenhumMarcado;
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
