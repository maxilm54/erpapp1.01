<?php
/**
 * TOTP (RFC 6238) sin dependencias externas.
 * Secreto Base32 (20 bytes = 160 bits), codigos de 6 digitos, periodo 30s.
 */
class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIODO = 30;
    private const DIGITOS = 6;

    public static function generarSecreto(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    public static function uri(string $secret, string $cuenta, string $emisor = 'DMTECH ERP'): string
    {
        $label = rawurlencode($emisor) . ':' . rawurlencode($cuenta);
        return 'otpauth://totp/' . $label
            . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode($emisor)
            . '&algorithm=SHA1&digits=' . self::DIGITOS
            . '&period=' . self::PERIODO;
    }

    /**
     * Verifica un codigo. Devuelve el step usado si es valido, null si no.
     * La ventana +/-1 tolera el desfasaje de reloj de 30s.
     */
    public static function verificar(string $secret, string $codigo, int $ventana = 1): ?int
    {
        $codigo = preg_replace('/\D+/', '', $codigo);
        if (strlen($codigo) !== self::DIGITOS) {
            return null;
        }

        $key = self::base32Decode($secret);
        if ($key === '') {
            return null;
        }

        $step = intdiv(time(), self::PERIODO);
        for ($i = -$ventana; $i <= $ventana; $i++) {
            $candidato = $step + $i;
            if ($candidato < 0) {
                continue;
            }
            if (hash_equals(self::codigoEnPasoConKey($key, $candidato), $codigo)) {
                return $candidato;
            }
        }

        return null;
    }

    /** Codigo actual; util para pruebas y para el CLI de diagnostico. */
    public static function codigoActual(string $secret): string
    {
        $key = self::base32Decode($secret);
        return $key === '' ? '' : self::codigoEnPasoConKey($key, intdiv(time(), self::PERIODO));
    }

    public static function codigoEnPaso(string $secret, int $step): string
    {
        $key = self::base32Decode($secret);
        return $key === '' ? '' : self::codigoEnPasoConKey($key, $step);
    }

    private static function codigoEnPasoConKey(string $key, int $step): string
    {
        $hash = hash_hmac('sha1', pack('N2', 0, $step), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $bin = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string)($bin % (10 ** self::DIGITOS)), self::DIGITOS, '0', STR_PAD_LEFT);
    }

    private static function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALFABETO[bindec(str_pad($chunk, 5, '0'))];
        }
        return $out;
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));
        $bits = '';
        foreach (str_split($secret) as $char) {
            $pos = strpos(self::ALFABETO, $char);
            if ($pos === false) {
                return '';
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) < 8) {
                break;
            }
            $out .= chr(bindec($chunk));
        }
        return $out;
    }
}
