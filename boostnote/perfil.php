<?php
// Inicia a sessão no topo, antes de qualquer saída
session_start();

// O arquivo 'conexao.php' deve conter a lógica para criar o objeto $conexao (MySQLi)
// Exemplo: $conexao = new mysqli($host, $user, $pass, $db);
include 'conexao.php';

// Redireciona se o usuário não estiver logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// 1. Definição do ID do usuário logado
$usuario_id = intval($_SESSION['usuario_id']);
$nome = "Usuário Desconhecido";
$avatar = null; // Nome do arquivo do avatar

// 2. Busca dados do usuário (nome e avatar)
$stmt_usuario = $conexao->prepare("SELECT nome, avatar FROM usuarios WHERE id = ?");

if ($stmt_usuario) {
    $stmt_usuario->bind_param("i", $usuario_id);
    $stmt_usuario->execute();
    $result_usuario = $stmt_usuario->get_result();

    if ($result_usuario->num_rows > 0) {
        $dados_usuario = $result_usuario->fetch_assoc();
        $nome = htmlspecialchars($dados_usuario['nome']);
        $avatar = $dados_usuario['avatar'];
    }
    $stmt_usuario->close();
}

// Define o caminho do avatar
$caminho_avatar = ($avatar)
    ? 'uploads/avatares/' . htmlspecialchars($avatar)
    : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/icons/person-circle.svg'; // Ícone padrão mais novo/limpo

// 3. Busca histórico de empréstimos do usuário
$stmt_historico = $conexao->prepare("
    SELECT 
        e.nome AS equipamento_nome, 
        h.data_retirada, 
        h.data_devolucao
    FROM historico_emprestimos h
    INNER JOIN equipamentos e ON h.equipamento_id = e.id
    WHERE h.usuario_id = ?
    ORDER BY h.data_retirada DESC
");

$historico_emprestimos = [];
if ($stmt_historico) {
    $stmt_historico->bind_param("i", $usuario_id);
    $stmt_historico->execute();
    $resultado_historico = $stmt_historico->get_result();

    if ($resultado_historico) {
        $historico_emprestimos = $resultado_historico->fetch_all(MYSQLI_ASSOC);
    }
    $stmt_historico->close();
}

// Fecha a conexão após o uso
$conexao->close();
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - BoostNote ✨</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6a11cb;
            --secondary-color: #2575fc;
        }
        body { 
            font-family: 'Inter', sans-serif;
            transition: all 0.5s ease;
        }
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .bg-gradient-animate {
            background-image: linear-gradient(-45deg, var(--primary-color), var(--secondary-color), var(--primary-color), var(--secondary-color));
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
        }
        .avatar-circle {
            border-radius: 50%;
            width: 150px;
            height: 150px;
            object-fit: cover;
            /* Borda sutil e elegante */
            border: 5px solid rgba(255, 255, 255, 0.4); 
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.4), 0 0 10px rgba(255, 255, 255, 0.2);
        }
        .edit-icon {
            position: absolute;
            bottom: 5px; /* Ajuste sutil */
            right: 5px; /* Ajuste sutil */
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color)); /* Gradiente no ícone */
            border-radius: 50%;
            padding: 10px; /* Mais padding */
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            backdrop-filter: blur(5px);
            border: 3px solid white; /* Borda branca para destaque */
            width: 45px; 
            height: 45px; 
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }
        .edit-icon:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.5);
        }
        .card-profile {
            animation: fadeInUp 0.8s ease-out forwards;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px); /* Efeito blur mais intenso */
        }
        .table th, .table td {
            padding: 1rem;
        }
        .table thead {
            background-color: rgba(255, 255, 255, 0.2);
        }
        .table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.1); /* Efeito hover na linha */
        }
    </style>
</head>
<body class="bg-gradient-animate text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full max-w-7xl flex justify-between items-center py-4 px-6 fixed top-0 left-1/2 -translate-x-1/2 z-50 transition-all duration-300">
        <div class="text-3xl font-black tracking-widest drop-shadow-lg text-white">
            Boost<span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-sky-500">Note</span>
        </div>
        <a href="tela_inicial.php" class="bg-white/30 hover:bg-white/40 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-5 flex items-center gap-2 text-base font-semibold shadow-lg hover:shadow-xl">
            <i class="bi bi-arrow-left-circle-fill"></i> Voltar
        </a>
    </nav>
    
    <h1 class="text-5xl md:text-6xl font-extrabold mb-10 drop-shadow-xl mt-24 md:mt-32 uppercase tracking-wider">Meu Perfil</h1>

    <div class="card-profile rounded-[2.5rem] p-8 md:p-16 max-w-4xl w-full text-center shadow-[0_20px_50px_rgba(0,0,0,0.5)]">
        
        <?php if (isset($_GET['sucesso']) || isset($_GET['erro'])): ?>
            <div class="p-4 rounded-xl mb-8 font-bold text-center transition-all duration-300 shadow-xl
                <?= (isset($_GET['sucesso'])) ? 'bg-green-500/80 text-white' : 'bg-red-500/80 text-white'; ?>">
                <?php
                    if (isset($_GET['sucesso']) && $_GET['sucesso'] == 'nome_atualizado') {
                        echo '✅ Nome atualizado com sucesso!';
                    } elseif (isset($_GET['erro']) && $_GET['erro'] == 'nome_vazio') {
                        echo '❌ Erro: O nome não pode ser vazio.';
                    } elseif (isset($_GET['erro'])) {
                        echo '⚠️ Ocorreu um erro. Tente novamente.';
                    }
                ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col items-center mb-12">
            <div class="relative inline-block mb-4">
                <?php if ($avatar): ?>
                    <img src="<?= $caminho_avatar ?>" alt="Foto de Perfil" class="avatar-circle">
                <?php else: ?>
                    <div class="avatar-circle flex items-center justify-center text-8xl text-white/90 bg-white/20">
                        <i class="bi bi-person-circle"></i>
                    </div>
                <?php endif; ?>
                <a href="upload_foto.php" class="edit-icon">
                    <i class="bi bi-camera-fill text-white text-xl"></i>
                </a>
            </div>
            
            <div id="nomeDisplay" class="flex items-center justify-center transition-opacity duration-300 <?= isset($_GET['sucesso']) ? 'hidden' : '' ?>">
                <h2 class="text-3xl md:text-4xl font-bold tracking-tight"><?= $nome ?></h2>
                <button id="editNameBtn" class="ml-4 text-white/80 hover:text-white transition-colors duration-300 focus:outline-none">
                    <i class="bi bi-pencil-square text-3xl"></i>
                </button>
            </div>

            <form id="editNameForm" method="POST" action="editar_nome.php" class="hidden flex flex-col sm:flex-row items-center mt-4 w-full justify-center max-w-md" onsubmit="return validateName()">
                <input type="text" name="novo_nome" id="novo_nome" value="<?= $nome ?>" class="w-full bg-white/30 text-white placeholder-white/80 rounded-xl px-5 py-3 border-2 border-white/40 focus:outline-none focus:ring-4 focus:ring-sky-400/50 transition-all duration-300 font-medium text-lg mb-3 sm:mb-0 sm:mr-3 shadow-inner" minlength="4" required>
                <div class="flex gap-3">
                    <button type="submit" class="bg-sky-500 hover:bg-sky-600 transition-all duration-300 rounded-xl py-3 px-6 text-base font-bold shadow-lg">Salvar</button>
                    <button type="button" id="cancelEditBtn" class="bg-red-500/80 hover:bg-red-600/90 transition-all duration-300 rounded-xl py-3 px-6 text-base font-bold">Cancelar</button>
                </div>
            </form>
            <p id="nameError" class="text-red-300 font-semibold mt-2 hidden transition-all duration-300">O nome deve ter no mínimo 4 caracteres. ⚠️</p>
        </div>

        ---

        <h3 class="text-2xl md:text-3xl font-bold mb-6 mt-8 tracking-wide text-white/95">
            <i class="bi bi-clock-history mr-3"></i> Histórico de Empréstimos
        </h3>

        <div class="table-responsive w-full overflow-x-auto shadow-2xl rounded-2xl">
            <table class="table w-full text-left rounded-2xl overflow-hidden border-collapse">
                <thead class="bg-white/30">
                    <tr>
                        <th class="p-4 text-base font-extrabold text-white uppercase tracking-wider">Equipamento</th>
                        <th class="p-4 text-base font-extrabold text-white uppercase tracking-wider">Retirada</th>
                        <th class="p-4 text-base font-extrabold text-white uppercase tracking-wider">Devolução</th>
                    </tr>
                </thead>
                <tbody class="bg-white/10">
                    <?php
                    if (!empty($historico_emprestimos)) {
                        foreach ($historico_emprestimos as $item) {
                            $data_devolucao = $item['data_devolucao']
                                ? htmlspecialchars($item['data_devolucao'])
                                : '<span class="bg-yellow-500/80 text-white font-bold px-3 py-1 rounded-full text-xs shadow-md">EMPRESTADO</span>';
                            
                            echo "<tr class='border-t border-white/10'>
                                    <td class='p-4 font-medium'>" . htmlspecialchars($item['equipamento_nome']) . "</td>
                                    <td class='p-4 text-white/80'>" . htmlspecialchars($item['data_retirada']) . "</td>
                                    <td class='p-4 font-bold'>" . $data_devolucao . "</td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3' class='p-6 text-center text-white/70 italic'>😔 Nenhum registro de empréstimo encontrado. Comece a usar o sistema!</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="mt-10 flex flex-col md:flex-row justify-center items-center gap-4">
            <a href="logout.php" class="inline-block bg-red-600 hover:bg-red-700 transition-colors duration-300 rounded-full py-3 px-8 text-base font-bold shadow-lg hover:shadow-xl transform hover:scale-[1.02] active:scale-[0.98]">
                <i class="bi bi-box-arrow-right mr-2"></i> Sair da Conta
            </a>
        </div>
    </div>

    <script>
        const nameDisplay = document.getElementById('nomeDisplay');
        const editNameBtn = document.getElementById('editNameBtn');
        const editNameForm = document.getElementById('editNameForm');
        const cancelEditBtn = document.getElementById('cancelEditBtn');
        const nameError = document.getElementById('nameError');
        const novoNomeInput = document.getElementById('novo_nome');
        const originalName = "<?= $nome ?>"; // Armazena o nome original

        // Função para alternar entre visualização e edição
        function toggleNameEdit(showForm) {
            if (showForm) {
                nameDisplay.classList.add('hidden');
                editNameForm.classList.remove('hidden');
                novoNomeInput.focus();
            } else {
                nameDisplay.classList.remove('hidden');
                editNameForm.classList.add('hidden');
                nameError.classList.add('hidden');
                novoNomeInput.value = originalName; // Restaura o valor original
            }
        }

        // Exibe o formulário de edição
        editNameBtn.addEventListener('click', () => {
            toggleNameEdit(true);
        });

        // Esconde o formulário de edição e cancela
        cancelEditBtn.addEventListener('click', () => {
            toggleNameEdit(false);
        });

        // Valida o nome antes de enviar o formulário
        function validateName() {
            const novoNome = novoNomeInput.value.trim();
            if (novoNome.length < 4) {
                nameError.classList.remove('hidden');
                return false;
            }
            nameError.classList.add('hidden');
            return true;
        }

        // Ocultar o formulário após um sucesso (para limpar a URL depois, se necessário)
        // Isso é opcional, mas garante que a interface esteja limpa após um refresh com 'sucesso' na URL
        window.history.replaceState({}, document.title, window.location.pathname); 
    </script>
</body>
</html>