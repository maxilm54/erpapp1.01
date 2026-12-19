<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';
class Proveedor extends Model{
    public function all(){
        return $this->db->query("SELECT * FROM proveedores WHERE activo=1 ORDER BY razon_social ASC")->fetchAll();
    }

    public function find(int $id){
        $stmt = $this->db->prepare("SELECT * FROM proveedores WHERE id= :id ");
        $stmt->execute(['id'=>$id]);
        return $stmt->fetch();
    }

    private function datosFiscales(array $d): array
    {
        $tipoDoc = !empty($d['tipo_documento']) ? (int)$d['tipo_documento'] : null;
        $numero = Fiscal::normalizarNumero((string)($d['numero_documento'] ?? $d['cuit'] ?? ''));
        if ($tipoDoc === null || $tipoDoc <= 0) {
            $tipoDoc = $numero !== '' ? 80 : 99;
        }
        if ($tipoDoc === 99) {
            $numero = '';
        }
        $condicion = !empty($d['condicion_iva_id']) ? (int)$d['condicion_iva_id'] : null;
        $jurisdiccion = !empty($d['jurisdiccion_iibb']) ? (int)$d['jurisdiccion_iibb'] : null;
        return [
            'condicion_iva_id' => $condicion,
            'tipo_documento' => $tipoDoc,
            'numero_documento' => $numero !== '' ? $numero : null,
            'ingresos_brutos' => trim((string)($d['ingresos_brutos'] ?? '')) ?: null,
            'jurisdiccion_iibb' => $jurisdiccion,
            'agente_percepcion' => !empty($d['agente_percepcion']) ? 1 : 0,
            'agente_retencion' => !empty($d['agente_retencion']) ? 1 : 0,
        ];
    }

    public function save(array $d): int{
        try {
            $f = $this->datosFiscales($d);
            $this->db->prepare("INSERT INTO proveedores (razon_social, cuit, email, telefono,contacto,rubro,localidad,direccion,observaciones_gral,
                condicion_iva_id, tipo_documento, numero_documento, ingresos_brutos, jurisdiccion_iibb, agente_percepcion, agente_retencion)
            VALUES (:r,:c,:e,:t,:co,:ru,:l,:d,:obs,
                :condicion_iva_id, :tipo_documento, :numero_documento, :ingresos_brutos, :jurisdiccion_iibb, :agente_percepcion, :agente_retencion)")
            ->execute(array_merge(['r'=>$d['razon_social'],'c'=>$d['cuit'],'e'=>$d['email'],'t'=>$d['telefono'],
            'co'=>$d['contacto'],'ru'=>$d['rubro'],'l'=>$d['localidad'],'d'=>$d['direccion'],'obs'=>$d['observaciones_gral'] ?? null], $f));
            $_SESSION['success'] = "Proveedor creado correctamente.";
            error_log('Proveedor creado con ID '.$this->db->lastInsertId().' y data: '.print_r($d, true).' - '.__FILE__.':'.__LINE__);
            return (int)$this->db->lastInsertId();
        } catch (Exception $th) {
            $_SESSION['error'] = "Error al crear el proveedor. Avise al administrador. ".$th->getMessage();
            error_log('Error creating provider: ' . $th->getMessage().' - '.__FILE__.':'.__LINE__);
            return 0;
        }
    }

    public function update(int $id, array $d): bool{
        try {
            $f = $this->datosFiscales($d);
            $this->db->prepare("UPDATE proveedores SET razon_social = :r,cuit = :c,email = :e,telefono = :t,contacto = :co,rubro = :ru,
            localidad = :l,direccion = :d, observaciones_gral = :obs,
            condicion_iva_id = :condicion_iva_id, tipo_documento = :tipo_documento, numero_documento = :numero_documento,
            ingresos_brutos = :ingresos_brutos, jurisdiccion_iibb = :jurisdiccion_iibb,
            agente_percepcion = :agente_percepcion, agente_retencion = :agente_retencion WHERE id = :id")
            ->execute(array_merge(['r'=>$d['razon_social'],'c'=>$d['cuit'],'e'=>$d['email'],'t'=>$d['telefono'],'co'=>$d['contacto'],'ru'=>$d['rubro'],
            'l'=>$d['localidad'],'d'=>$d['direccion'],'obs'=>$d['observaciones_gral'] ?? null,'id'=>$id], $f));
            $_SESSION['success'] = "Proveedor actualizado correctamente.";
            error_log('Proveedor actualizado con ID '.$id.' y data: '.print_r($d, true).' - '.__FILE__.':'.__LINE__);
            return true;
        } catch (Exception $th) {
            $_SESSION['error'] = "Error al actualizar el proveedor. Avise al administrador. ".$th->getMessage();
            error_log('Error updating provider: ' . $th->getMessage().' - '.__FILE__.':'.__LINE__);
            return false;
        }
    }
}