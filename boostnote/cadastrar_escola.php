<?php
// cadastrar_escola.php - Master Admin (Nível 3) - Cadastro de Novo Tenant/Escola

session_start();
include 'conexao.php'; 

// 1. SEGURANÇA CRÍTICA: RESTRINGIR ACESSO AO NÍVEL 3
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 3) {
    header("Location: login.php");
    exit();
}

$mensagem = '';
$mensagem_tipo = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Dados da Escola
    $nome_escola = trim($_POST['nome_escola'] ?? '');
    $cnpj = trim($_POST['cnpj'] ?? ''); // CNPJ é opcional, mas útil
    $cidade = trim($_POST['cidade'] ?? ''); // NOVO CAMPO: Cidade
    
    // Dados do Primeiro ADM da Escola (Nível 1)
    $adm_nome = trim($_POST['adm_nome'] ?? '');
    $adm_email = trim($_POST['adm_email'] ?? '');
    $adm_senha = $_POST['adm_senha'] ?? '';
    
    // Validação
    if (empty($nome_escola) || empty($cidade) || empty($adm_nome) || empty($adm_email) || empty($adm_senha)) {
        $mensagem = "Todos os campos obrigatórios (Nome da Escola, Cidade, Nome do ADM, E-mail, Senha) devem ser preenchidos.";
        $mensagem_tipo = 'red';
    } else {
        // Criptografia da Senha (Use sempre o PASSWORD_DEFAULT!)
        $senha_hash = password_hash($adm_senha, PASSWORD_DEFAULT);
        $nivel_adm = 1; // ADM Escolar
        $nivel_master = 3;

        // Inicia uma transação para garantir que ambos, Escola e ADM, sejam criados ou nenhum seja.
        $conexao->begin_transaction();
        
        try {
            // 1. INSERIR A NOVA ESCOLA (Adicionando a coluna 'cidade' na query)
            // IMPORTANTE: A tabela 'escolas' deve ter a coluna 'cidade'
            $sql_escola = "INSERT INTO escolas (nome, cnpj, cidade, status) VALUES (?, ?, ?, 'ativa')";
            $stmt_escola = $conexao->prepare($sql_escola);
            if (!$stmt_escola) throw new Exception("Erro ao preparar a criação da Escola: " . $conexao->error);
            
            // Binding de 3 strings: nome, cnpj, cidade
            $stmt_escola->bind_param("sss", $nome_escola, $cnpj, $cidade);
            $stmt_escola->execute();
            $nova_escola_id = $conexao->insert_id;
            $stmt_escola->close();
            
            // 2. INSERIR O PRIMEIRO ADM (NÍVEL 1)
            $sql_usuario = "INSERT INTO usuarios (nome, email, senha, nivel, escola_id) VALUES (?, ?, ?, ?, ?)"; 
            $stmt_usuario = $conexao->prepare($sql_usuario);
            
            if (!$stmt_usuario) throw new Exception("Erro ao preparar a criação do ADM: " . $conexao->error);
            
            // String de tipos: 'sssii' (3 strings, 2 inteiros)
            $stmt_usuario->bind_param('sssii', $adm_nome, $adm_email, $senha_hash, $nivel_adm, $nova_escola_id);

            $stmt_usuario->execute();
            $stmt_usuario->close();
            
            // 3. COMMIT (Confirmação da Transação)
            $conexao->commit();
            $mensagem = "Escola '{$nome_escola}' em {$cidade} e ADM '{$adm_nome}' criados com sucesso!";
            $mensagem_tipo = 'green';

            // Limpa os campos após o sucesso
            $_POST = []; 

        } catch (Exception $e) {
            // Em caso de erro, faz ROLLBACK para desfazer qualquer inserção parcial
            $conexao->rollback();
            $mensagem = "Erro Crítico ao Cadastrar: " . $e->getMessage();
            $mensagem_tipo = 'red';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Nova Escola - Master Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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

    <nav class="w-full flex justify-end items-center py-4 px-6 fixed top-0 left-0 z-50">
        <a href="tela_master.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base">
            <i class="bi bi-box-arrow-left"></i> Voltar
        </a>
    </nav>
    
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Cadastrar Nova Escola</h1>
        <p class="text-white/80 mb-6">Master Admin (Nível 3) - Criação de Novo Tenant</p>
            
        <?php if (!empty($mensagem)): ?>
            <div class="p-4 mb-6 rounded-xl shadow-lg text-white font-semibold flex items-center justify-center gap-2 <?php echo ($mensagem_tipo === 'green' ? 'bg-green-600/80' : 'bg-red-600/80'); ?>">
                <?php if ($mensagem_tipo === 'green'): ?>
                    <i class="bi bi-check-circle-fill"></i>
                <?php else: ?>
                    <i class="bi bi-exclamation-triangle-fill"></i>
                <?php endif; ?>
                <?php echo $mensagem; ?>
                <button onclick="this.parentElement.style.display='none'" class="text-white opacity-70 hover:opacity-100 ml-auto font-bold text-xl leading-none">&times;</button>
            </div>
        <?php endif; ?>

        <div class="bg-white/10 p-6 rounded-2xl">
            <h2 class="text-2xl font-bold mb-4 text-white">Detalhes da Nova Escola</h2>
            <form method="POST" action="cadastrar_escola.php" class="space-y-4 text-left">

                <fieldset class="border border-white/30 p-4 rounded-xl">
                    <legend class="text-indigo-300 px-2 text-lg font-semibold">Dados da Escola</legend>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <label for="nome_escola" class="font-medium text-white/80 mb-1">Nome da Escola (*)</label>
                            <input type="text" id="nome_escola" name="nome_escola" required 
                                class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-indigo-300 transition-all" 
                                value="<?php echo htmlspecialchars($_POST['nome_escola'] ?? ''); ?>">
                        </div>
                        <div class="flex flex-col">
                            <label for="cidade" class="font-medium text-white/80 mb-1">Cidade (*)</label>
                            <input type="text" id="cidade" name="cidade" required 
                                class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-indigo-300 transition-all" 
                                value="<?php echo htmlspecialchars($_POST['cidade'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="flex flex-col mt-4">
                        <label for="cnpj" class="font-medium text-white/80 mb-1">CNPJ (Opcional)</label>
                        <input type="text" id="cnpj" name="cnpj" 
                            class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-indigo-300 transition-all" 
                            value="<?php echo htmlspecialchars($_POST['cnpj'] ?? ''); ?>">
                    </div>
                </fieldset>

                <fieldset class="border border-white/30 p-4 rounded-xl">
                    <legend class="text-teal-300 px-2 text-lg font-semibold">Dados do ADM Escolar Inicial (Nível 1)</legend>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col">
                            <label for="adm_nome" class="font-medium text-white/80 mb-1">Nome Completo do ADM (*)</label>
                            <input type="text" id="adm_nome" name="adm_nome" required 
                                class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-teal-300 transition-all" 
                                value="<?php echo htmlspecialchars($_POST['adm_nome'] ?? ''); ?>">
                        </div>
                        <div class="flex flex-col">
                            <label for="adm_email" class="font-medium text-white/80 mb-1">E-mail do ADM (Login) (*)</label>
                            <input type="email" id="adm_email" name="adm_email" required 
                                class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-teal-300 transition-all" 
                                value="<?php echo htmlspecialchars($_POST['adm_email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="flex flex-col mt-4">
                        <label for="adm_senha" class="font-medium text-white/80 mb-1">Senha Inicial do ADM (*)</label>
                        <input type="password" id="adm_senha" name="adm_senha" required 
                            class="bg-white/20 border-none rounded-full py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-teal-300 transition-all">
                    </div>
                </fieldset>

                <div class="flex justify-center mt-6">
                    <button type="submit" class="bg-indigo-500 hover:bg-indigo-400 text-white py-3 px-8 rounded-full font-bold shadow-lg transition-colors duration-300 flex items-center gap-2">
                        <i class="bi bi-building-add"></i> Cadastrar Escola e ADM
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="text-center p-4 mt-8 text-sm text-white/50">
        &copy; <?php echo date("Y"); ?> BoostNote. Todos os direitos reservados.
    </div>

</body>
</html>
