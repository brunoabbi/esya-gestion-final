<?php
require_once 'includes/config.php';

// Configuración específica para la página
$page_title = APP_NAME . ' - Divisiones ESyA';
$breadcrumb = [
    ['url' => 'inicio.php', 'text' => 'Inicio'],
    ['url' => 'formacion_agentes.php', 'text' => 'Formación de Agentes'],
    ['text' => 'Sistema ESyA']
];

$divisions = [
    [
        'icon' => 'assets/cuerpo.png',
        'title' => 'División Cuerpo',
        'description' => 'Gestión administrativa y operativa del cuerpo de cadetes',
        'url' => 'login.php?division=jefatura_cuerpo'
    ],
    [
        'icon' => 'assets/jefaturadeestudio.png',
        'title' => 'Jefatura de Estudio',
        'description' => 'Coordinación académica y planes de estudio',
        'url' => 'login.php?division=jefatura_estudios'
    ],
    [
        'icon' => 'assets/enfermeria.png',
        'title' => 'Enfermería',
        'description' => 'Atención médica y seguimiento sanitario',
        'url' => 'login.php?division=servicios_medicos'
    ],
    [
        'icon' => 'assets/ayudantia.png',
        'title' => 'Ayudantía',
        'description' => 'Servicios de apoyo y asistencia administrativa',
        'url' => 'login.php?division=ayudantia'
    ]
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($page_title) ?></title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Estilos unificados -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/unified_header_footer.css">
  
  <style>
    body { 
        font-family: 'Inter', sans-serif; 
        background: linear-gradient(135deg, #1b2b44, #243b55, #111827);
        min-height: 100vh;
    }
    .division-card {
        transition: all 0.3s ease;
    }
    .division-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
    }
    .dropdown-menu {
      display: none;
      opacity: 0;
      transform: translateY(-10px);
      transition: all 0.3s ease;
    }
    .dropdown-menu.active {
      display: block;
      opacity: 1;
      transform: translateY(0);
    }
    #dropdownOverlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: transparent;
      z-index: 40;
    }
    #dropdownOverlay.active {
      display: block;
    }
  </style>
</head>

<body class="min-h-screen flex flex-col text-gray-100">

  <!-- Navbar -->
  <nav class="fixed top-0 w-full z-50 bg-black/30 backdrop-blur-md border-b border-white/10 shadow-md">
    <div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center">
      <a href="inicio.php" class="flex items-center space-x-3 text-white font-bold tracking-wide text-lg">
        <img src="assets/logo.png" alt="Logo" class="w-9">
      </a>
      <div class="relative">
        <button id="menuButton" class="px-3 py-1 bg-white/10 hover:bg-white/20 rounded-md transition text-sm flex items-center">
          <span>Menú</span>
          <span class="ml-1">▼</span>
        </button>
        <div id="dropdownMenu" class="dropdown-menu absolute right-0 mt-2 bg-gray-900/95 border border-white/10 rounded-lg shadow-lg overflow-hidden z-50">
          <a href="inicio.php" class="block px-4 py-2 text-sm hover:bg-blue-600 hover:text-white transition-colors">Inicio</a>
          <a href="nuestrahistoria.php" class="block px-4 py-2 text-sm hover:bg-blue-600 hover:text-white transition-colors">Nuestra Historia</a>
         
        </div>
      </div>
    </div>
  </nav>
  
  <!-- Overlay para cerrar menú al hacer clic fuera -->
  <div id="dropdownOverlay"></div>

  <!-- Main Content -->
  <main class="flex-1 flex flex-col items-center justify-center pt-28 pb-16 px-4">
    <h1 class="text-3xl sm:text-4xl font-extrabold text-white mb-4 text-center">
      Escuela de Suboficiales y Agentes
    </h1>
    <p class="text-lg text-gray-300 mb-12 text-center">Selecciona la División a la que Quieres Acceder</p>

    <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4 max-w-6xl w-full">
      <?php foreach ($divisions as $division): ?>
      <!-- Division Card -->
      <a href="<?= $division['url'] ?>" 
         class="division-card bg-black border border-black rounded-2xl p-6 flex flex-col items-center text-center 
                shadow-lg hover:shadow-2xl hover:bg-white/10 hover:border-white transition-all">
        <img src="<?= $division['icon'] ?>" alt="<?= $division['title'] ?>" class="w-16 mb-4 drop-shadow-md">
        <h2 class="text-lg font-semibold text-white mb-2"><?= htmlspecialchars($division['title']) ?></h2>
        <p class="text-gray-300 text-xs leading-relaxed">
          <?= htmlspecialchars($division['description']) ?>
        </p>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Back button -->
    <div class="mt-12">
      <a href="formacion_agentes.php" class="px-5 py-1.5 rounded-xl font-semibold bg-gradient-to-r from-gray-600 to-gray-700 text-white text-sm shadow-md hover:shadow-lg hover:from-gray-700 hover:to-gray-800 transition">
        ← Volver a Formación
      </a>
    </div>
  </main>

  <!-- Footer -->
  <footer class="bg-black/30 border-t border-white/10 py-4 backdrop-blur-sm mt-auto">
    <div class="max-w-7xl mx-auto text-center">
      <p class="text-sm text-gray-400">
        © 2025 Sistema Web de Gestión - Escuela de Suboficiales y Agentes "Agente Juan José Vides"
      </p>
    </div>
  </footer>

  <!-- JavaScript para el dropdown -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const menuButton = document.getElementById('menuButton');
      const dropdownMenu = document.getElementById('dropdownMenu');
      const dropdownOverlay = document.getElementById('dropdownOverlay');
      
      // Función para abrir el menú
      function openMenu() {
        dropdownMenu.classList.add('active');
        dropdownOverlay.classList.add('active');
      }
      
      // Función para cerrar el menú
      function closeMenu() {
        dropdownMenu.classList.remove('active');
        dropdownOverlay.classList.remove('active');
      }
      
      // Alternar menú al hacer clic en el botón
      menuButton.addEventListener('click', function(e) {
        e.stopPropagation();
        if (dropdownMenu.classList.contains('active')) {
          closeMenu();
        } else {
          openMenu();
        }
      });
      
      // Cerrar menú al hacer clic fuera
      dropdownOverlay.addEventListener('click', closeMenu);
      
      // Cerrar menú al seleccionar una opción
      dropdownMenu.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', closeMenu);
      });
      
      // Prevenir que el menú se cierre al hacer clic dentro del mismo
      dropdownMenu.addEventListener('click', function(e) {
        e.stopPropagation();
      });
    });
  </script>
</body>
</html>