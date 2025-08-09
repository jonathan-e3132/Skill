<?php
session_start();

// Datos de conexión a la base de datos
$servidor = "localhost";
$usuario_bd = "root";
$password_bd = "";
$nombre_bd = "curso";

// Conectar a la base de datos
$conexion = new mysqli($servidor, $usuario_bd, $password_bd, $nombre_bd);

// Verificar si hay error en la conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8");

// Variables para mostrar mensajes
$mensaje = "";
$tipo_mensaje = "";

// Función para subir la foto de perfil
function subirFoto($archivo) {
    $carpeta = "uploads/fotos_perfil/";
    
    // Crear la carpeta si no existe
    if (!file_exists($carpeta)) {
        mkdir($carpeta, 0777, true);
    }
    
    // Verificar que el archivo se subió bien
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return array('exito' => false, 'mensaje' => 'Error al subir el archivo');
    }
    
    // Solo permitir ciertos tipos de imagen
    $tipos_ok = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
    if (!in_array($archivo['type'], $tipos_ok)) {
        return array('exito' => false, 'mensaje' => 'Solo se permiten JPG, PNG y GIF');
    }
    
    // Verificar que no sea muy grande (máximo 5MB)
    if ($archivo['size'] > 5 * 1024 * 1024) {
        return array('exito' => false, 'mensaje' => 'El archivo es muy grande (máximo 5MB)');
    }
    
    // Crear nombre único para el archivo
    $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
    $nombre_nuevo = uniqid() . '.' . $extension;
    $ruta_completa = $carpeta . $nombre_nuevo;
    
    // Guardar el archivo
    if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
        return array('exito' => true, 'archivo' => $nombre_nuevo);
    } else {
        return array('exito' => false, 'mensaje' => 'Error al guardar el archivo');
    }
}

// Procesar cuando se envía el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $que_hacer = $_POST['accion'];
    
    // Si el usuario quiere iniciar sesión
    if ($que_hacer == 'login') {
        $usuario = trim($_POST['usuario']);
        $password = trim($_POST['password']);
        
        if (!empty($usuario) && !empty($password)) {
            // Buscar el usuario en la base de datos
            $sql = "SELECT * FROM Usuario WHERE usuario = ? AND password = ?";
            $consulta = $conexion->prepare($sql);
            $consulta->bind_param("ss", $usuario, $password);
            $consulta->execute();
            $resultado = $consulta->get_result();
            
            if ($resultado->num_rows > 0) {
                // Usuario encontrado, guardar datos en sesión
                $datos_usuario = $resultado->fetch_assoc();
                $_SESSION['usuario_id'] = $datos_usuario['id_usuario'];
                $_SESSION['usuario_nombre'] = $datos_usuario['Nombre'];
                $_SESSION['usuario_login'] = $datos_usuario['usuario'];
                
                // Redirigir a la página principal
                header("Location: informacion.php");
                exit();
            } else {
                $mensaje = "Usuario o contraseña incorrectos";
                $tipo_mensaje = "error";
            }
            $consulta->close();
        } else {
            $mensaje = "Por favor, completa todos los campos";
            $tipo_mensaje = "error";
        }
    }
    
    // Si el usuario quiere registrarse
    if ($que_hacer == 'registro') {
        $nombre = trim($_POST['nombre']);
        $apellido_p = trim($_POST['a_paterno']);
        $apellido_m = trim($_POST['a_materno']);
        $usuario = trim($_POST['usuario']);
        $password = trim($_POST['password']);
        
        if (!empty($nombre) && !empty($apellido_p) && !empty($apellido_m) && !empty($usuario) && !empty($password)) {
            // Verificar si el usuario ya existe
            $sql_verificar = "SELECT usuario FROM Usuario WHERE usuario = ?";
            $verificar = $conexion->prepare($sql_verificar);
            $verificar->bind_param("s", $usuario);
            $verificar->execute();
            $resultado_verificar = $verificar->get_result();
            
            if ($resultado_verificar->num_rows == 0) {
                $foto_nombre = ""; // Por defecto sin foto
                
                // Si subió una foto
                if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $resultado_foto = subirFoto($_FILES['foto_perfil']);
                    
                    if ($resultado_foto['exito']) {
                        $foto_nombre = $resultado_foto['archivo'];
                    } else {
                        $mensaje = $resultado_foto['mensaje'];
                        $tipo_mensaje = "error";
                        $verificar->close();
                        goto terminar_registro;
                    }
                }
                
                // Guardar nuevo usuario
                $sql_guardar = "INSERT INTO Usuario (Nombre, Apellido_Paterno, Apellido_Materno, usuario, password, Foto_de_perfil) VALUES (?, ?, ?, ?, ?, ?)";
                $guardar = $conexion->prepare($sql_guardar);
                $guardar->bind_param("ssssss", $nombre, $apellido_p, $apellido_m, $usuario, $password, $foto_nombre);
                
                if ($guardar->execute()) {
                    $mensaje = "¡Cuenta creada exitosamente! Ya puedes iniciar sesión";
                    $tipo_mensaje = "exito";
                } else {
                    $mensaje = "Error al crear la cuenta. Inténtalo de nuevo";
                    $tipo_mensaje = "error";
                    
                    // Si hubo error, borrar la foto
                    if (!empty($foto_nombre) && file_exists("uploads/fotos_perfil/" . $foto_nombre)) {
                        unlink("uploads/fotos_perfil/" . $foto_nombre);
                    }
                }
                $guardar->close();
            } else {
                $mensaje = "El usuario ya existe. Elige otro nombre";
                $tipo_mensaje = "error";
            }
            $verificar->close();
            terminar_registro:
        } else {
            $mensaje = "Por favor, completa todos los campos obligatorios";
            $tipo_mensaje = "error";
        }
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="img/logoo.png">
    <title>Iniciar Sesión</title>
    <link rel="stylesheet" href="login-registro.css">
</head>
<body>
    <?php if (!empty($mensaje)): ?>
        <div class="mensaje <?php echo $tipo_mensaje; ?>" id="mensaje">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <div class="contenedor-principal">
        <div class="carrusel" id="carrusel">
            <!-- Panel para Iniciar Sesión -->
            <div class="panel">
                <div class="lado-izq">
                    <h1 class="titulo-bienvenida">¡Hola de nuevo!</h1>
                    <p class="subtitulo">Ingresa tus datos para continuar</p>
                    <button class="btn-cambio" onclick="cambiarPanel()">Crear Cuenta</button>
                </div>
                <div class="lado-der">
                    <form class="formulario" method="POST" action="">
                        <h2 class="titulo-form">Iniciar Sesión</h2>
                        <input type="hidden" name="accion" value="login">
                        <div class="grupo-input">
                            <input type="text" name="usuario" class="input" placeholder=" " required>
                            <label class="etiqueta">Usuario</label>
                        </div>
                        <div class="grupo-input">
                            <input type="password" name="password" class="input" placeholder=" " required>
                            <label class="etiqueta">Contraseña</label>
                        </div>
                        <button type="submit" class="btn-principal">Entrar</button>
                    </form>
                </div>
            </div>
            
            <!-- Panel para Crear Cuenta -->
            <div class="panel">
                <div class="lado-der">
                    <form class="formulario" method="POST" action="" enctype="multipart/form-data">
                        <h2 class="titulo-form">Crear Cuenta</h2>
                        <input type="hidden" name="accion" value="registro">
                        <div class="grupo-input">
                            <input type="text" name="nombre" class="input" placeholder=" " required>
                            <label class="etiqueta">Nombre(s)</label>
                        </div>
                        <div class="grupo-input">
                            <input type="text" name="a_paterno" class="input" placeholder=" " required>
                            <label class="etiqueta">Apellido Paterno</label>
                        </div>
                        <div class="grupo-input">
                            <input type="text" name="a_materno" class="input" placeholder=" " required>
                            <label class="etiqueta">Apellido Materno</label>
                        </div>
                        <div class="grupo-input">
                            <input type="text" name="usuario" class="input" placeholder=" " required>
                            <label class="etiqueta">Usuario</label>
                        </div>
                        <div class="grupo-input">
                            <input type="password" name="password" class="input" placeholder=" " required>
                            <label class="etiqueta">Contraseña</label>
                        </div>
                        <div class="grupo-foto">
                            <label class="etiqueta-foto">Foto de Perfil (Opcional)</label>
                            <div class="contenedor-foto">
                                <input type="file" name="foto_perfil" id="foto_perfil" class="input-foto" accept="image/*">
                                <label for="foto_perfil" class="btn-foto">
                                    <span class="icono-foto">📷</span>
                                    <span class="texto-foto">Seleccionar Foto</span>
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="btn-principal">Registrarse</button>
                    </form>
                </div>
                <div class="lado-izq">
                    <h1 class="titulo-bienvenida">¡Crea tu cuenta!</h1>
                    <p class="subtitulo">Crea tu cuenta y únete a nuestra comunidad de aprendizaje</p>
                    <button class="btn-cambio" onclick="cambiarPanel()">Ya tengo cuenta</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Variable para saber qué panel está activo
        let panelActual = 0;
        
        // Función para cambiar entre paneles
        function cambiarPanel() {
            const carrusel = document.getElementById('carrusel');
            panelActual = panelActual === 0 ? 1 : 0;
            const esCelular = window.innerWidth <= 768;
            
            if (esCelular) {
                if (panelActual === 1) {
                    carrusel.style.transform = 'translateY(-50%)';
                } else {
                    carrusel.style.transform = 'translateY(0%)';
                }
            } else {
                if (panelActual === 1) {
                    carrusel.style.transform = 'translateX(-50%)';
                } else {
                    carrusel.style.transform = 'translateX(0%)';
                }
            }
        }
        
        // Ajustar cuando cambie el tamaño de ventana
        window.addEventListener('resize', function() {
            const carrusel = document.getElementById('carrusel');
            const esCelular = window.innerWidth <= 768;
            
            if (esCelular) {
                if (panelActual === 1) {
                    carrusel.style.transform = 'translateY(-50%)';
                } else {
                    carrusel.style.transform = 'translateY(0%)';
                }
            } else {
                if (panelActual === 1) {
                    carrusel.style.transform = 'translateX(-50%)';
                } else {
                    carrusel.style.transform = 'translateX(0%)';
                }
            }
        });
        
        // Al cargar la página
        window.addEventListener('load', function() {
            const carrusel = document.getElementById('carrusel');
            const esCelular = window.innerWidth <= 768;
            
            if (esCelular) {
                carrusel.style.transform = 'translateY(0%)';
            } else {
                carrusel.style.transform = 'translateX(0%)';
            }
        });
        
        // Efecto para los campos de texto
        document.querySelectorAll('.input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('enfocado');
            });
            
            input.addEventListener('blur', function() {
                if (this.value === '') {
                    this.parentElement.classList.remove('enfocado');
                }
            });
        });
        
        // Cambiar texto cuando se selecciona foto
        document.getElementById('foto_perfil').addEventListener('change', function(e) {
            const archivo = e.target.files[0];
            const textoFoto = document.querySelector('.texto-foto');
            
            if (archivo) {
                textoFoto.textContent = archivo.name;
            } else {
                textoFoto.textContent = 'Seleccionar Foto';
            }
        });
        
        // Ocultar mensajes después de 5 segundos
        const mensaje = document.getElementById('mensaje');
        if (mensaje) {
            setTimeout(function() {
                mensaje.style.animation = 'deslizarSalida 0.5s ease-out forwards';
                setTimeout(function() {
                    mensaje.remove();
                }, 500);
            }, 5000);
        }
    </script>
</body>
</html>