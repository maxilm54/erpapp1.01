<?php
/**
 * Politica minima de contraseñas para altas y cambios.
 * No se aplica a contraseñas existentes: solo a las nuevas.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 12;

    /** Lista corta de claves obvias; no reemplaza a un chequeo contra filtraciones. */
    private const COMUNES = [
        '123456789012', '1234567890123', 'password1234', 'qwertyuiop12',
        'administrador', 'admin1234567', 'password12345', 'triba1234567',
    ];

    public static function validar(string $password): ?string
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            return 'La contraseña debe tener al menos ' . self::MIN_LENGTH . ' caracteres.';
        }

        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'La contraseña debe incluir al menos una letra y un número.';
        }

        if (in_array(strtolower($password), self::COMUNES, true)) {
            return 'La contraseña es demasiado común. Elegí otra.';
        }

        return null;
    }
}
