<?php
session_start();
include 'conexao.php'; // Inclui a conexão com o banco de dados

// CRÍTICO: Garante que apenas administradores (nível 1) possam acessar a página
// E que o ID da escola esteja definido na sessão.
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: tela_inicial.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']); // Obtém o ID da escola do administrador logado

// Lógica para EXCLUIR um equipamento
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_equipamento'])) {
    $id_equipamento = intval($_POST['id_equipamento']); // Garante que o ID é um inteiro

    // --- LÓGICA CORRIGIDA: Checagem de propriedade antes de excluir ---
    
    // 1. Verificar se o equipamento pertence à escola logada
    $sql_check_owner = "SELECT id FROM equipamentos WHERE id = ? AND escola_id = ?";
    $stmt_check_owner = $conexao->prepare($sql_check_owner);
    
    if ($stmt_check_owner) {
        $stmt_check_owner->bind_param("ii", $id_equipamento, $escola_id);
        $stmt_check_owner->execute();
        $resultado_owner = $stmt_check_owner->get_result();
        $stmt_check_owner->close();

        if ($resultado_owner->num_rows === 0) {
            // Se o equipamento não existir ou não pertencer à escola, aborta
            header("Location: excluir_equipamentos.php?erro=nao_pertence");
            exit();
        }
    } else {
        echo "Erro na preparação da checagem: " . $conexao->error;
        exit();
    }


    // 2. Procede com a exclusão, que agora é segura porque a propriedade foi verificada

    // PASSO 1: Excluir os registros filhos na tabela 'historico_emprestimos'
    // Usando Prepared Statements para segurança
    $sql_filhos = "DELETE FROM historico_emprestimos WHERE equipamento_id = ?";
    $stmt_filhos = $conexao->prepare($sql_filhos);
    
    if ($stmt_filhos) {
        $stmt_filhos->bind_param("i", $id_equipamento);
        
        if ($stmt_filhos->execute()) {
            $stmt_filhos->close();
            
            // PASSO 2: Excluir o registro pai (equipamento)
            // Incluímos 'escola_id' na exclusão como medida extra de segurança, 
            // embora a verificação acima já garanta isso.
            $sql_pai = "DELETE FROM equipamentos WHERE id = ? AND escola_id = ?";
            $stmt_pai = $conexao->prepare($sql_pai);
            
            if ($stmt_pai) {
                $stmt_pai->bind_param("ii", $id_equipamento, $escola_id);
                
                if ($stmt_pai->execute()) {
                    $stmt_pai->close();
                    header("Location: excluir_equipamentos.php?sucesso=1");
                    exit();
                } else {
                    echo "Erro ao excluir o equipamento: " . $conexao->error;
                }
            } else {
                echo "Erro na preparação da exclusão do pai: " . $conexao->error;
            }
            
        } else {
            echo "Erro ao excluir os registros de histórico: " . $conexao->error;
        }
    } else {
        echo "Erro na preparação da exclusão de histórico: " . $conexao->error;
    }
}

// --- LÓGICA CORRIGIDA: Listar apenas equipamentos da escola atual (Usando Prepared Statements) ---
// Note que não há filtro por tipo aqui, mas a consulta deve incluir a escola_id
$query = "SELECT id, nome, tipo FROM equipamentos WHERE escola_id = ? ORDER BY id DESC";
$stmt_query = $conexao->prepare($query);
$res = null;

if ($stmt_query) {
    $stmt_query->bind_param("i", $escola_id); 
    $stmt_query->execute();
    $res = $stmt_query->get_result();
    $stmt_query->close();
} else {
    // Em caso de erro, $res permanece null, e a tabela abaixo exibirá a mensagem de erro
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excluir Equipamentos - BoostNote</title>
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

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Excluir Equipamentos</h1>
        
        <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
            <div class="bg-green-500/80 p-4 rounded-xl mb-6 text-white font-bold animate-[fadeInUp_0.5s_ease-in-out]">
                Equipamento excluído com sucesso!
            </div>
        <?php endif; ?>

        <!-- Lista de equipamentos para exclusão -->
        <div class="bg-white/10 p-6 rounded-2xl mb-8 overflow-x-auto">
            <h2 class="text-2xl font-bold mb-4">Selecione para excluir</h2>
            <table class="min-w-full text-left table-auto">
                <thead>
                    <tr class="text-gray-300 border-b border-gray-400">
                        <th class="px-4 py-2">ID</th>
                        <th class="px-4 py-2">Nome</th>
                        <th class="px-4 py-2">Tipo</th>
                        <th class="px-4 py-2">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($res->num_rows > 0): ?>
                        <?php while ($equipamento = $res->fetch_assoc()): ?>
                            <tr class="hover:bg-white/20 transition-colors">
                                <td class="px-4 py-2"><?php echo $equipamento['id']; ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($equipamento['nome']); ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($equipamento['tipo']); ?></td>
                                <td class="px-4 py-2">
                                    <button 
                                        type="button"
                                        class="excluir-btn bg-red-500 hover:bg-red-600 text-white py-1 px-4 rounded-full font-bold shadow-lg transition-colors"
                                        data-id="<?php echo $equipamento['id']; ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="px-4 py-2 text-center text-gray-400">Nenhum equipamento encontrado.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <a href="tela_adm.php"
            class="mt-8 inline-block bg-white/20 hover:bg-white/30 rounded-full py-3 px-8 text-sm md:text-base font-semibold">
            Voltar
        </a>
    </div>

    <!-- Modal de Confirmação de Exclusão -->
    <div id="modalExcluir" class="fixed inset-0 bg-black/50 z-50 hidden justify-center items-center p-4">
        <div class="bg-white/10 backdrop-blur-md rounded-3xl p-8 max-w-sm w-full text-center shadow-2xl">
            <h2 class="text-xl font-semibold mb-6">Tem certeza que deseja excluir?</h2>
            <p class="text-sm text-white/80 mb-6">Esta ação não poderá ser desfeita.</p>
            <div class="flex justify-center gap-4">
                <form id="formExcluir" method="POST" action="excluir_equipamentos.php" class="inline-block">
                    <input type="hidden" id="idEquipamentoExcluir" name="id_equipamento" value="">
                    <button type="submit" class="py-3 px-8 font-bold border-2 border-white rounded-full bg-red-500 text-white no-underline transition-all duration-300 hover:bg-red-600 hover:text-white">Sim, excluir</button>
                </form>
                <button id="cancelarExcluir" class="py-3 px-8 font-bold border-2 border-white rounded-full bg-transparent text-white no-underline transition-all duration-300 hover:bg-white hover:text-purple-600">Cancelar</button>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalExcluir = document.getElementById('modalExcluir');
            const cancelarExcluirBtn = document.getElementById('cancelarExcluir');
            const idEquipamentoInput = document.getElementById('idEquipamentoExcluir');
            
            // Adiciona evento de clique para todos os botões de exclusão
            document.querySelectorAll('.excluir-btn').forEach(button => {
                button.addEventListener('click', () => {
                    const equipamentoId = button.getAttribute('data-id');
                    idEquipamentoInput.value = equipamentoId;
                    modalExcluir.classList.remove('hidden');
                    modalExcluir.classList.add('flex');
                });
            });

            // Fecha o modal ao clicar no botão "Cancelar"
            cancelarExcluirBtn.addEventListener('click', () => {
                modalExcluir.classList.add('hidden');
                modalExcluir.classList.remove('flex');
            });

            // Fecha o modal ao clicar fora dele
            modalExcluir.addEventListener('click', (e) => {
                if (e.target === modalExcluir) {
                    modalExcluir.classList.add('hidden');
                    modalExcluir.classList.remove('flex');
                }
            });
        });
    </script>
</body>
</html>
