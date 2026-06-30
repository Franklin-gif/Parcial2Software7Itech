<?php
// Model/Validador.php

class Validador {

    // Valida que un campo obligatorio no venga vacío
    public static function requerido($data) {
        return !empty(trim($data));
    }

    // Valida que el formato del correo sea legítimo
    public static function validarEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    // Valida que la edad sea un número entero mayor o igual a 1
    public static function validarEdad($edad) {
        return filter_var($edad, FILTER_VALIDATE_INT) !== false && $edad >= 1;
    }

    // Valida el formato numérico básico del celular
    public static function validarCelular($celular) {
        return preg_match('/^[0-9+ -]+$/', $celular);
    }
}
?>