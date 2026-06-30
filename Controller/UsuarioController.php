<?php
// Controller/UsuarioController.php

// Requerir componentes del Modelo (Punto 24)
require_once '../Model/Conexion.php';
require_once '../Model/Sanitizador.php';
require_once '../Model/Validador.php';
require_once '../Model/Seguridad.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Sanitización de Datos Recibidos (Puntos 22 y 23)
    $identidad          = Sanitizador::limpiarTexto($_POST['identidad'] ?? '');
    $nombre             = Sanitizador::formatearNombre($_POST['nombre'] ?? '');   // Formato Tipo Título
    $apellido           = Sanitizador::formatearNombre($_POST['apellido'] ?? ''); // Formato Tipo Título
    $edad               = $_POST['edad'] ?? 0;
    $sexo               = $_POST['sexo'] ?? '';
    $pais_residencia_id = $_POST['pais_residencia_id'] ?? '';
    $nacionalidad       = Sanitizador::limpiarTexto($_POST['nacionalidad'] ?? '');
    $correo             = Sanitizador::limpiarEmail($_POST['correo'] ?? '');
    $celular            = Sanitizador::limpiarTexto($_POST['celular'] ?? '');
    $observaciones      = Sanitizador::limpiarTexto($_POST['observaciones'] ?? '');
    $tecnologias        = $_POST['tecnologias'] ?? []; // Array de los checkboxes seleccionados

    // 2. Validación de Datos del lado de PHP mediante métodos estáticos (Punto 21)
    $errores = [];

    if (!Validador::requerido($identidad))          $errores[] = "La identidad es obligatoria.";
    if (!Validador::requerido($nombre))             $errores[] = "El nombre es obligatorio.";
    if (!Validador::requerido($apellido))           $errores[] = "El apellido es obligatorio.";
    if (!Validador::validarEdad($edad))             $errores[] = "La edad debe ser un número válido mayor a 0.";
    if (!Validador::requerido($sexo))               $errores[] = "Debe seleccionar un sexo.";
    if (!Validador::requerido($pais_residencia_id)) $errores[] = "Debe seleccionar un país de residencia.";
    if (!Validador::requerido($nacionalidad))       $errores[] = "La nacionalidad es obligatoria.";
    if (!Validador::validarEmail($correo))          $errores[] = "El formato de correo electrónico no es válido.";
    if (!Validador::validarCelular($celular))       $errores[] = "El formato del celular es incorrecto (solo números, espacios, + o -).";

    // Si hay fallos de validación, detenemos el flujo y mostramos los errores con diseño
    if (!empty($errores)) {
        echo "<!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <title>Errores de Validación - iTECH</title>
            <link rel='stylesheet' href='../View/css/estilos.css'>
            <style>
                .alert-card { background-color: #fffbeb; border-left: 4px solid #d97706; padding: 20px; border-radius: 6px; margin: 20px 0; }
                .alert-card h3 { color: #92400e; margin-top: 0; border-bottom: none; padding-bottom: 0; }
                .alert-card ul { margin: 10px 0 0 20px; color: #78350f; font-size: 14px; line-height: 1.6; }
                .error-actions { margin-top: 25px; }
            </style>
        </head>
        <body>
            <div class='container' style='margin-top: 60px;'>
                <div class='alert-card'>
                    <h3>⚠️ Errores de Validación Encontrados</h3>
                    <ul>";
                    foreach ($errores as $error) {
                        echo "<li>$error</li>";
                    }
        echo "      </ul>
                </div>
                <div class='error-actions'>
                    <a href='../View/formulario.php' class='btn-submit' style='text-decoration: none; display: inline-block; text-align: center; max-width: 220px;'>↩️ Corregir Formulario</a>
                </div>
            </div>
        </body>
        </html>";
        exit;
    }

    // 3. Procesamiento y Persistencia con transacciones y Auditoría (Puntos 14, 17 y 20)
    try {
        $database = new Conexion();
        $db = $database->conectar();

        // Generamos la firma criptográfica con OpenSSL mediante el Helper de Seguridad (Punto 20)
        $firma_digital = Seguridad::generarFirma($nombre, $identidad, $correo, $celular, $sexo);

        // Iniciamos la transacción PDO para asegurar consistencia multi-tabla
        $db->beginTransaction();

        // Preparar inserción en la tabla 'inscriptores'
        $sqlInscriptor = "INSERT INTO inscriptores (identidad, nombre, apellido, edad, sexo, pais_residencia_id, nacionalidad, correo, celular, observaciones, firma_digital) 
                          VALUES (:identidad, :nombre, :apellido, :edad, :sexo, :pais_residencia_id, :nacionalidad, :correo, :celular, :observaciones, :firma_digital)";
        
        $stmt = $db->prepare($sqlInscriptor);
        
        $stmt->bindParam(':identidad', $identidad);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':apellido', $apellido);
        $stmt->bindParam(':edad', $edad, PDO::PARAM_INT);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':pais_residencia_id', $pais_residencia_id, PDO::PARAM_INT);
        $stmt->bindParam(':nacionalidad', $nacionalidad);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':celular', $celular);
        $stmt->bindParam(':observaciones', $observaciones);
        $stmt->bindParam(':firma_digital', $firma_digital);
        
        $stmt->execute();
        
        // Recuperamos el ID recién asignado al inscriptor
        $inscriptor_id = $db->lastInsertId();

        // 4. Guardar los temas de interés seleccionados en la tabla intermedia (Puntos 16 y 17)
        if (!empty($tecnologias)) {
            foreach ($tecnologias as $nombre_tech) {
                // Consultamos el ID de la tecnología respectiva en 'areas_interes'
                $sqlTech = "SELECT id FROM areas_interes WHERE nombre = :nombre_tech";
                $stmtTech = $db->prepare($sqlTech);
                $stmtTech->bindParam(':nombre_tech', $nombre_tech);
                $stmtTech->execute();
                $area = $stmtTech->fetch(PDO::FETCH_ASSOC);

                if ($area) {
                    $area_interes_id = $area['id'];
                    
                    // Insertamos la relación en la tabla intermedia
                    $sqlIntermedia = "INSERT INTO inscriptor_temas (inscriptor_id, area_interes_id) 
                                      VALUES (:inscriptor_id, :area_interes_id)";
                    $stmtIntermedia = $db->prepare($sqlIntermedia);
                    $stmtIntermedia->bindParam(':inscriptor_id', $inscriptor_id, PDO::PARAM_INT);
                    $stmtIntermedia->bindParam(':area_interes_id', $area_interes_id, PDO::PARAM_INT);
                    $stmtIntermedia->execute();
                }
            }
        }

        // Confirmamos la transacción
        $db->commit();

        // Nueva pantalla de Éxito Estilizada que reemplaza al alert() nativo
        echo "<!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <title>Registro Exitoso - iTECH</title>
            <link rel='stylesheet' href='../View/css/estilos.css'>
            <style>
                .success-card {
                    text-align: center;
                    padding: 20px 10px;
                }
                .success-icon {
                    font-size: 50px;
                    margin-bottom: 15px;
                    display: inline-block;
                    animation: pop 0.4s ease-in-out;
                }
                .success-card h2 {
                    color: #16a34a;
                    border-bottom: none;
                    margin-bottom: 15px;
                }
                .success-card p {
                    color: #4b5563;
                    font-size: 15px;
                    line-height: 1.6;
                    margin-bottom: 30px;
                }
                @keyframes pop {
                    0% { transform: scale(0.6); opacity: 0; }
                    100% { transform: scale(1); opacity: 1; }
                }
            </style>
        </head>
        <body>
            <div class='container' style='margin-top: 80px;'>
                <div class='success-card'>
                    <span class='success-icon'>✅</span>
                    <h2>¡Inscripción Completada!</h2>
                    <p>El inscriptor ha sido registrado correctamente y su firma digital basada en criptografía <strong>OpenSSL</strong> ha sido anexada para auditoría.</p>
                    <a href='../View/reporte.php' class='btn-submit' style='text-decoration: none; display: inline-block;'>📊 Ir al Reporte y Auditoría</a>
                </div>
            </div>
        </body>
        </html>";
        exit;

    } catch (PDOException $e) {
        // En caso de fallo, revertimos los cambios (Rollback)
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        
        // Evaluamos duplicados de llave única (Identidad o Correo)
        if ($e->getCode() == 23000) {
            $mensajeError = "La Cédula/Identidad o el Correo Electrónico ya se encuentran registrados en la base de datos.";
        } else {
            $mensajeError = "Ocurrió un inconveniente con el sistema: " . $e->getMessage();
        }

        // Renderizado del error integrando la interfaz CSS del sistema
        echo "<!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <title>Error de Registro - iTECH</title>
            <link rel='stylesheet' href='../View/css/estilos.css'>
            <style>
                .alert-card {
                    background-color: #fef2f2;
                    border-left: 4px solid #ef4444;
                    padding: 20px;
                    border-radius: 6px;
                    margin: 20px 0;
                }
                .alert-card h3 {
                    color: #991b1b;
                    margin-top: 0;
                    border-bottom: none;
                    padding-bottom: 0;
                }
                .alert-card p {
                    color: #7f1d1d;
                    font-size: 14px;
                    line-height: 1.5;
                    margin: 10px 0 0 0;
                }
                .error-actions {
                    margin-top: 25px;
                }
            </style>
        </head>
        <body>
            <div class='container' style='margin-top: 80px;'>
                <div class='alert-card'>
                    <h3>⚠️ Error de Registro</h3>
                    <p>" . htmlspecialchars($mensajeError) . "</p>
                </div>
                
                <div class='error-actions'>
                    <a href='../View/formulario.php' class='btn-submit' style='text-decoration: none; display: inline-block; text-align: center; max-width: 220px;'>↩️ Volver al formulario</a>
                </div>
            </div>
        </body>
        </html>";
        exit;
    }
} else {
    header("Location: ../View/formulario.php");
    exit;
}
?>