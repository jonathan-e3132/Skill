<?php
session_start();
$servidor = "localhost";
$usuario_db = "root";
$password_db = "";
$nombre_bd = "curso";

$conexion = new mysqli($servidor, $usuario_db, $password_db, $nombre_bd);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8");

// Procesar formularios
if ($_POST) {
    $accion = $_POST['accion'];
    $entidad = $_POST['entidad'];
    
    if ($entidad == 'usuario') {
        if ($accion == 'agregar') {
            $stmt = $conexion->prepare("INSERT INTO usuario (Nombre, Apellido_Paterno, Apellido_Materno, usuario, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $_POST['Nombre'], $_POST['Apellido_Paterno'], $_POST['Apellido_Materno'], $_POST['usuario'], $_POST['password']);
            $stmt->execute();
        }
        elseif ($accion == 'actualizar') {
            $stmt = $conexion->prepare("UPDATE usuario SET Nombre=?, Apellido_Paterno=?, Apellido_Materno=?, usuario=?, password=? WHERE id_usuario=?");
            $stmt->bind_param("sssssi", $_POST['Nombre'], $_POST['Apellido_Paterno'], $_POST['Apellido_Materno'], $_POST['usuario'], $_POST['password'], $_POST['id']);
            $stmt->execute();
        }
        elseif ($accion == 'eliminar') {
            $stmt = $conexion->prepare("DELETE FROM usuario WHERE id_usuario=?");
            $stmt->bind_param("i", $_POST['id']);
            $stmt->execute();
        }
    }
    
    if ($entidad == 'habilidad') {
        if ($accion == 'agregar') {
            $stmt = $conexion->prepare("INSERT INTO habilidades (Nombre, Categoria, Descripcion_corta) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $_POST['Nombre'], $_POST['Categoria'], $_POST['Descripcion_corta']);
            $stmt->execute();
        }
        elseif ($accion == 'actualizar') {
            $stmt = $conexion->prepare("UPDATE habilidades SET Nombre=?, Categoria=?, Descripcion_corta=? WHERE idHabilidades=?");
            $stmt->bind_param("sssi", $_POST['Nombre'], $_POST['Categoria'], $_POST['Descripcion_corta'], $_POST['id']);
            $stmt->execute();
        }
        elseif ($accion == 'eliminar') {
            $stmt = $conexion->prepare("DELETE FROM habilidades WHERE idHabilidades=?");
            $stmt->bind_param("i", $_POST['id']);
            $stmt->execute();
        }
    }
    
    if ($entidad == 'listado') {
        if ($accion == 'agregar') {
            $stmt = $conexion->prepare("INSERT INTO listado (id_usuario, idHabilidades, Tipo, Titulo, Descripcion, precio_hora) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssi", $_POST['id_usuario'], $_POST['idHabilidades'], $_POST['Tipo'], $_POST['Titulo'], $_POST['Descripcion'], $_POST['precio_hora']);
            $stmt->execute();
        }
        elseif ($accion == 'actualizar') {
            $stmt = $conexion->prepare("UPDATE listado SET id_usuario=?, idHabilidades=?, Tipo=?, Titulo=?, Descripcion=?, precio_hora=? WHERE id_listado=?");
            $stmt->bind_param("iisssii", $_POST['id_usuario'], $_POST['idHabilidades'], $_POST['Tipo'], $_POST['Titulo'], $_POST['Descripcion'], $_POST['precio_hora'], $_POST['id']);
            $stmt->execute();
        }
        elseif ($accion == 'eliminar') {
            $stmt = $conexion->prepare("DELETE FROM listado WHERE id_listado=?");
            $stmt->bind_param("i", $_POST['id']);
            $stmt->execute();
        }
    }
    
    if ($entidad == 'transaccion') {
        if ($accion == 'agregar') {
            $stmt = $conexion->prepare("INSERT INTO transacciones (id_usuario, Modalidad, Fecha, Horas, total_pagado) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issii", $_POST['id_usuario'], $_POST['Modalidad'], $_POST['Fecha'], $_POST['Horas'], $_POST['total_pagado']);
            $stmt->execute();
        }
        elseif ($accion == 'actualizar') {
            $stmt = $conexion->prepare("UPDATE transacciones SET id_usuario=?, Modalidad=?, Fecha=?, Horas=?, total_pagado=? WHERE id_transacciones=?");
            $stmt->bind_param("issiii", $_POST['id_usuario'], $_POST['Modalidad'], $_POST['Fecha'], $_POST['Horas'], $_POST['total_pagado'], $_POST['id']);
            $stmt->execute();
        }
        elseif ($accion == 'eliminar') {
            $stmt = $conexion->prepare("DELETE FROM transacciones WHERE id_transacciones=?");
            $stmt->bind_param("i", $_POST['id']);
            $stmt->execute();
        }
    }
}

// Obtener datos
$usuarios = $conexion->query("SELECT * FROM usuario ORDER BY id_usuario DESC")->fetch_all(MYSQLI_ASSOC);
$habilidades = $conexion->query("SELECT * FROM habilidades ORDER BY idHabilidades DESC")->fetch_all(MYSQLI_ASSOC);
$listados = $conexion->query("SELECT l.*, u.Nombre as nombre_usuario, u.Apellido_Paterno, h.Nombre as nombre_habilidad FROM listado l LEFT JOIN usuario u ON l.id_usuario = u.id_usuario LEFT JOIN habilidades h ON l.idHabilidades = h.idHabilidades ORDER BY l.id_listado DESC")->fetch_all(MYSQLI_ASSOC);
$transacciones = $conexion->query("SELECT t.*, u.Nombre as nombre_usuario, u.Apellido_Paterno FROM transacciones t LEFT JOIN usuario u ON t.id_usuario = u.id_usuario ORDER BY t.id_transacciones DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Administración</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <a href="salir-session.php" class="logout">Cerrar Sesión</a>
    
    <div class="container">
        <h1>Sistema de Administración</h1>
        
        <!-- USUARIOS -->
        <h2>Usuarios</h2>
        <div class="form-container">
            <form method="POST">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="entidad" value="usuario">
                <div class="form-row">
                    <input type="text" name="Nombre" placeholder="Nombre" required>
                    <input type="text" name="Apellido_Paterno" placeholder="Apellido Paterno" required>
                    <input type="text" name="Apellido_Materno" placeholder="Apellido Materno" required>
                    <input type="text" name="usuario" placeholder="Usuario" required>
                    <input type="password" name="password" placeholder="Contraseña" required>
                    <button type="submit" class="btn btn-add">Agregar</button>
                </div>
            </form>
        </div>
        
        <table>
            <tr><th>ID</th><th>Nombre</th><th>Apellido Paterno</th><th>Apellido Materno</th><th>Usuario</th><th>Acciones</th></tr>
            <?php
            for ($i = 0; $i < count($usuarios); $i++) {
                $u = $usuarios[$i];
                echo "<tr>";
                echo "<td>" . $u['id_usuario'] . "</td>";
                echo "<td>" . $u['Nombre'] . "</td>";
                echo "<td>" . $u['Apellido_Paterno'] . "</td>";
                echo "<td>" . $u['Apellido_Materno'] . "</td>";
                echo "<td>" . $u['usuario'] . "</td>";
                echo "<td>";
                echo "<button class='btn btn-edit' onclick='editUser(" . htmlspecialchars(json_encode($u)) . ")'>Editar</button>";
                echo "<form method='POST' style='display:inline;'>";
                echo "<input type='hidden' name='accion' value='eliminar'>";
                echo "<input type='hidden' name='entidad' value='usuario'>";
                echo "<input type='hidden' name='id' value='" . $u['id_usuario'] . "'>";
                echo "<button type='submit' class='btn btn-delete' onclick='return confirm(\"¿Eliminar usuario?\")'>Eliminar</button>";
                echo "</form>";
                echo "</td>";
                echo "</tr>";
            }
            ?>
        </table>
        
        <!-- HABILIDADES -->
        <h2>Habilidades</h2>
        <div class="form-container">
            <form method="POST">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="entidad" value="habilidad">
                <div class="form-row">
                    <input type="text" name="Nombre" placeholder="Nombre" required>
                    <input type="text" name="Categoria" placeholder="Categoría" required>
                    <input type="text" name="Descripcion_corta" placeholder="Descripción" required>
                    <button type="submit" class="btn btn-add">Agregar</button>
                </div>
            </form>
        </div>
        
        <table>
            <tr><th>ID</th><th>Nombre</th><th>Categoría</th><th>Descripción</th><th>Acciones</th></tr>
            <?php
            for ($i = 0; $i < count($habilidades); $i++) {
                $h = $habilidades[$i];
                echo "<tr>";
                echo "<td>" . $h['idHabilidades'] . "</td>";
                echo "<td>" . $h['Nombre'] . "</td>";
                echo "<td>" . $h['Categoria'] . "</td>";
                echo "<td>" . $h['Descripcion_corta'] . "</td>";
                echo "<td>";
                echo "<button class='btn btn-edit' onclick='editSkill(" . htmlspecialchars(json_encode($h)) . ")'>Editar</button>";
                echo "<form method='POST' style='display:inline;'>";
                echo "<input type='hidden' name='accion' value='eliminar'>";
                echo "<input type='hidden' name='entidad' value='habilidad'>";
                echo "<input type='hidden' name='id' value='" . $h['idHabilidades'] . "'>";
                echo "<button type='submit' class='btn btn-delete' onclick='return confirm(\"¿Eliminar habilidad?\")'>Eliminar</button>";
                echo "</form>";
                echo "</td>";
                echo "</tr>";
            }
            ?>
        </table>
        
        <!-- LISTADOS -->
        <h2>Listados</h2>
        <div class="form-container">
            <form method="POST">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="entidad" value="listado">
                <div class="form-row">
                    <select name="id_usuario" required>
                        <option value="">Seleccionar Usuario</option>
                        <?php
                        for ($i = 0; $i < count($usuarios); $i++) {
                            $u = $usuarios[$i];
                            echo "<option value='" . $u['id_usuario'] . "'>" . $u['Nombre'] . " " . $u['Apellido_Paterno'] . "</option>";
                        }
                        ?>
                    </select>
                    <select name="idHabilidades" required>
                        <option value="">Seleccionar Habilidad</option>
                        <?php
                        for ($i = 0; $i < count($habilidades); $i++) {
                            $h = $habilidades[$i];
                            echo "<option value='" . $h['idHabilidades'] . "'>" . $h['Nombre'] . "</option>";
                        }
                        ?>
                    </select>
                    <select name="Tipo" required>
                        <option value="">Tipo</option>
                        <option value="Presencial">Presencial</option>
                        <option value="Virtual">Virtual</option>
                    </select>
                    <input type="text" name="Titulo" placeholder="Título" required>
                    <input type="text" name="Descripcion" placeholder="Descripción" required>
                    <input type="number" name="precio_hora" placeholder="Precio/Hora" required>
                    <button type="submit" class="btn btn-add">Agregar</button>
                </div>
            </form>
        </div>
        
        <table>
            <tr><th>ID</th><th>Usuario</th><th>Habilidad</th><th>Tipo</th><th>Título</th><th>Descripción</th><th>Precio/Hora</th><th>Acciones</th></tr>
            <?php
            for ($i = 0; $i < count($listados); $i++) {
                $l = $listados[$i];
                echo "<tr>";
                echo "<td>" . $l['id_listado'] . "</td>";
                echo "<td>" . $l['nombre_usuario'] . " " . $l['Apellido_Paterno'] . "</td>";
                echo "<td>" . $l['nombre_habilidad'] . "</td>";
                echo "<td>" . $l['Tipo'] . "</td>";
                echo "<td>" . $l['Titulo'] . "</td>";
                echo "<td>" . $l['Descripcion'] . "</td>";
                echo "<td>$" . $l['precio_hora'] . "</td>";
                echo "<td>";
                echo "<button class='btn btn-edit' onclick='editListing(" . htmlspecialchars(json_encode($l)) . ")'>Editar</button>";
                echo "<form method='POST' style='display:inline;'>";
                echo "<input type='hidden' name='accion' value='eliminar'>";
                echo "<input type='hidden' name='entidad' value='listado'>";
                echo "<input type='hidden' name='id' value='" . $l['id_listado'] . "'>";
                echo "<button type='submit' class='btn btn-delete' onclick='return confirm(\"¿Eliminar listado?\")'>Eliminar</button>";
                echo "</form>";
                echo "</td>";
                echo "</tr>";
            }
            ?>
        </table>
        
        <!-- TRANSACCIONES -->
        <h2>Transacciones</h2>
        <div class="form-container">
            <form method="POST">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="entidad" value="transaccion">
                <div class="form-row">
                    <select name="id_usuario" required>
                        <option value="">Seleccionar Usuario</option>
                        <?php
                        for ($i = 0; $i < count($usuarios); $i++) {
                            $u = $usuarios[$i];
                            echo "<option value='" . $u['id_usuario'] . "'>" . $u['Nombre'] . " " . $u['Apellido_Paterno'] . "</option>";
                        }
                        ?>
                    </select>
                    <select name="Modalidad" required>
                        <option value="">Modalidad</option>
                        <option value="Compra directa">Compra directa</option>
                        <option value="Trueque de habilidades">Trueque de habilidades</option>
                    </select>
                    <input type="datetime-local" name="Fecha" required>
                    <input type="number" name="Horas" placeholder="Horas" required>
                    <input type="number" name="total_pagado" placeholder="Total Pagado" required>
                    <button type="submit" class="btn btn-add">Agregar</button>
                </div>
            </form>
        </div>
        
        <table>
            <tr><th>ID</th><th>Usuario</th><th>Modalidad</th><th>Fecha</th><th>Horas</th><th>Total Pagado</th><th>Acciones</th></tr>
            <?php
            for ($i = 0; $i < count($transacciones); $i++) {
                $t = $transacciones[$i];
                echo "<tr>";
                echo "<td>" . $t['id_transacciones'] . "</td>";
                echo "<td>" . $t['nombre_usuario'] . " " . $t['Apellido_Paterno'] . "</td>";
                echo "<td>" . $t['Modalidad'] . "</td>";
                echo "<td>" . $t['Fecha'] . "</td>";
                echo "<td>" . $t['Horas'] . "</td>";
                echo "<td>$" . $t['total_pagado'] . "</td>";
                echo "<td>";
                echo "<button class='btn btn-edit' onclick='editTransaction(" . htmlspecialchars(json_encode($t)) . ")'>Editar</button>";
                echo "<form method='POST' style='display:inline;'>";
                echo "<input type='hidden' name='accion' value='eliminar'>";
                echo "<input type='hidden' name='entidad' value='transaccion'>";
                echo "<input type='hidden' name='id' value='" . $t['id_transacciones'] . "'>";
                echo "<button type='submit' class='btn btn-delete' onclick='return confirm(\"¿Eliminar transacción?\")'>Eliminar</button>";
                echo "</form>";
                echo "</td>";
                echo "</tr>";
            }
            ?>
        </table>
    </div>
    
    <!-- Modal para Editar Usuario -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <h3>Editar Usuario</h3>
            <form method="POST">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="entidad" value="usuario">
                <input type="hidden" name="id" id="editUserId">
                
                <div class="form-row">
                    <label>Nombre:</label>
                    <input type="text" name="Nombre" id="editUserNombre" required>
                </div>
                
                <div class="form-row">
                    <label>Apellido Paterno:</label>
                    <input type="text" name="Apellido_Paterno" id="editUserPaterno" required>
                </div>
                
                <div class="form-row">
                    <label>Apellido Materno:</label>
                    <input type="text" name="Apellido_Materno" id="editUserMaterno" required>
                </div>
                
                <div class="form-row">
                    <label>Usuario:</label>
                    <input type="text" name="usuario" id="editUserUsuario" required>
                </div>
                
                <div class="form-row">
                    <label>Contraseña:</label>
                    <input type="password" name="password" id="editUserPassword" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-cancel" onclick="closeModal('userModal')">Cancelar</button>
                    <button type="submit" class="btn btn-save">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Editar Habilidad -->
    <div id="skillModal" class="modal">
        <div class="modal-content">
            <h3>Editar Habilidad</h3>
            <form method="POST">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="entidad" value="habilidad">
                <input type="hidden" name="id" id="editSkillId">
                
                <div class="form-row">
                    <label>Nombre:</label>
                    <input type="text" name="Nombre" id="editSkillNombre" required>
                </div>
                
                <div class="form-row">
                    <label>Categoría:</label>
                    <input type="text" name="Categoria" id="editSkillCategoria" required>
                </div>
                
                <div class="form-row">
                    <label>Descripción:</label>
                    <input type="text" name="Descripcion_corta" id="editSkillDescripcion" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-cancel" onclick="closeModal('skillModal')">Cancelar</button>
                    <button type="submit" class="btn btn-save">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Editar Listado -->
    <div id="listingModal" class="modal">
        <div class="modal-content">
            <h3>Editar Listado</h3>
            <form method="POST">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="entidad" value="listado">
                <input type="hidden" name="id" id="editListingId">
                
                <div class="form-row">
                    <label>Usuario:</label>
                    <select name="id_usuario" id="editListingUsuario" required>
                        <option value="">Seleccionar Usuario</option>
                        <?php
                        for ($i = 0; $i < count($usuarios); $i++) {
                            $u = $usuarios[$i];
                            echo "<option value='" . $u['id_usuario'] . "'>" . $u['Nombre'] . " " . $u['Apellido_Paterno'] . "</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <label>Habilidad:</label>
                    <select name="idHabilidades" id="editListingHabilidad" required>
                        <option value="">Seleccionar Habilidad</option>
                        <?php
                        for ($i = 0; $i < count($habilidades); $i++) {
                            $h = $habilidades[$i];
                            echo "<option value='" . $h['idHabilidades'] . "'>" . $h['Nombre'] . "</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <label>Tipo:</label>
                    <select name="Tipo" id="editListingTipo" required>
                        <option value="">Tipo</option>
                        <option value="Presencial">Presencial</option>
                        <option value="Virtual">Virtual</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <label>Título:</label>
                    <input type="text" name="Titulo" id="editListingTitulo" required>
                </div>
                
                <div class="form-row">
                    <label>Descripción:</label>
                    <input type="text" name="Descripcion" id="editListingDescripcion" required>
                </div>
                
                <div class="form-row">
                    <label>Precio por Hora:</label>
                    <input type="number" name="precio_hora" id="editListingPrecio" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-cancel" onclick="closeModal('listingModal')">Cancelar</button>
                    <button type="submit" class="btn btn-save">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para Editar Transacción -->
    <div id="transactionModal" class="modal">
        <div class="modal-content">
            <h3>Editar Transacción</h3>
            <form method="POST">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="entidad" value="transaccion">
                <input type="hidden" name="id" id="editTransactionId">
                
                <div class="form-row">
                    <label>Usuario:</label>
                    <select name="id_usuario" id="editTransactionUsuario" required>
                        <option value="">Seleccionar Usuario</option>
                        <?php
                        for ($i = 0; $i < count($usuarios); $i++) {
                            $u = $usuarios[$i];
                            echo "<option value='" . $u['id_usuario'] . "'>" . $u['Nombre'] . " " . $u['Apellido_Paterno'] . "</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <label>Modalidad:</label>
                    <select name="Modalidad" id="editTransactionModalidad" required>
                        <option value="">Modalidad</option>
                        <option value="Compra directa">Compra directa</option>
                        <option value="Trueque de habilidades">Trueque de habilidades</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <label>Fecha:</label>
                    <input type="datetime-local" name="Fecha" id="editTransactionFecha" required>
                </div>
                
                <div class="form-row">
                    <label>Horas:</label>
                    <input type="number" name="Horas" id="editTransactionHoras" required>
                </div>
                
                <div class="form-row">
                    <label>Total Pagado:</label>
                    <input type="number" name="total_pagado" id="editTransactionTotal" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-cancel" onclick="closeModal('transactionModal')">Cancelar</button>
                    <button type="submit" class="btn btn-save">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editUser(user) {
            document.getElementById('editUserId').value = user.id_usuario;
            document.getElementById('editUserNombre').value = user.Nombre;
            document.getElementById('editUserPaterno').value = user.Apellido_Paterno;
            document.getElementById('editUserMaterno').value = user.Apellido_Materno;
            document.getElementById('editUserUsuario').value = user.usuario;
            document.getElementById('editUserPassword').value = user.password;
            document.getElementById('userModal').style.display = 'block';
        }
        
        function editSkill(skill) {
            document.getElementById('editSkillId').value = skill.idHabilidades;
            document.getElementById('editSkillNombre').value = skill.Nombre;
            document.getElementById('editSkillCategoria').value = skill.Categoria;
            document.getElementById('editSkillDescripcion').value = skill.Descripcion_corta;
            document.getElementById('skillModal').style.display = 'block';
        }
        
        function editListing(listing) {
            document.getElementById('editListingId').value = listing.id_listado;
            document.getElementById('editListingUsuario').value = listing.id_usuario;
            document.getElementById('editListingHabilidad').value = listing.idHabilidades;
            document.getElementById('editListingTipo').value = listing.Tipo;
            document.getElementById('editListingTitulo').value = listing.Titulo;
            document.getElementById('editListingDescripcion').value = listing.Descripcion;
            document.getElementById('editListingPrecio').value = listing.precio_hora;
            document.getElementById('listingModal').style.display = 'block';
        }
        
        function editTransaction(transaction) {
            document.getElementById('editTransactionId').value = transaction.id_transacciones;
            document.getElementById('editTransactionUsuario').value = transaction.id_usuario;
            document.getElementById('editTransactionModalidad').value = transaction.Modalidad;
            document.getElementById('editTransactionFecha').value = transaction.Fecha.replace(' ', 'T');
            document.getElementById('editTransactionHoras').value = transaction.Horas;
            document.getElementById('editTransactionTotal').value = transaction.total_pagado;
            document.getElementById('transactionModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Cerrar modal al hacer clic fuera de él
        window.onclick = function(event) {
            var modals = ['userModal', 'skillModal', 'listingModal', 'transactionModal'];
            for (var i = 0; i < modals.length; i++) {
                var modal = document.getElementById(modals[i]);
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            }
        }
    </script>
</body>
</html>
