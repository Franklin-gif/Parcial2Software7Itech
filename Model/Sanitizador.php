<?php


class Sanitizador {
    
    // Elimina espacios extras y caracteres HTML peligrosos (Punto 22)
    public static function limpiarTexto($data) {
        $data = trim($data);
        $data = stripslashes($data);
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }

    // Limpia el correo electrónico
    public static function limpiarEmail($email) {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }

    // Convierte cadenas a formato Tipo Título (Punto 23 - Data Cleaning)
    public static function formatearNombre($texto) {
        $texto = self::limpiarTexto($texto);
        // Convierte todo a minúsculas y luego la primera letra de cada palabra a mayúscula
        return mb_convert_case($texto, MB_CASE_TITLE, "UTF-8");
    }
}
?>