<?php

require_once BASE_PATH . '/app/core/Model.php';

/**
 * Configuraciones del tenant (clave/valor), administradas desde el menu
 * Empresa -> Configuraciones. Vive en la BD del tenant: cada empresa
 * tiene su propia configuracion.
 *
 * Claves actuales:
 *   - usar_nomenclador: '1' | '0' — activa el uso de nomencladores por cliente.
 *   - usar_productos_recetas: '1' | '0' — permite agregar productos como
 *     componentes de una receta (ademas de materias primas).
 *   - np_generar_produccion: '1' | '0' — habilita "levantar" una Nota de
 *     Pedido en la receta de su producto: las NPs aprobadas con un solo
 *     producto que tiene receta activa muestran un boton para generar la
 *     Orden de Produccion desde esa receta.
 *   - op_automatica_aprobada: '1' | '0' — si esta activa, una Orden de
 *     Produccion nace aprobada (PENDIENTE) y reserva las materias primas al
 *     crearse. Si esta apagada, nace en BORRADOR sin reservar y las MP se
 *     reservan recien al aprobarla manualmente.
 *   - usar_recetas_libres: '1' | '0' — permite crear recetas para lineas
 *     libres (sin producto) de presupuestos y notas de pedido. La receta
 *     queda atada a la linea y se usa como cotizador y para producir el item.
 *   - usar_listas_precios: '1' | '0' — habilita elegir una lista de precios
 *     al crear un presupuesto. Apagada, cada linea usa productos.precio_venta.
 *   - usar_venta_mp: '1' | '0' — habilita presupuestar, armar notas de pedido
 *     y remitar materias primas ademas de productos. Apagada por defecto.
 *   - venta_mp_ganancia_pct: porcentaje de ganancia que se aplica sobre el
 *     ultimo precio de compra de la MP para sugerir su precio de venta.
 */
class Configuracion extends Model
{
    /**
     * Valor de una clave de configuracion, o el default si no existe.
     */
    public function get(string $clave, ?string $default = null): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT valor FROM configuraciones WHERE clave = :clave"
        );
        $stmt->execute(['clave' => $clave]);
        $valor = $stmt->fetchColumn();
        return $valor !== false && $valor !== null ? (string)$valor : $default;
    }

    /**
     * True si la clave esta en '1' (o si no existe y el default es '1').
     */
    public function activa(string $clave, bool $defaultActiva = true): bool
    {
        return $this->get($clave, $defaultActiva ? '1' : '0') === '1';
    }

    /**
     * Guarda una clave (crea o actualiza).
     */
    public function set(string $clave, ?string $valor): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO configuraciones (clave, valor)
             VALUES (:clave, :valor)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)"
        );
        return $stmt->execute(['clave' => $clave, 'valor' => $valor]);
    }

    /**
     * Todas las configuraciones, ordenadas por clave.
     */
    public function all(): array
    {
        return $this->db->query(
            "SELECT * FROM configuraciones ORDER BY clave"
        )->fetchAll();
    }
}
