<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/database.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$user = $auth->getUserInfo();

$error = '';
$success = '';

// Verificar estructura de la tabla usuarios y agregar columna email si no existe
$checkColumn = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'email'");
if ($checkColumn->num_rows == 0) {
    // Agregar columna email si no existe
    $conn->query("ALTER TABLE usuarios ADD COLUMN email VARCHAR(150) NULL AFTER username");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validaciones básicas
    if (empty($nombre)) {
        $error = "El nombre completo es requerido";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido";
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error = "Las contraseñas no coinciden";
    } else {
        try {
            // Actualizar datos básicos
            if (empty($password)) {
                if (empty($email)) {
                    $stmt = $conn->prepare("UPDATE usuarios SET nombre_completo = ? WHERE id = ?");
                    $stmt->bind_param("si", $nombre, $user['user_id']);
                } else {
                    $stmt = $conn->prepare("UPDATE usuarios SET nombre_completo = ?, email = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $nombre, $email, $user['user_id']);
                }
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                if (empty($email)) {
                    $stmt = $conn->prepare("UPDATE usuarios SET nombre_completo = ?, password = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $nombre, $hashed_password, $user['user_id']);
                } else {
                    $stmt = $conn->prepare("UPDATE usuarios SET nombre_completo = ?, email = ?, password = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $nombre, $email, $hashed_password, $user['user_id']);
                }
            }

            if ($stmt->execute()) {
                // Actualizar datos de sesión
                $_SESSION['temp_auth']['nombre_completo'] = $nombre;
                if (!empty($email)) {
                    $_SESSION['temp_auth']['email'] = $email;
                }
                $success = "Perfil actualizado correctamente";

                // Refrescar datos del usuario
                $user = $auth->getUserInfo();
            } else {
                $error = "Error al actualizar el perfil: " . $conn->error;
            }
            
            if (isset($stmt)) {
                $stmt->close();
            }
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Obtener datos actualizados del usuario con manejo seguro
$userData = [
    'username' => $user['username'] ?? '',
    'email' => $user['email'] ?? '',
    'nombre_completo' => $user['nombre_completo'] ?? ''
];

// Si no tenemos email en sesión, intentar obtenerlo de la base de datos
if (empty($userData['email'])) {
    try {
        $stmt = $conn->prepare("SELECT username, email, nombre_completo FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $user['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $dbUser = $result->fetch_assoc();
            $userData['email'] = $dbUser['email'] ?? '';
            $userData['nombre_completo'] = $dbUser['nombre_completo'] ?? $userData['nombre_completo'];
            $userData['username'] = $dbUser['username'] ?? $userData['username'];
            
            // Actualizar sesión con el email si se encontró
            if (!empty($dbUser['email'])) {
                $_SESSION['temp_auth']['email'] = $dbUser['email'];
            }
        }
        $stmt->close();
    } catch (Exception $e) {
        // Silenciar error para no interrumpir la visualización
        error_log("Error al cargar datos del usuario: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Mi Perfil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
            min-height: 100vh;
        }

        .glass-effect {
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .card-hover {
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .card-hover:hover {
            border-color: rgba(59, 130, 246, 0.3);
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
        }

        .mobile-menu {
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }

        .mobile-menu.open {
            transform: translateX(0);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* Scroll personalizado */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
        }

        ::-webkit-scrollbar-thumb {
            background: #3b82f6;
            border-radius: 3px;
        }

        .form-input {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .form-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .profile-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .profile-card:hover {
            border-color: rgba(59, 130, 246, 0.3);
            transform: translateY(-2px);
        }
    </style>
</head>

<body class="text-gray-100">
    <!-- Navbar -->
    <nav class="bg-gray-900/95 backdrop-blur-xl border-b border-gray-800 sticky top-0 z-50 shadow-2xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo y título -->
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-bold text-lg shadow-lg">
                    </div>
                    <div class="hidden sm:block">
                        <span class="text-white font-bold text-xl"></span>
                        <span class="text-gray-400 text-sm block -mt-1"></span>
                    </div>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-4">
                    <a href="index.php" class="text-gray-300 hover:text-white px-4 py-2 rounded-lg transition-all duration-300 hover:bg-gray-800 flex items-center space-x-2">
                        <i class="fas fa-home"></i>
                        <span>Inicio</span>
                    </a>
                    <a href="perfil.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg transition-all duration-300 flex items-center space-x-2">
                        <i class="fas fa-user"></i>
                        <span>Mi Perfil</span>
                    </a>
                    <a href="logout.php" class="text-gray-300 hover:text-white px-4 py-2 rounded-lg transition-all duration-300 hover:bg-gray-800 flex items-center space-x-2">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Cerrar Sesión</span>
                    </a>
                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button type="button" id="mobile-menu-button" class="text-gray-300 hover:text-white p-2 rounded-lg">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation Menu -->
        <div id="mobile-menu" class="mobile-menu md:hidden fixed inset-0 z-40 bg-gray-900/95 backdrop-blur-xl">
            <div class="flex flex-col h-full">
                <!-- Header móvil -->
                <div class="flex justify-between items-center p-4 border-b border-gray-800">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 bg-gradient-to-br from-blue-600 to-cyan-500 rounded-lg flex items-center justify-center text-white font-bold text-sm">
                            <?php echo substr(APP_NAME, 0, 1); ?>
                        </div>
                        <span class="text-white font-bold"><?php echo APP_NAME; ?></span>
                    </div>
                    <button type="button" id="close-mobile-menu" class="text-gray-300 hover:text-white p-2">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Menú móvil -->
                <div class="flex-1 p-4 space-y-2">
                    <a href="index.php" class="flex items-center space-x-3 text-gray-300 hover:text-white hover:bg-gray-800 p-3 rounded-lg transition-all duration-300">
                        <i class="fas fa-home w-5"></i>
                        <span>Inicio</span>
                    </a>
                    <a href="dashboard.php" class="flex items-center space-x-3 text-gray-300 hover:text-white hover:bg-gray-800 p-3 rounded-lg transition-all duration-300">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="perfil.php" class="flex items-center space-x-3 bg-blue-600 text-white p-3 rounded-lg transition-all duration-300">
                        <i class="fas fa-user w-5"></i>
                        <span>Mi Perfil</span>
                    </a>
                    <a href="logout.php" class="flex items-center space-x-3 text-gray-300 hover:text-white hover:bg-gray-800 p-3 rounded-lg transition-all duration-300">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span>Cerrar Sesión</span>
                    </a>
                </div>

                <!-- Footer móvil -->
                <div class="p-4 border-t border-gray-800">
                    <div class="text-center text-gray-400 text-sm">
                        <p>Conectado como: <strong class="text-white"><?php echo htmlspecialchars($userData['nombre_completo']); ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8 animate-fade-in-up">
            <div class="flex flex-col lg:flex-row lg:justify-between lg:items-start gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-white mb-2 flex items-center">
                        <i class="fas fa-user-circle mr-3 text-blue-400"></i>Mi Perfil
                    </h1>
                    <p class="text-gray-400 text-lg">Gestiona tu información personal y configuración de cuenta</p>
                </div>
                <div class="flex items-center space-x-3 bg-gray-800/50 px-4 py-2 rounded-lg">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-cyan-400 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-white text-sm"></i>
                    </div>
                    <div>
                        <p class="text-white font-medium"><?php echo htmlspecialchars($userData['nombre_completo']); ?></p>
                        <p class="text-gray-400 text-sm"><?php echo htmlspecialchars($userData['username']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <?php if ($error): ?>
            <div class="glass-effect p-4 rounded-2xl mb-6 border-l-4 border-red-500 animate-fade-in-up delay-1">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-red-500/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-500"></i>
                    </div>
                    <div>
                        <h3 class="text-white font-semibold">Error</h3>
                        <p class="text-gray-300"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="glass-effect p-4 rounded-2xl mb-6 border-l-4 border-green-500 animate-fade-in-up delay-1">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-green-500/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-500"></i>
                    </div>
                    <div>
                        <h3 class="text-white font-semibold">Éxito</h3>
                        <p class="text-gray-300"><?php echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Información del Perfil en Tabla Dinámica -->
        <div class="glass-effect rounded-2xl shadow-2xl border border-gray-700 overflow-hidden animate-fade-in-up delay-2">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-800 to-gray-900 border-b border-gray-700">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <i class="fas fa-id-card mr-2 text-blue-400"></i>
                    Información Personal
                </h2>
            </div>
            
            <form method="POST" class="p-6">
                <div class="space-y-6">
                    <!-- Tabla de información -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <tbody class="divide-y divide-gray-700">
                                <!-- Usuario -->
                                <tr class="hover:bg-gray-750 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-blue-500/20 rounded-full flex items-center justify-center">
                                                <i class="fas fa-user-tag text-blue-400 text-xs"></i>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-300">Usuario</label>
                                                <p class="text-sm text-gray-400">Identificador único de tu cuenta</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <input type="text" 
                                               value="<?php echo htmlspecialchars($userData['username']); ?>" 
                                               disabled
                                               class="w-full form-input px-3 py-2 rounded-lg text-gray-400 bg-gray-800/50">
                                    </td>
                                </tr>

                                <!-- Nombre Completo -->
                                <tr class="hover:bg-gray-750 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-green-500/20 rounded-full flex items-center justify-center">
                                                <i class="fas fa-signature text-green-400 text-xs"></i>
                                            </div>
                                            <div>
                                                <label for="nombre" class="block text-sm font-medium text-gray-300">Nombre Completo</label>
                                                <p class="text-sm text-gray-400">Tu nombre y apellido</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <input type="text" 
                                               id="nombre" 
                                               name="nombre" 
                                               value="<?php echo htmlspecialchars($userData['nombre_completo']); ?>" 
                                               required
                                               class="w-full form-input px-3 py-2 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               placeholder="Ingresa tu nombre completo">
                                    </td>
                                </tr>

                                <!-- Email -->
                                <tr class="hover:bg-gray-750 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-purple-500/20 rounded-full flex items-center justify-center">
                                                <i class="fas fa-envelope text-purple-400 text-xs"></i>
                                            </div>
                                            <div>
                                                <label for="email" class="block text-sm font-medium text-gray-300">Email</label>
                                                <p class="text-sm text-gray-400">Correo electrónico de contacto</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <input type="email" 
                                               id="email" 
                                               name="email" 
                                               value="<?php echo htmlspecialchars($userData['email']); ?>" 
                                               class="w-full form-input px-3 py-2 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               placeholder="ejemplo@correo.com">
                                    </td>
                                </tr>

                                <!-- Nueva Contraseña -->
                                <tr class="hover:bg-gray-750 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-amber-500/20 rounded-full flex items-center justify-center">
                                                <i class="fas fa-lock text-amber-400 text-xs"></i>
                                            </div>
                                            <div>
                                                <label for="password" class="block text-sm font-medium text-gray-300">Nueva Contraseña</label>
                                                <p class="text-sm text-gray-400">Dejar en blanco para no cambiar</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <input type="password" 
                                               id="password" 
                                               name="password" 
                                               class="w-full form-input px-3 py-2 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               placeholder="••••••••">
                                    </td>
                                </tr>

                                <!-- Confirmar Contraseña -->
                                <tr class="hover:bg-gray-750 transition-colors">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-8 h-8 bg-red-500/20 rounded-full flex items-center justify-center">
                                                <i class="fas fa-lock text-red-400 text-xs"></i>
                                            </div>
                                            <div>
                                                <label for="confirm_password" class="block text-sm font-medium text-gray-300">Confirmar Contraseña</label>
                                                <p class="text-sm text-gray-400">Repite la nueva contraseña</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <input type="password" 
                                               id="confirm_password" 
                                               name="confirm_password" 
                                               class="w-full form-input px-3 py-2 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               placeholder="••••••••">
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Botones de acción -->
                    <div class="flex flex-col sm:flex-row gap-3 justify-end pt-6 border-t border-gray-700">
                        <a href="index.php" class="flex-1 sm:flex-none bg-gray-600 hover:bg-gray-700 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 text-center flex items-center justify-center space-x-2">
                            <i class="fas fa-arrow-left"></i>
                            <span>Volver al Inicio</span>
                        </a>
                        <button type="submit" class="flex-1 sm:flex-none btn-primary px-6 py-3 rounded-lg font-semibold flex items-center justify-center space-x-2">
                            <i class="fas fa-save"></i>
                            <span>Guardar Cambios</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900/80 border-t border-gray-800 py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-gray-400">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> - Sistema de Gestión Académica</p>
        </div>
    </footer>

    <script>
        // Manejo del menú móvil
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const closeMobileMenu = document.getElementById('close-mobile-menu');
            const mobileMenu = document.getElementById('mobile-menu');

            function toggleMobileMenu() {
                mobileMenu.classList.toggle('open');
            }

            mobileMenuButton.addEventListener('click', toggleMobileMenu);
            closeMobileMenu.addEventListener('click', toggleMobileMenu);

            // Cerrar menú al hacer clic en un enlace
            mobileMenu.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', toggleMobileMenu);
            });

            // Validación del formulario
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                const email = document.getElementById('email').value;
                
                // Validar que las contraseñas coincidan
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden');
                    return false;
                }
                
                // Validar email si se proporciona
                if (email && !/\S+@\S+\.\S+/.test(email)) {
                    e.preventDefault();
                    alert('Por favor ingrese un email válido');
                    return false;
                }
            });
        });
    </script>
</body>

</html>