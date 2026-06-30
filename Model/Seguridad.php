<?php
// Model/Seguridad.php

class Seguridad {
    private static $secret_key = "iTECH_Parcial_Secret_Token_2026"; // Llave simétrica privada

    // Genera una firma única en base a los campos críticos del usuario (Punto 20)
    public static function generarFirma($nombre, $identidad, $correo, $celular, $sexo) {
        $cadena_datos = $nombre . '|' . $identidad . '|' . $correo . '|' . $celular . '|' . $sexo;
        // Usamos OpenSSL con HMAC SHA256 para firmar los datos de forma robusta
        return hash_hmac('sha256', $cadena_datos, self::$secret_key);
    }

    // Verifica si los datos actuales coinciden con la firma guardada
    public static function verificarIntegridad($nombre, $identidad, $correo, $celular, $sexo, $firma_guardada) {
        $firma_actual = self::generarFirma($nombre, $identidad, $correo, $celular, $sexo);
        return hash_equals($firma_actual, $firma_guardada);
    }
}
?>