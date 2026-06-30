<?php
// View/exportar.php
// Configuración de cabeceras HTTP nativas para forzar la descarga de Excel limpio
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Reporte_Inscritos_iTECH_" . date('Y-m-d') . ".xls");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Cache-Control: private", false);

require_once '../Model/Conexion.php';
require_once '../Model/Seguridad.php';

$database = new Conexion();
$db = $database->conectar();

// Consulta relacional que agrupa los temas de interés separados por comas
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
<table border="1">
    <thead>
        <tr>
            <th>Identidad</th>
            <th>Nombre</th>
            <th>Apellido</th>
            <th>Edad</th>
            <th>Sexo</th>
            <th>Pais de Residencia</th>
            <th>Nacionalidad</th>
            <th>Correo</th>
            <th>Celular</th>
            <th>Temas Tecnologicos</th>
            <th>Observaciones</th>
            <th>Firma Digital (OpenSSL)</th>
            <th>Estado de Integridad</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($reporteData as $row): 
            // Validación criptográfica en segundo plano para colocar el texto de estado
            $esValido = Seguridad::verificarIntegridad(
                $row['nombre'], 
                $row['identidad'], 
                $row['correo'], 
                $row['celular'], 
                $row['sexo'], 
                $row['firma_digital']
            );
            $estado_texto = $esValido ? "INTEGRIDAD COMPLETA" : "REGISTRO CORROMPIDO";
        ?>
        <tr>
            <td><?php echo $row['identidad']; ?></td>
            <td><?php echo $row['nombre']; ?></td>
            <td><?php echo $row['apellido']; ?></td>
            <td><?php echo $row['edad']; ?></td>
            <td><?php echo $row['sexo']; ?></td>
            <td><?php echo $row['pais_nombre']; ?></td>
            <td><?php echo $row['nacionalidad']; ?></td>
            <td><?php echo $row['correo']; ?></td>
            <td><?php echo $row['celular']; ?></td>
            <td><?php echo $row['temas_interes']; ?></td>
            <td><?php echo $row['observaciones']; ?></td>
            <td><?php echo $row['firma_digital']; ?></td>
            <td><?php echo $estado_texto; ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>