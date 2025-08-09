<?php
session_start();

// Datos de la base de datos
$servidor = "localhost";
$usuario_db = "root";
$password_db = "";
$nombre_bd = "curso";

$conexion = new mysqli($servidor, $usuario_db, $password_db, $nombre_bd);

// Verificar si hay conexión
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8");

$id_usuario = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : 9);

// Si hace clic en cerrar sesión
if (isset($_POST['cerrar_sesion'])) {
    session_destroy();
    header("Location: login-registro.php"); 
    exit();
}

// Buscar datos del usuario
$buscar_usuario = "SELECT * FROM usuario WHERE id_usuario = ?";
$stmt = $conexion->prepare($buscar_usuario);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$datos = $stmt->get_result();
$usuario = $datos->fetch_assoc();

if (!$usuario) {
    die("Usuario no encontrado");
}

// Si edita su información
if ($_POST && isset($_POST['editar_info'])) {
    $actualizar = "UPDATE usuario SET Nombre = ?, Apellido_Paterno = ?, Apellido_Materno = ?, usuario = ? WHERE id_usuario = ?";
    $stmt = $conexion->prepare($actualizar);
    $stmt->bind_param("ssssi", 
        $_POST['nombre'],
        $_POST['apellido_paterno'],
        $_POST['apellido_materno'],
        $_POST['nombre_usuario'],
        $id_usuario
    );
    
    if ($stmt->execute()) {
        $mensaje_ok = "¡Información actualizada!";
        // Actualizar datos del usuario
        $stmt = $conexion->prepare("SELECT * FROM usuario WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $datos = $stmt->get_result();
        $usuario = $datos->fetch_assoc();
    } else {
        $mensaje_error = "Error al actualizar: " . $conexion->error;
    }
}

// Buscar listados del usuario
$buscar_listados = "SELECT l.*, h.Nombre as nombre_habilidad, h.Categoria 
        FROM listado l 
        JOIN habilidades h ON l.idHabilidades = h.idHabilidades 
        WHERE l.id_usuario = ?";
$stmt = $conexion->prepare($buscar_listados);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$datos_listados = $stmt->get_result();
$listados = [];
while ($fila = $datos_listados->fetch_assoc()) {
    $listados[] = $fila;
}

// Contar estadísticas
$contar_listados = "SELECT COUNT(*) as total FROM listado WHERE id_usuario = ?";
$stmt = $conexion->prepare($contar_listados);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$datos = $stmt->get_result();
$total_listados = $datos->fetch_assoc()['total'];

$contar_transacciones = "SELECT COUNT(*) as total FROM transacciones WHERE id_usuario = ?";
$stmt = $conexion->prepare($contar_transacciones);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$datos = $stmt->get_result();
$total_transacciones = $datos->fetch_assoc()['total'];

// Si elimina un listado
if ($_POST && isset($_POST['eliminar_listado'])) {
    $id_listado = (int)$_POST['listado_id'];
    
    // Verificar que es suyo
    $verificar = "SELECT id_usuario FROM listado WHERE id_listado = ?";
    $stmt = $conexion->prepare($verificar);
    $stmt->bind_param("i", $id_listado);
    $stmt->execute();
    $datos = $stmt->get_result();
    $propietario = $datos->fetch_assoc();
    
    if ($propietario && $propietario['id_usuario'] == $id_usuario) {
        $eliminar = "DELETE FROM listado WHERE id_listado = ?";
        $stmt = $conexion->prepare($eliminar);
        $stmt->bind_param("i", $id_listado);
        
        if ($stmt->execute()) {
            $mensaje_ok = "¡Listado eliminado!";
            
            // Actualizar listados
            $stmt = $conexion->prepare($buscar_listados);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();
            $datos_listados = $stmt->get_result();
            $listados = [];
            while ($fila = $datos_listados->fetch_assoc()) {
                $listados[] = $fila;
            }
            
            // Actualizar total
            $stmt = $conexion->prepare($contar_listados);
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();
            $datos = $stmt->get_result();
            $total_listados = $datos->fetch_assoc()['total'];
        } else {
            $mensaje_error = "Error al eliminar: " . $conexion->error;
        }
    } else {
        $mensaje_error = "No puedes eliminar este listado.";
    }
}

// Buscar todas las habilidades
$buscar_habilidades = "SELECT idHabilidades, Nombre, Descripcion_corta,
        CASE 
            WHEN LOWER(Categoria) LIKE '%gastronom%' THEN 'Gastronomía'
            ELSE Categoria
        END as Categoria
        FROM habilidades 
        ORDER BY Categoria, Nombre";
$datos_habilidades = $conexion->query($buscar_habilidades);
$habilidades = [];
while ($fila = $datos_habilidades->fetch_assoc()) {
    $habilidades[] = $fila;
}

// Si crea un nuevo listado
if ($_POST && isset($_POST['agregar_listado'])) {
    $insertar = "INSERT INTO listado (id_usuario, idHabilidades, Tipo, Titulo, Descripcion, precio_hora) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conexion->prepare($insertar);
    
    // Si es trueque, precio = 0
    $precio = ($_POST['modalidad_pago'] == 'Trueque') ? 0 : $_POST['precio'];
    
    $stmt->bind_param("iisssi", 
        $id_usuario,
        $_POST['habilidad'],
        $_POST['tipo'],
        $_POST['titulo'],
        $_POST['descripcion'],
        $precio
    );
    
    if ($stmt->execute()) {
        $mensaje_ok = "¡Listado creado!";
        
        // Actualizar listados
        $stmt = $conexion->prepare($buscar_listados);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $datos_listados = $stmt->get_result();
        $listados = [];
        while ($fila = $datos_listados->fetch_assoc()) {
            $listados[] = $fila;
        }
        
        // Actualizar total
        $stmt = $conexion->prepare($contar_listados);
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $datos = $stmt->get_result();
        $total_listados = $datos->fetch_assoc()['total'];
    } else {
        $mensaje_error = "Error al crear listado: " . $conexion->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="img/logoo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de <?php echo htmlspecialchars($usuario['Nombre'] . ' ' . $usuario['Apellido_Paterno']); ?></title>
    <link rel="stylesheet" href="perfil-usuario.css">
</head>
<body>
    <div class="contenedor">
        <!-- Cabecera con foto y datos -->
        <div class="cabecera">
            <div class="info_perfil">
                <div class="foto_perfil" id="fotoPerfil">
                    <?php if (!empty($usuario['Foto_de_perfil']) && $usuario['Foto_de_perfil'] != 'NULL'): ?>
                        <img src="uploads/fotos_perfil/<?php echo htmlspecialchars($usuario['Foto_de_perfil']); ?>" 
                            alt="Foto de perfil" 
                            style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;"
                            onerror="this.style.display='none'; this.parentElement.innerHTML='👤';">
                    <?php else: ?>
                        👤
                    <?php endif; ?>
                </div>
                <div class="datos_perfil">
                    <h1><?php echo htmlspecialchars($usuario['Nombre'] . ' ' . $usuario['Apellido_Paterno'] . ' ' . $usuario['Apellido_Materno']); ?></h1>
                    <p><strong>Usuario:</strong> @<?php echo htmlspecialchars($usuario['usuario']); ?></p>
                </div>
                <div class="botones_perfil">
                    <button class="btn_editar" onclick="abrirEditar()">
                        ✏️ Editar Info
                    </button>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="cerrar_sesion" class="btn_salir" onclick="return confirm('¿Cerrar sesión?')">
                            🚪 Salir
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Contenido principal -->
        <div class="contenido">
            <!-- Mensajes -->
            <?php if (isset($mensaje_ok)): ?>
                <div class="mensaje mensaje_ok">
                    <?php echo $mensaje_ok; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($mensaje_error)): ?>
                <div class="mensaje mensaje_error">
                    <?php echo $mensaje_error; ?>
                </div>
            <?php endif; ?>

            <!-- Estadísticas -->
            <h2 class="titulo">📊 Mis Números</h2>
            <div class="estadisticas">
                <div class="card_estadistica">
                    <div class="numero"><?php echo $total_listados; ?></div>
                    <div class="etiqueta">Listados</div>
                </div>
                <div class="card_estadistica">
                    <div class="numero"><?php echo $total_transacciones; ?></div>
                    <div class="etiqueta">Intercambios</div>
                </div>
            </div>

            <!-- Mis Listados -->
            <h2 class="titulo">📋 Mis Servicios</h2>
            <div class="listados">
                <?php if (empty($listados)): ?>
                    <div class="vacio">
                        <p>No tienes servicios aún. ¡Crea tu primero!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($listados as $listado): ?>
                        <div class="card_listado">
                            <div class="tipo"><?php echo htmlspecialchars($listado['Tipo']); ?></div>
                            <div class="categoria">
                                <?php 
                                $categoria = (strpos(strtolower($listado['Categoria']), 'gastronom') !== false) ? 'Gastronomía' : $listado['Categoria'];
                                echo htmlspecialchars($categoria); 
                                ?> - <?php echo htmlspecialchars($listado['nombre_habilidad']); ?>
                            </div>
                            <div class="titulo_listado"><?php echo htmlspecialchars($listado['Titulo']); ?></div>
                            <div class="descripcion"><?php echo htmlspecialchars($listado['Descripcion']); ?></div>
                            <div class="precio">
                                <?php if ($listado['precio_hora'] == 0): ?>
                                    🔄 Trueque
                                <?php else: ?>
                                    $<?php echo number_format($listado['precio_hora']); ?> / hora
                                <?php endif; ?>
                            </div>
                            <button class="btn_eliminar" onclick="confirmarEliminar(<?php echo $listado['id_listado']; ?>, '<?php echo htmlspecialchars($listado['Titulo'], ENT_QUOTES); ?>')">
                                🗑️ Eliminar
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Botón agregar -->
            <button class="btn_agregar" onclick="abrirModal()">
                ➕ Agregar Servicio
            </button>
        </div>
    </div>

    <!-- Modal editar información -->
    <div id="modalEditar" class="modal">
        <div class="modal_contenido">
            <span class="cerrar" onclick="cerrarEditar()">&times;</span>
            <h2 style="color: #4a90e2; margin-bottom: 30px;">✏️ Editar Información</h2>
            <form method="POST" id="formEditar">
                <input type="hidden" name="editar_info" value="1">
                
                <div class="campo">
                    <label for="nombre">Nombre(s):</label>
                    <input type="text" id="nombre" name="nombre" maxlength="30" required
                        value="<?php echo htmlspecialchars($usuario['Nombre']); ?>">
                </div>

                <div class="campo">
                    <label for="apellido_paterno">Apellido Paterno:</label>
                    <input type="text" id="apellido_paterno" name="apellido_paterno" maxlength="20" required
                        value="<?php echo htmlspecialchars($usuario['Apellido_Paterno']); ?>">
                </div>

                <div class="campo">
                    <label for="apellido_materno">Apellido Materno:</label>
                    <input type="text" id="apellido_materno" name="apellido_materno" maxlength="20" required
                        value="<?php echo htmlspecialchars($usuario['Apellido_Materno']); ?>">
                </div>

                <div class="campo">
                    <label for="nombre_usuario">Usuario:</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="30" required
                        value="<?php echo htmlspecialchars($usuario['usuario']); ?>">
                </div>

                <button type="submit" class="btn_guardar">💾 Guardar</button>
            </form>
        </div>
    </div>

    <!-- Modal agregar servicio -->
    <div id="modalServicio" class="modal">
        <div class="modal_contenido">
            <span class="cerrar" onclick="cerrarModal()">&times;</span>
            <h2 style="color: #4a90e2; margin-bottom: 30px;">➕ Nuevo Servicio</h2>
            <form method="POST" id="formServicio">
                <input type="hidden" name="agregar_listado" value="1">
                
                <div class="campo">
                    <label for="habilidad">Habilidad:</label>
                    <select id="habilidad" name="habilidad" required>
                        <option value="">Selecciona una habilidad</option>
                        <?php 
                        $categoria_actual = '';
                        foreach ($habilidades as $habilidad): 
                            if ($categoria_actual != $habilidad['Categoria']) {
                                if ($categoria_actual != '') echo '</optgroup>';
                                echo '<optgroup label="' . htmlspecialchars($habilidad['Categoria']) . '">';
                                $categoria_actual = $habilidad['Categoria'];
                            }
                        ?>
                            <option value="<?php echo $habilidad['idHabilidades']; ?>">
                                <?php echo htmlspecialchars($habilidad['Nombre']) . ' - ' . htmlspecialchars($habilidad['Descripcion_corta']); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($categoria_actual != '') echo '</optgroup>'; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="tipo">Tipo de Clase:</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">Selecciona el tipo</option>
                        <option value="Virtual">Virtual</option>
                        <option value="Presencial">Presencial</option>
                        <option value="Híbrida">Híbrida</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="modalidad_pago">Modalidad:</label>
                    <select id="modalidad_pago" name="modalidad_pago" required onchange="mostrarPrecio()">
                        <option value="">Selecciona modalidad</option>
                        <option value="Pago por hora">Pago por hora</option>
                        <option value="Trueque">Trueque</option>
                    </select>
                </div>

                <div class="campo">
                    <label for="titulo">Título:</label>
                    <input type="text" id="titulo" name="titulo" maxlength="30" required
                        placeholder="Ej: Clases de Piano">
                </div>

                <div class="campo">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" maxlength="200" required
                            placeholder="Describe tu servicio"></textarea>
                </div>

                <div class="campo" id="campo_precio">
                    <label for="precio">Precio por Hora ($):</label>
                    <input type="number" id="precio" name="precio" min="0" step="1"
                        placeholder="0">
                </div>

                <button type="submit" class="btn_guardar">🚀 Crear Servicio</button>
            </form>
        </div>
    </div>

    <script>
        // Funciones del modal de servicio
        function abrirModal() {
            document.getElementById('modalServicio').style.display = 'block';
        }

        function cerrarModal() {
            document.getElementById('modalServicio').style.display = 'none';
            document.getElementById('formServicio').reset();
            document.getElementById('campo_precio').style.display = 'block';
        }

        // Funciones del modal editar
        function abrirEditar() {
            document.getElementById('modalEditar').style.display = 'block';
        }

        function cerrarEditar() {
            document.getElementById('modalEditar').style.display = 'none';
        }

        // Mostrar/ocultar precio
        function mostrarPrecio() {
            const modalidad = document.getElementById('modalidad_pago').value;
            const campoPrecio = document.getElementById('campo_precio');
            const inputPrecio = document.getElementById('precio');
            
            if (modalidad === 'Trueque') {
                campoPrecio.style.display = 'none';
                inputPrecio.required = false;
                inputPrecio.value = '0';
            } else if (modalidad === 'Pago por hora') {
                campoPrecio.style.display = 'block';
                inputPrecio.required = true;
                inputPrecio.value = '';
            }
        }

        function confirmarEliminar(id, titulo) {
            if (confirm(`¿Eliminar "${titulo}"?\n\nNo se puede deshacer.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="eliminar_listado" value="1">
                    <input type="hidden" name="listado_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        window.onclick = function(event) {
            const modalServicio = document.getElementById('modalServicio');
            const modalEditar = document.getElementById('modalEditar');
            
            if (event.target == modalServicio) {
                cerrarModal();
            }
            
            if (event.target == modalEditar) {
                cerrarEditar();
            }
        }

        // Ocultar mensajes después de 5 segundos
        document.addEventListener('DOMContentLoaded', function() {
            const mensajes = document.querySelectorAll('.mensaje');
            mensajes.forEach(mensaje => {
                setTimeout(() => {
                    mensaje.style.opacity = '0';
                    setTimeout(() => mensaje.remove(), 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>