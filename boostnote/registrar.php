<?php 
// Inclui o arquivo de conexão com o banco de dados
include 'conexao.php';

$erro_db = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST'){
    // Limpa e armazena os dados do formulário
    $nome = mysqli_real_escape_string($conexao, $_POST['nome']);
    $email = mysqli_real_escape_string($conexao, $_POST['email']);
    $senha_bruta = $_POST['senha'];

    // 1. Verifica se a escola foi selecionada
    if (!isset($_POST['escola_id']) || empty($_POST['escola_id'])) {
        $erro_db = "Selecione uma escola para continuar.";
    } else {
        $escola_id = intval($_POST['escola_id']);

        // 2. Verifica se o email já existe
        $stmt_check = $conexao->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $erro_db = "Este e-mail já está registrado. Tente outro ou faça login.";
        } else {
            // 3. Insere o novo usuário
            $senha_hash = password_hash($senha_bruta, PASSWORD_DEFAULT);
            // ATENÇÃO: Adicionei 'escola_id' ao INSERT para refletir a necessidade de vincular o usuário a uma escola.
            $stmt_insert = $conexao->prepare("INSERT INTO usuarios (nome, email, senha, escola_id, nivel) VALUES (?, ?, ?, ?, 0)");
            
            if ($stmt_insert) {
                $stmt_insert->bind_param("sssi", $nome, $email, $senha_hash, $escola_id);
                
                if ($stmt_insert->execute()) {
                    // Redireciona para login com mensagem de sucesso
                    header("Location: login.php?msg=Conta criada com sucesso! Faça seu login.");
                    exit();
                } else {
                    $erro_db = "Erro ao registrar usuário: " . $stmt_insert->error;
                }
                $stmt_insert->close();
            } else {
                $erro_db = "Erro de preparação (INSERT): " . $conexao->error;
            }
        }
        $stmt_check->close();
    }
}

// === Lógica para buscar escolas para o dropdown ===
$escolas = [];
$result_escolas = $conexao->query("SELECT id, nome FROM escolas ORDER BY nome");
if ($result_escolas) {
    while ($row = $result_escolas->fetch_assoc()) {
        $escolas[] = $row;
    }
}

?>

<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cadastro - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            /* Fundo gradiente dramático */
            background: linear-gradient(-45deg, #4e34e5, #0e7490, #4e34e5, #0e7490);
            background-size: 400% 400%;
            animation: gradientBG 18s ease infinite;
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
        
        .animate-fade-in {
            animation: fadeInUp 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            opacity: 0;
        }
        
        /* Efeito de Vidro Aprimorado (Glassmorphism) */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            transition: transform 0.1s ease-out; /* Transição para o tilt */
            will-change: transform;
            transform-style: preserve-3d;
            perspective: 1000px;
        }

        /* Estilo dos campos de input no Glassmorphism */
        .glass-input {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            transition: all 0.3s;
        }
        .glass-input:focus {
            background: rgba(255, 255, 255, 0.2);
            border-color: #7c3aed; /* Cor de foco roxa */
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.5);
        }
        /* Cor dos placeholders */
        .glass-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        /* Estilo para o select */
        .glass-select option {
            background-color: #1a1a2e; /* Fundo escuro para opções */
            color: white;
        }
    </style>
</head>
<body class="flex justify-center items-center min-h-screen text-white p-4">

    <!-- Card Principal com Tilt Effect -->
    <div id="registerCard" class="glass-card w-full max-w-md p-8 md:p-10 text-center rounded-[2rem] animate-fade-in">
        
        <!-- Ícone SVG de "Boost" -->
        <svg class="mx-auto w-14 h-14 md:w-16 md:h-16 text-cyan-300 mb-4 drop-shadow-xl" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2l8 8-8 8-8-8z"></path>
            <path d="M12 18v4"></path>
            <path d="M16 14l-4 4-4-4"></path>
        </svg>

        <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight mb-8 drop-shadow-lg">
            Crie sua Conta
        </h2>

        <!-- Mensagem de Erro do Servidor -->
        <?php if ($erro_db): ?>
            <div class="bg-red-500/30 text-red-100 p-4 rounded-xl mb-4 text-sm font-semibold border border-red-400/50" id="dbError">
                <i class="bi bi-x-octagon-fill mr-2"></i> <?php echo htmlspecialchars($erro_db); ?>
            </div>
        <?php endif; ?>

        <!-- Formulário de Registro -->
        <form id="registerForm" method="POST" action="registrar.php" class="text-left space-y-5">
            
            <!-- Campo Nome -->
            <div>
                <label for="nome" class="block text-sm font-semibold mb-2 text-white/80">Nome Completo</label>
                <div class="relative flex items-center">
                    <i class="bi bi-person-fill absolute left-3 text-white/60"></i>
                    <input type="text" id="nome" name="nome" required class="glass-input w-full pl-10 pr-4 py-3 rounded-xl focus:outline-none" placeholder="Seu nome" autocomplete="name" />
                </div>
            </div>

            <!-- Campo E-mail -->
            <div>
                <label for="email" class="block text-sm font-semibold mb-2 text-white/80">E-mail</label>
                <div class="relative flex items-center">
                    <i class="bi bi-envelope-fill absolute left-3 text-white/60"></i>
                    <input type="email" id="email" name="email" required class="glass-input w-full pl-10 pr-4 py-3 rounded-xl focus:outline-none" placeholder="exemplo@escola.com" autocomplete="email" />
                </div>
                <p id="email-error" class="text-red-300 text-xs mt-1 hidden">E-mail inválido ou campo obrigatório.</p>
            </div>

            <!-- Campo Senha -->
            <div>
                <label for="senha" class="block text-sm font-semibold mb-2 text-white/80">Senha</label>
                <div class="relative flex items-center">
                    <i class="bi bi-lock-fill absolute left-3 text-white/60"></i>
                    <input type="password" id="senha" name="senha" required class="glass-input w-full pl-10 pr-4 py-3 rounded-xl focus:outline-none" placeholder="Mínimo 6 caracteres" autocomplete="new-password" minlength="6" />
                </div>
                <p id="senha-error" class="text-red-300 text-xs mt-1 hidden">A senha deve ter pelo menos 6 caracteres.</p>
            </div>

            <!-- Campo Seleção de Escola -->
            <div>
                <label for="escola_id" class="block text-sm font-semibold mb-2 text-white/80">Sua Escola</label>
                <div class="relative flex items-center">
                    <i class="bi bi-building-fill absolute left-3 text-white/60 pointer-events-none"></i>
                    <select id="escola_id" name="escola_id" required class="glass-input glass-select appearance-none w-full pl-10 pr-10 py-3 rounded-xl focus:outline-none cursor-pointer">
                        <option value="" disabled selected>Selecione a sua escola...</option>
                        <?php foreach ($escolas as $escola): ?>
                            <option value="<?php echo $escola['id']; ?>"><?php echo htmlspecialchars($escola['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <i class="bi bi-chevron-down absolute right-3 text-white/60 pointer-events-none"></i>
                </div>
                <p id="escola-error" class="text-red-300 text-xs mt-1 hidden">Por favor, selecione sua escola.</p>
            </div>

            <!-- Botão de Registro -->
            <button type="submit" class="w-full py-3 md:py-4 mt-6 text-lg font-bold rounded-full bg-white text-[#4e34e5] no-underline select-none transition-all duration-300 hover:bg-white/90 hover:shadow-xl hover:shadow-[#4e34e5]/60 focus:outline-none focus:ring-4 focus:ring-white/50 transform translateZ(20px)">
                Registrar
            </button>
            
            <!-- Link para Login -->
            <div class="text-center pt-4">
                <a href="login.php" class="text-white/80 hover:text-white transition-colors duration-200 text-sm font-medium">
                    <i class="bi bi-arrow-left-circle-fill mr-1"></i> Já tenho uma conta
                </a>
            </div>
            
            <!-- Botão Voltar (Para a Tela Inicial) -->
            <div class="text-center pt-2">
                <a href="boostnote.php" class="text-cyan-300/80 hover:text-cyan-300 transition-colors duration-200 text-xs font-light">
                    Voltar para a tela inicial
                </a>
            </div>
        </form>

    </div>

    <script>
        // === Efeito Parallax/Tilt 3D para o cartão ===
        const card = document.getElementById('registerCard');
        const sensitivity = 8; 

        document.addEventListener('mousemove', (e) => {
            if (window.innerWidth < 768) return; // Desativa em telas pequenas
            
            const x = e.clientX;
            const y = e.clientY;

            const rect = card.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            const offsetX = (x - centerX) / (rect.width / 2);
            const offsetY = (y - centerY) / (rect.height / 2);

            const rotateY = offsetX * sensitivity;
            const rotateX = -offsetY * sensitivity;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(1.01)`;
        });

        document.addEventListener('mouseleave', () => {
            if (window.innerWidth < 768) return;
            card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale(1)';
        });

        // === Validação Básica do Formulário (Client-side) ===
        const form = document.getElementById('registerForm');

        form.addEventListener('submit', function(event) {
            let isValid = true;
            
            // Validação de E-mail (mínima)
            const emailInput = document.getElementById('email');
            const emailError = document.getElementById('email-error');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(emailInput.value.trim())) {
                emailError.classList.remove('hidden');
                emailInput.classList.add('border-red-400', 'ring-red-400');
                isValid = false;
            } else {
                emailError.classList.add('hidden');
                emailInput.classList.remove('border-red-400', 'ring-red-400');
            }

            // Validação de Senha (min length 6)
            const senhaInput = document.getElementById('senha');
            const senhaError = document.getElementById('senha-error');
            
            if (senhaInput.value.length < 6) {
                senhaError.classList.remove('hidden');
                senhaInput.classList.add('border-red-400', 'ring-red-400');
                isValid = false;
            } else {
                senhaError.classList.add('hidden');
                senhaInput.classList.remove('border-red-400', 'ring-red-400');
            }
            
            // Validação de Escola
            const escolaInput = document.getElementById('escola_id');
            const escolaError = document.getElementById('escola-error');
            
            if (escolaInput.value === "") {
                escolaError.classList.remove('hidden');
                escolaInput.classList.add('border-red-400', 'ring-red-400');
                isValid = false;
            } else {
                escolaError.classList.add('hidden');
                escolaInput.classList.remove('border-red-400', 'ring-red-400');
            }


            if (!isValid) {
                event.preventDefault(); // Impede o envio se a validação falhar
            }
        });

        // Oculta a mensagem de erro do DB após 5 segundos
        const dbError = document.getElementById('dbError');
        if (dbError) {
            setTimeout(() => {
                dbError.remove();
            }, 5000);
        }
    </script>
</body>
</html>
