<?php
// View/reporte.php
require_once '../Model/Conexion.php';
require_once '../Model/Seguridad.php';

$database = new Conexion();
$db = $database->conectar();

// Consulta relacional agrupando temas separados por comas (Punto 18)
$query = "SELECT i.*, p.nombre AS pais_nombre, 
          IFNULL(GROUP_CONCAT(ai.nombre SEPARATOR ', '), 'Ninguno') AS temas_interes
          FROM inscriptores i
          INNER JOIN paises p ON i.pais_residencia_id = p.id
          LEFT JOIN inscriptor_temas it ON i.id = it.inscriptor_id
          LEFT JOIN areas_interes ai ON it.area_interes_id = ai.id
          GROUP BY i.id 
          ORDER BY i.fecha_registro DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$reporteData = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Auditoría de Integridad - iTECH</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        .report-container { max-width: 95%; margin: 30px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #0275d8; color: white; }
        .badge { padding: 5px 10px; border-radius: 4px; font-weight: bold; color: white; text-align: center; display: inline-block; }
        .badge-success { background-color: #28a745; } /* Verde - Con Integridad */
        .badge-danger { background-color: #dc3545; }  /* Rojo - Corrompido */
        .btn-excel { background-color: #1f7246; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; float: right; margin-bottom: 15px; }
        .btn-excel:hover { background-color: #154d2f; }
    </style>
</head>
<body>

    <div class="report-container">
        <h2>Auditoría de Integridad y Reporte de Inscritos</h2>
        
        <a href="exportar.php" class="btn-excel">📊 Exportar a Excel</a>
        <a href="formulario.php" style="color: #0275d8; text-decoration: none; font-weight: bold;">← Volver al Formulario</a>

        <table>
            <thead>
                <tr>
                    <th>Identificación</th>
                    <th>Nombre Completo</th>
                    <th>Edad</th>
                    <th>Sexo</th>
                    <th>País</th>
                    <th>Correo Electrónico</th>
                    <th>Teléfono Celular</th>
                    <th>Temas de Interés</th>
                    <th>Auditoría OpenSSL</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($reporteData as $row): 
                    // Verificación criptográfica de integridad en tiempo real
                    $esValido = Seguridad::verificarIntegridad(
                        $row['nombre'], 
                        $row['identidad'], 
                        $row['correo'], 
                        $row['celular'], 
                        $row['sexo'], 
                        $row['firma_digital']
                    );
                ?>
                <tr>
                    <td><b><?php echo htmlspecialchars($row['identidad']); ?></b></td>
                    <td><?php echo htmlspecialchars($row['nombre'] . ' ' . $row['apellido']); ?></td>
                    <td><?php echo htmlspecialchars($row['edad']); ?></td>
                    <td><?php echo htmlspecialchars($row['sexo']); ?></td>
                    <td><?php echo htmlspecialchars($row['pais_nombre']); ?></td>
                    <td><?php echo htmlspecialchars($row['correo']); ?></td>
                    <td><?php echo htmlspecialchars($row['celular']); ?></td>
                    <td><i><?php echo htmlspecialchars($row['temas_interes']); ?></i></td>
                    <td>
                        <?php if($esValido): ?>
                            <span class="badge badge-success">🟢 Integridad Completa</span>
                        <?php else: ?>
                            <span class="badge badge-danger">🔴 Registro Corrompido</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</body>
</html>