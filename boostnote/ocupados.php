<?php
session_start();
include 'conexao.php'; // Conexão com o banco

// 🔒 Garante que o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// ✅ Consulta segura para listar equipamentos ocupados
$sql = "
    SELECT e.id, e.nome, e.tipo, e.obs, u.nome AS professor_nome
    FROM equipamentos e
    JOIN usuarios u ON e.professor = u.id
    WHERE e.status = 1
";

$stmt = $conexao->prepare($sql);
if (!$stmt) {
    die("Erro na preparação da query: " . $conexao->error);
}

$stmt->execute();
$resultado = $stmt->get_result();
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipamentos Ocupados - BoostNote</title>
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
        <i class="bi bi-box-arrow-right"></i> Voltar
    </a>
    </nav>
    
    <!-- Container -->
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-8 md:p-14 max-w-4xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-8 drop-shadow-lg">Equipamentos Ocupados</h1>

        <!-- Tabela -->
        <div class="table-responsive w-full overflow-x-auto">
            <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
                <thead class="bg-white/20">
                    <tr>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nome</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Tipo</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Observação</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Professor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                      if ($resultado && $resultado->num_rows > 0) {
                          while ($equipamentos = $resultado->fetch_assoc()) {
                              echo "<tr>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['nome']}</td>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['tipo']}</td>
                                      <td class='p-4 border-t border-white/10'>{$equipamentos['obs']}</td>
                                      <td class='p-4 border-t border-white/10 font-bold'>{$equipamentos['professor_nome']}</td>
                                    </tr>";
                          }
                      } else {
                          echo "<tr><td colspan='4' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhum equipamento está ocupado.</td></tr>";
                      }
                    ?>
                </tbody>
            </table>
        </div>

        <a href="tela_inicial.php" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">Voltar</a>
    </div>
</body>
</html>
