<?php
// 1. Iniciar buffer de salida para evitar problemas con headers
ob_start();

// 2. Manejo de sesiones seguro - debe ser LO PRIMERO
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 3. Limpieza de sesión previa
$_SESSION = array(); // Vaciar array de sesión

// 4. Destruir y reiniciar sesión de forma segura
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

session_destroy();

// 5. Iniciar nueva sesión con ID regenerado
session_start();
session_regenerate_id(true);

// 6. Ahora incluir configuraciones y dependencias
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';

$auth = new Auth();

// 7. Redirección segura si ya está autenticado
if ($auth->isLoggedIn()) {
    if (!headers_sent()) {
        header("Location: dashboard.php");
        exit();
    } else {
        echo '<script>window.location.href = "dashboard.php";</script>';
        exit();
    }
}

// 8. Obtener información de la división
$division = filter_input(INPUT_GET, 'division', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '';
$division_names = [
    'jefatura_cuerpo' => 'Jefatura de Cuerpo',
    'jefatura_estudios' => 'Jefatura de Estudios',
    'servicios_medicos' => 'Servicios Médicos',
    'ayudantia' => 'Ayudantía'
];

$division_title = $division_names[$division] ?? 'Sistema ESyA';

// 9. Manejo de mensajes
$error = '';
$success = '';

if (isset($_GET['logout'])) {
    $success = 'Sesión cerrada correctamente';
}

// 10. Procesamiento del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $password = filter_input(INPUT_POST, 'password', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    if (empty($username) || empty($password)) {
        $error = "Usuario y contraseña son requeridos";
    } else {
        if ($auth->login($username, $password)) {
            if (!empty($division)) {
                $_SESSION['temp_auth']['division'] = $division;
                $_SESSION['temp_auth']['division_name'] = $division_title;
            }
            
            if (!headers_sent()) {
                header("Location: dashboard.php");
                exit();
            } else {
                echo '<script>window.location.href = "dashboard.php";</script>';
                exit();
            }
        } else {
            $error = "Credenciales incorrectas";
        }
    }
}

// 11. Limpiar buffer antes de enviar HTML
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars(APP_NAME) ?> - Login</title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Estilos unificados -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/unified_header_footer.css">
  
  <style>
    body { 
        font-family: 'Inter', sans-serif; 
        background: linear-gradient(135deg, #1b2b44, #243b55, #111827);
        min-height: 100vh;
    }
  </style>
</head>

<body class="flex flex-col min-h-screen text-gray-100">

  <!-- Navbar -->
  <nav class="fixed w-full top-0 z-50 backdrop-blur-md bg-black/30 border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
      <a href="inicio.php" class="flex items-center space-x-3 text-white font-bold tracking-wide text-lg">
        <img src="assets/logo.png" alt="Logo" class="w-8">
      </a>
      <a href="<?= !empty($division) ? 'esya.php' : 'inicio.php' ?>" 
         class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-full font-medium transition shadow-md">
        Volver
      </a>
    </div>
  </nav>

  <!-- Main Form -->
  <main class="flex-1 pt-20 flex items-center justify-center mb-40">
    <div class="backdrop-blur-xl bg-white/10 border border-white/20 shadow-2xl rounded-2xl p-6 sm:p-8 w-full max-w-sm mx-4">
      <div class="text-center mb-6">
        <img src="assets/logo.png" 
             alt="Logo Sistema" 
             class="mx-auto w-16 mb-4 drop-shadow-lg">
        
        <?php if (!empty($division)): ?>
          <div class="mb-4">
            <h3 class="text-lg font-semibold text-white"><?= htmlspecialchars($division_title) ?></h3>
            <p class="text-gray-300 text-sm">Acceso al sistema de gestión</p>
          </div>
        <?php endif; ?>

      </div>

      <?php if ($error): ?>
        <div class="bg-red-500/20 border border-red-500/30 text-red-200 px-4 py-3 rounded-lg mb-4 text-sm">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="bg-green-500/20 border border-green-500/30 text-green-200 px-4 py-3 rounded-lg mb-4 text-sm">
          <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="space-y-5">
        <?php if (!empty($division)): ?>
          <input type="hidden" name="division" value="<?= htmlspecialchars($division) ?>">
        <?php endif; ?>

        <!-- Usuario -->
        <div>
          <label for="username" class="block text-gray-200 font-medium text-sm">Usuario</label>
          <input type="text" id="username" name="username" required autofocus placeholder="Ingrese su usuario"
            class="w-full mt-2 px-4 py-2.5 rounded-xl bg-white/20 border border-white/30 text-white placeholder-gray-300 focus:ring-2 focus:ring-blue-400 focus:border-blue-400 focus:outline-none shadow-inner text-sm">
        </div>

        <!-- Contraseña -->
        <div>
          <label for="password" class="block text-gray-200 font-medium text-sm">Contraseña</label>
          <input type="password" id="password" name="password" required placeholder="********"
            class="w-full mt-2 px-4 py-2.5 rounded-xl bg-white/20 border border-white/30 text-white placeholder-gray-300 focus:ring-2 focus:ring-blue-400 focus:border-blue-400 focus:outline-none shadow-inner text-sm">
        </div>

        <!-- Botón -->
        <button type="submit"
          class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl font-semibold transition transform hover:scale-[1.02] shadow-lg text-sm">
          Ingresar
        </button>
      </form>

      <div class="text-center mt-6">
        <?php if (!empty($division)): ?>
          <a href="esya.php" class="text-blue-300 hover:text-blue-200 text-sm">← Volver a Divisiones</a>
        <?php else: ?>
          <a href="inicio.php" class="text-blue-300 hover:text-blue-200 text-sm">← Volver al Inicio</a>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="bg-black/30 border-t border-white/10 py-4 backdrop-blur-sm mt-auto">
    <div class="max-w-7xl mx-auto text-center">
      <p class="text-sm text-gray-400">© 2025 Sistema de Gestión - Escuela de Suboficiales y Agentes</p>
    </div>
  </footer>

  <!-- JavaScript -->
  <script>
    // Enfocar automáticamente el campo de usuario
    document.addEventListener('DOMContentLoaded', function() {
      document.getElementById('username').focus();
    });
  </script>
</body>
</html>