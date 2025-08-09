<?php
// Iniciar sesion
session_start();

// Configuracion de base de datos
$servidor = "localhost";
$usuario_db = "root";
$password_db = "";
$nombre_db = "curso";

// Conectar con la base de datos
$conexion = new mysqli($servidor, $usuario_db, $password_db, $nombre_db);

// Verificar conexion
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8");

// Verificar si el usuario esta logueado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener ID del usuario logueado
$id_usuario = $_SESSION['usuario_id'];

// Procesar transaccion si se envio el formulario
if ($_POST && isset($_POST['agendar_clase'])) {
    $id_listado = $_POST['id_listado'];
    $modalidad = $_POST['modalidad'];
    $fecha = $_POST['fecha'];
    $horas = $_POST['horas'];
    $precio_hora = $_POST['precio_hora'];
    $total_pagado = $precio_hora * $horas;
    
    // Insertar transaccion
    $insertar_transaccion = "INSERT INTO transacciones (id_usuario, Modalidad, Fecha, Horas, total_pagado) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conexion->prepare($insertar_transaccion);
    $stmt->bind_param("issis", $id_usuario, $modalidad, $fecha, $horas, $total_pagado);
    
    if ($stmt->execute()) {
        $mensaje_exito = "¡Clase agendada exitosamente!";
    } else {
        $mensaje_error = "Error al agendar la clase. Intenta nuevamente.";
    }
}

// Consulta para obtener datos del usuario
$consulta_usuario = "SELECT * FROM usuario WHERE id_usuario = ?";
$preparar = $conexion->prepare($consulta_usuario);
$preparar->bind_param("i", $id_usuario);
$preparar->execute();
$resultado_usuario = $preparar->get_result();

// Verificar si existe el usuario
if ($resultado_usuario->num_rows > 0) {
    $datos_usuario = $resultado_usuario->fetch_assoc();
} else {
    // Si no existe, cerrar sesion
    session_destroy();
    header("Location: login.php");
    exit();
}

// Funcion para crear iniciales
function crearIniciales($nombre, $apellido) {
    $letra_nombre = strtoupper(substr($nombre, 0, 1));
    $letra_apellido = strtoupper(substr($apellido, 0, 1));
    return $letra_nombre . $letra_apellido;
}

// Obtener categorias para el menu
$consulta_categorias = "SELECT DISTINCT 
                        CASE 
                            WHEN LOWER(Categoria) LIKE '%gastronom%' THEN 'Gastronomía'
                            ELSE Categoria
                        END as Categoria 
                        FROM habilidades 
                        ORDER BY Categoria";
$resultado_categorias = $conexion->query($consulta_categorias);

// Obtener todas las habilidades con datos del usuario que las ofrece
$consulta_habilidades = "SELECT l.*, h.Nombre as nombre_habilidad, 
                        CASE 
                            WHEN LOWER(h.Categoria) LIKE '%gastronom%' THEN 'Gastronomía'
                            ELSE h.Categoria
                        END as Categoria, 
                        u.Nombre, u.Apellido_Paterno, u.Foto_de_perfil 
                        FROM listado l 
                        JOIN habilidades h ON l.idHabilidades = h.idHabilidades 
                        JOIN usuario u ON l.id_usuario = u.id_usuario 
                        ORDER BY l.id_listado DESC";

$resultado_habilidades = $conexion->query($consulta_habilidades);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="img/logoo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skillia - Marketplace de Habilidades</title>
        <link rel="stylesheet" href="informacion.css">

</head>
<body>
    <!-- Cabecera -->
    <header class="cabecera">
        <nav class="barra-nav">
            <!-- Logo y nombre -->
            <div class="seccion-logo">
                <div class="logo">
                    <img src="img/logoo.png" alt="Skillia Logo" class="logo-imagen">
                </div>
                <p  class="nombre-marca">Skillia</p>
            </div>

            <!-- Boton menu movil -->
            <button class="boton-menu" onclick="mostrarMenu()">☰</button>

            <!-- Menu navegacion -->
            <ul class="menu-nav" id="menuNav">
                <li class="item-nav">
                    <a href="ayuda.html" class="enlace-nav">Ayuda</a>
                    <a href="index.html" class="enlace-nav">Salir</a>

            </ul>

            <!-- Seccion usuario -->
            <div class="seccion-usuario">
                <a href="perfil-usuario.php" class="info-usuario">
                    <div class="avatar-usuario">
                        <?php 
                        // Verificar si el usuario tiene foto de perfil
                        if (!empty($datos_usuario['Foto_de_perfil']) && file_exists('uploads/' . $datos_usuario['Foto_de_perfil'])) {
                            echo '<img src="uploads/' . $datos_usuario['Foto_de_perfil'] . '" alt="Foto de perfil" class="foto-perfil-usuario">';
                        } else {
                            // Mostrar fondo morado si no hay foto
                            echo '<div class="avatar-sin-foto"></div>';
                        }
                        ?>
                    </div>
                    <span class="nombre-usuario"><?php echo $datos_usuario['usuario']; ?></span>
                </a>
                <a href="salir-session.php" class="boton-salir">Cerrar sesión</a>
            </div>
        </nav>
    </header>

    <!-- Contenido principal -->
    <main class="contenido-principal">
        <!-- Mensajes de exito/error -->
        <?php if (isset($mensaje_exito)): ?>
            <div class="mensaje-exito">
                <?php echo $mensaje_exito; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($mensaje_error)): ?>
            <div class="mensaje-error">
                <?php echo $mensaje_error; ?>
            </div>
        <?php endif; ?>

        <!-- Titulo -->
        <div class="titulo-pagina">
            <h1>¡Bienvenido <?php echo $datos_usuario['Nombre']; ?>! <br>Aprende y Nuevas Habilidades</h1>
        </div>

        <!-- Filtros -->
        <div class="seccion-filtros">
            <h3>Filtrar por categoría:</h3>
            <div class="botones-filtro">
                <button class="boton-filtro activo" onclick="filtrarCategoria('todo')" id="btn-todo">
                    Todo
                </button>
                <?php
                // Reiniciar resultado para botones
                $resultado_categorias->data_seek(0);
                if ($resultado_categorias->num_rows > 0) {
                    while($categoria = $resultado_categorias->fetch_assoc()) {
                        // ID del boton sin acentos
                        $id_categoria = str_replace(['á', 'í', 'ó', 'ú', 'é', ' '], ['a', 'i', 'o', 'u', 'e', '-'], strtolower($categoria['Categoria']));
                        echo '<button class="boton-filtro" onclick="filtrarCategoria(\'' . $categoria['Categoria'] . '\')" id="btn-' . $id_categoria . '">';
                        echo $categoria['Categoria'];
                        echo '</button>';
                    }
                }
                ?>
            </div>
            <div id="info-filtro">
                <span id="filtro-activo">Mostrando: Todas las categorías</span>
                <span id="contador-total">(<?php echo $resultado_habilidades->num_rows; ?> habilidades)</span>
            </div>
        </div>

        <!-- Tarjetas de habilidades -->
        <div class="cuadricula-habilidades" id="cuadriculaHabilidades">
            <?php
            // Mostrar habilidades
            if ($resultado_habilidades->num_rows > 0) {
                while($habilidad = $resultado_habilidades->fetch_assoc()) {
                    echo '<div class="tarjeta-habilidad" data-categoria="' . $habilidad['Categoria'] . '">';
                    echo '    <div class="cabecera-tarjeta">';
                    echo '        <h3 class="titulo-habilidad">' . htmlspecialchars($habilidad['Titulo']) . '</h3>';
                    echo '        <span class="categoria-habilidad">' . htmlspecialchars($habilidad['Categoria']) . '</span>';
                    echo '    </div>';
                    echo '    <div class="cuerpo-tarjeta">';
                    echo '        <p class="descripcion-habilidad">' . htmlspecialchars($habilidad['Descripcion']) . '</p>';
                    echo '        <div class="info-habilidad">';
                    
                    // Mostrar precio
                    if ($habilidad['precio_hora'] == 0) {
                        echo '            <span class="precio-habilidad gratis">Trueque</span>';
                    } else {
                        echo '            <span class="precio-habilidad">$' . number_format($habilidad['precio_hora']) . '/hora</span>';
                    }
                    
                    echo '            <span class="tipo-habilidad">' . htmlspecialchars($habilidad['Tipo']) . '</span>';
                    echo '        </div>';
                    echo '        <div class="instructor-habilidad">';
                    
                    // Mostrar avatar del instructor con foto o fondo morado
                    echo '            <div class="avatar-instructor">';
                    if (!empty($habilidad['Foto_de_perfil']) && file_exists('uploads/' . $habilidad['Foto_de_perfil'])) {
                        echo '<img src="uploads/' . $habilidad['Foto_de_perfil'] . '" alt="Foto del instructor" class="foto-perfil-instructor">';
                    } else {
                        echo '<div class="avatar-instructor-sin-foto"></div>';
                    }
                    echo '</div>';
                    
                    echo '            <span>Instructor: ' . htmlspecialchars($habilidad['Nombre']) . '</span>';
                    echo '        </div>';
                    echo '        <button class="boton-accion" onclick="abrirModal(' . $habilidad['id_listado'] . ', \'' . addslashes($habilidad['Titulo']) . '\', ' . $habilidad['precio_hora'] . ', \'' . addslashes($habilidad['Tipo']) . '\')">Agendar</button>';
                    echo '    </div>';
                    echo '</div>';
                }
            } else {
                echo '<div class="sin-habilidades" id="sinHabilidades">';
                echo '    <h3>No hay habilidades disponibles</h3>';
                echo '    <p>Aún no hay habilidades registradas en la plataforma.</p>';
                echo '</div>';
            }
            ?>
        </div>

        <!-- Mensaje sin resultados -->
        <div class="sin-habilidades" id="sinResultados" style="display: none;">
            <h3>No se encontraron habilidades</h3>
            <p>No hay habilidades disponibles en la categoría seleccionada.</p>
            <button class="boton-filtro" onclick="filtrarCategoria('todo')">Ver todas las habilidades</button>
        </div>
    </main>

    <!-- Modal para agendar -->
    <div id="modalAgendar" class="modal">
        <div class="modal-contenido">
            <div class="modal-cabecera">
                <h2>Agendar Clase</h2>
                <span class="cerrar-modal" onclick="cerrarModal()">&times;</span>
            </div>
            <form method="POST" id="formAgendar">
                <input type="hidden" name="agendar_clase" value="1">
                <input type="hidden" name="id_listado" id="modalIdListado">
                <input type="hidden" name="precio_hora" id="modalPrecioHora">
                
                <div class="campo-form">
                    <label>Habilidad:</label>
                    <p id="modalTitulo" class="info-habilidad-modal"></p>
                </div>
                
                <div class="campo-form">
                    <label for="modalidad">Modalidad:</label>
                    <select name="modalidad" id="modalModalidad" required>
                        <option value="">Seleccionar modalidad</option>
                        <option value="Virtual">Virtual</option>
                        <option value="Presencial">Presencial</option>
                    </select>
                </div>
                
                <div class="campo-form">
                    <label for="fecha">Fecha:</label>
                    <input type="datetime-local" name="fecha" id="modalFecha" required>
                </div>
                
                <div class="campo-form">
                    <label for="horas">Horas:</label>
                    <input type="number" name="horas" id="modalHoras" min="1" max="8" value="1" required onchange="calcularTotal()">
                </div>
                
                <div class="campo-form">
                    <label>Total a pagar:</label>
                    <p id="totalPagar" class="total-precio">$0</p>
                </div>
                
                <div class="botones-modal">
                    <button type="button" onclick="cerrarModal()" class="boton-cancelar">Cancelar</button>
                    <button type="submit" class="boton-confirmar">Confirmar Agenda</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Pie de pagina -->
    <footer class="pie-pagina">
        <div class="contenido-pie">
            <div class="seccion-pie">
                <h3>Skillia</h3>
                <p>La plataforma líder para compartir y aprender nuevas habilidades. Conectamos a estudiantes con los mejores instructores.</p>
            </div>
            <div class="seccion-pie">
                <h3>Enlaces Rápidos</h3>
                <p><a >Términos de Servicio</a></p>
                <p><a >Política de Privacidad</a></p>
                <p><a href="ayuda.html">Ayuda</a></p>
            </div>
            <div class="seccion-pie">
                <h3>Contacto</h3>
                <p>Email: herj071117hmcrjna9@soycecytem.mx</p>
                <p>Teléfono: +52 56 1836 7218</p>
            </div>
        </div>
        <div class="pie-inferior">
            <p>&copy; 2025 Skillia. Todos los derechos reservados.</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        // Variables globales
        let precioHorActual = 0;

        // Mostrar/ocultar menu en movil
        function mostrarMenu() {
            const menuNav = document.getElementById('menuNav');
            menuNav.classList.toggle('activo');
        }

        // Abrir modal de agendar
        function abrirModal(idListado, titulo, precioHora, tipo) {
            document.getElementById('modalIdListado').value = idListado;
            document.getElementById('modalPrecioHora').value = precioHora;
            document.getElementById('modalTitulo').textContent = titulo;
            document.getElementById('modalModalidad').value = tipo;
            precioHorActual = precioHora;
            
            // Mostrar modal
            document.getElementById('modalAgendar').style.display = 'flex';
            
            // Establecer fecha minima (hoy)
            const ahora = new Date();
            ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
            document.getElementById('modalFecha').min = ahora.toISOString().slice(0, 16);
            
            calcularTotal();
        }

        // Cerrar modal
        function cerrarModal() {
            document.getElementById('modalAgendar').style.display = 'none';
            document.getElementById('formAgendar').reset();
        }

        // Calcular total a pagar
        function calcularTotal() {
            const horas = document.getElementById('modalHoras').value || 1;
            const total = precioHorActual * horas;
            
            if (precioHorActual == 0) {
                document.getElementById('totalPagar').textContent = 'Trueque';
            } else {
                document.getElementById('totalPagar').textContent = '$' + total.toLocaleString();
            }
        }

        // Cerrar modal al hacer click fuera
        window.onclick = function(event) {
            const modal = document.getElementById('modalAgendar');
            if (event.target == modal) {
                cerrarModal();
            }
        }

        // Filtrar por categoria
        function filtrarCategoria(categoria) {
            // Obtener elementos
            const tarjetas = document.querySelectorAll('.tarjeta-habilidad');
            const sinResultados = document.getElementById('sinResultados');
            const filtroActivo = document.getElementById('filtro-activo');
            const contadorTotal = document.getElementById('contador-total');
            
            // Quitar clase activo de botones
            document.querySelectorAll('.boton-filtro').forEach(btn => {
                btn.classList.remove('activo');
            });
            
            let contador = 0;
            
            if (categoria === 'todo') {
                // Mostrar todas
                tarjetas.forEach(tarjeta => {
                    tarjeta.classList.remove('oculto');
                    contador++;
                });
                filtroActivo.textContent = 'Mostrando: Todas las categorías';
                document.getElementById('btn-todo').classList.add('activo');
            } else {
                // Filtrar por categoria
                tarjetas.forEach(tarjeta => {
                    const categoriaTarjeta = tarjeta.getAttribute('data-categoria');
                    if (categoriaTarjeta === categoria) {
                        tarjeta.classList.remove('oculto');
                        contador++;
                    } else {
                        tarjeta.classList.add('oculto');
                    }
                });
                
                filtroActivo.textContent = 'Mostrando: ' + categoria;
                
                // Activar boton
                const idCategoria = categoria.replace(/[áíóúé\s]/g, function(letra) {
                    const cambios = {'á':'a','í':'i','ó':'o','ú':'u','é':'e',' ':'-'};
                    return cambios[letra] || letra;
                }).toLowerCase();
                const boton = document.getElementById('btn-' + idCategoria);
                if (boton) {
                    boton.classList.add('activo');
                }
            }
            
            // Actualizar contador
            contadorTotal.textContent = '(' + contador + ' habilidades)';
            
            // Mostrar/ocultar mensaje sin resultados
            if (contador === 0) {
                sinResultados.style.display = 'block';
            } else {
                sinResultados.style.display = 'none';
            }
            
            // Cerrar menu desplegable
            const desplegable = document.querySelector('.menu-desplegable');
            if (desplegable) {
                desplegable.style.display = 'none';
            }
        }

        // Cerrar menu al hacer click fuera
        document.addEventListener('click', function(evento) {
            const menuNav = document.getElementById('menuNav');
            const botonMenu = document.querySelector('.boton-menu');
            
            if (!menuNav.contains(evento.target) && !botonMenu.contains(evento.target)) {
                menuNav.classList.remove('activo');
            }
        });

        // Menu desplegable de categorias
        document.addEventListener('DOMContentLoaded', function() {
            const enlaceCategorias = document.querySelector('.enlace-nav');
            const desplegable = document.querySelector('.menu-desplegable');
            
            if (enlaceCategorias && desplegable) {
                enlaceCategorias.addEventListener('click', function(e) {
                    e.preventDefault();
                    desplegable.style.display = desplegable.style.display === 'block' ? 'none' : 'block';
                });
                
                // Cerrar al hacer click fuera
                document.addEventListener('click', function(evento) {
                    if (!enlaceCategorias.contains(evento.target) && !desplegable.contains(evento.target)) {
                        desplegable.style.display = 'none';
                    }
                });
            }

            // Ocultar mensajes después de 5 segundos
            setTimeout(function() {
                const mensajes = document.querySelectorAll('.mensaje-exito, .mensaje-error');
                mensajes.forEach(mensaje => {
                    mensaje.style.display = 'none';
                });
            }, 5000);
        });
    </script>
</body>
</html>

<?php
// Cerrar conexion
$conexion->close();
?>