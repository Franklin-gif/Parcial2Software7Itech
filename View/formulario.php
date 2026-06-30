<?php
// III Parte: Estructura MVC - Carga dinámica de componentes desde el Modelo
require_once '../Model/Conexion.php';

try {
    $database = new Conexion();
    $db = $database->conectar();

    // Consultar los países insertados en la base de datos (Punto 16)
    $queryPaises = "SELECT id, nombre FROM paises ORDER BY nombre ASC";
    $stmtPaises = $db->prepare($queryPaises);
    $stmtPaises->execute();
    $listaPaises = $stmtPaises->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fallback en caso de contingencia con la base de datos
    $listaPaises = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario de Inscripción - iTECH</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <div class="container">
        <div class="navigation-bar">
            <a href="reporte.php" class="btn-nav">📋 Ver Reporte y Auditoría</a>
        </div>
        
        <h2>Formulario de Inscripción de Eventos</h2>
        
        <form action="../Controller/UsuarioController.php" method="POST">
            
            <div class="form-group">
                <label for="identidad">Identidad (Documento de Identificación):</label>
                <input type="text" id="identidad" name="identidad" required>
            </div>

            <div class="row">
                <div class="form-group">
                    <label for="nombre">Nombre:</label>
                    <input type="text" id="nombre" name="nombre" required>
                </div>
                <div class="form-group">
                    <label for="apellido">Apellido:</label>
                    <input type="text" id="apellido" name="apellido" required>
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label for="edad">Edad:</label>
                    <input type="number" id="edad" name="edad" min="1" required>
                </div>
                <div class="form-group">
                    <label for="sexo">Sexo:</label>
                    <select id="sexo" name="sexo" required>
                        <option value="">Seleccione...</option>
                        <option value="M">Masculino</option>
                        <option value="F">Femenino</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="pais">País de Residencia:</label>
                <select id="pais" name="pais_residencia_id" required>
                    <option value="">Seleccione un país...</option>
                    <?php if (!empty($listaPaises)): ?>
                        <?php foreach($listaPaises as $pais): ?>
                            <option value="<?php echo $pais['id']; ?>"><?php echo htmlspecialchars($pais['nombre']); ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="1">Panamá</option>
                    <?php endif; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="nacionalidad">Nacionalidad:</label>
                <input type="text" id="nacionalidad" name="nacionalidad" required>
            </div>

            <h3>Información de Contacto</h3>
            <div class="row">
                <div class="form-group">
                    <label for="correo">Correo Electrónico:</label>
                    <input type="email" id="correo" name="correo" required>
                </div>
                <div class="form-group">
                    <label for="celular">Celular:</label>
                    <input type="tel" id="celular" name="celular" required>
                </div>
            </div>

            <h3>Temas Tecnológicos de Interés</h3>
            <div class="checkbox-group">
                <label><input type="checkbox" name="tecnologias[]" value="Cloud Computing"> Cloud Computing</label>
                <label><input type="checkbox" name="tecnologias[]" value="Big Data"> Big Data</label>
                <label><input type="checkbox" name="tecnologias[]" value="Desarrollo Móvil"> Desarrollo Móvil</label>
                <label><input type="checkbox" name="tecnologias[]" value="Ciberseguridad"> Ciberseguridad</label>
                <label><input type="checkbox" name="tecnologias[]" value="IoT"> IoT (Internet de las Cosas)</label>
                <label><input type="checkbox" name="tecnologias[]" value="Machine Learning"> Machine Learning</label>
                <label><input type="checkbox" name="tecnologias[]" value="DevOps"> DevOps</label>
                <label><input type="checkbox" name="tecnologias[]" value="Python"> Python</label>
            </div>

            <div class="form-group">
                <label for="observaciones">Observaciones o Consulta sobre el evento:</label>
                <textarea id="observaciones" name="observaciones" rows="4"></textarea>
            </div>

            <button type="submit" class="btn-submit">Registrar Inscripción</button>
        </form>
        
        <footer>
            <p>&copy; <?php echo date("Y"); ?> iTECH. All rights reserved.</p>
            <p>Contacto: soporte@itech.edu</p>
        </footer>
    </div>

</body>
</html>