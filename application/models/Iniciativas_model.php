<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Iniciativas: proyectos que agrupan ajustes, reuniones y archivos.
 * El avance sale de sus ajustes: el promedio de lo que aporta cada estado (ajuste_avance()).
 */
class Iniciativas_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // ---------- Consultas ----------

    // Todas, en el orden de las etapas, con 'departamento', 'total', 'completados' y 'avance' (%)
    public function get_lista()
    {
        $this->_select();
        $this->db->order_by('i.etapa', 'ASC')->order_by('i.nombre', 'ASC');
        return $this->db->get()->result_array();
    }

    public function get($id)
    {
        $this->_select();
        return $this->db->where('i.id', (int) $id)->get()->row_array();
    }

    // Para los desplegables
    public function get_opciones()
    {
        return $this->db->select('id, nombre')->order_by('nombre', 'ASC')->get('iniciativas')->result_array();
    }

    public function get_ajustes($id)
    {
        $this->db->where('iniciativa_id', (int) $id);
        $this->db->order_by("estado = 'completado'", '', FALSE);
        $this->db->order_by("FIELD(prioridad,'urgente','alta','media','baja')", '', FALSE);
        $this->db->order_by('id', 'ASC');
        return $this->db->get('ajustes')->result_array();
    }

    // Regla de validación: solo se acepta una iniciativa que exista
    public function regla()
    {
        return 'in_list[' . implode(',', array_column($this->get_opciones(), 'id')) . ']';
    }

    // ---------- Guardar ----------

    public function crear($datos)
    {
        $this->db->insert('iniciativas', $datos);
        return $this->db->insert_id();
    }

    // Guarda los cambios y, si cambió la etapa, cuándo (lo usa el informe de meses anteriores)
    public function actualizar($id, $datos)
    {
        $antes = $this->get($id);
        if (!$antes)
        {
            return FALSE;
        }

        $this->db->trans_start();
        $this->db->where('id', (int) $id)->update('iniciativas', $datos);
        if (isset($datos['etapa']) && $datos['etapa'] !== $antes['etapa'])
        {
            $this->db->insert('iniciativas_etapas', array(
                'iniciativa_id'  => (int) $id,
                'valor_anterior' => $antes['etapa'],
                'valor_nuevo'    => $datos['etapa'],
            ));
        }
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // Sus ajustes, reuniones y archivos se conservan (la llave foránea solo los desvincula)
    public function borrar($id)
    {
        return $this->db->where('id', (int) $id)->delete('iniciativas');
    }

    // Vincular no cuenta como un cambio del ajuste: conserva su fecha de actualización
    public function vincular_ajuste($ajuste_id, $iniciativa_id)
    {
        $this->db->set('iniciativa_id', $iniciativa_id);
        $this->db->set('actualizado_en', 'actualizado_en', FALSE);
        return $this->db->where('id', (int) $ajuste_id)->update('ajustes');
    }

    private function _select()
    {
        // Lo que aporta cada estado al avance, según ajuste_avance()
        $this->load->helper('ajustes');
        $puntos = 'CASE estado';
        foreach (ajuste_avance() as $estado => $valor)
        {
            $puntos .= ' WHEN ' . $this->db->escape($estado) . ' THEN ' . (int) $valor;
        }
        $puntos .= ' ELSE 0 END';

        $this->db->select('i.*, d.nombre AS departamento, COALESCE(a.total, 0) AS total,
                           COALESCE(a.completados, 0) AS completados, COALESCE(a.avance, 0) AS avance', FALSE);
        $this->db->from('iniciativas i');
        $this->db->join('departamentos d', 'd.id = i.departamento_id', 'left');
        $this->db->join("(SELECT iniciativa_id, COUNT(*) AS total, SUM(estado = 'completado') AS completados,
                                 FLOOR(AVG($puntos)) AS avance
                          FROM ajustes WHERE iniciativa_id IS NOT NULL GROUP BY iniciativa_id) a",
                        'a.iniciativa_id = i.id', 'left', FALSE);
    }
}
