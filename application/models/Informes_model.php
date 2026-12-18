<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Consultas del informe mensual.
 */
class Informes_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Ajustes completados entre dos fechas (Y-m-d, ambas incluidas) que siguen completados.
    // Cuenta el último cambio a "completado" del historial: editar un ajuste viejo no lo mueve de mes.
    public function get_completados($desde, $hasta)
    {
        $sql = "SELECT a.titulo, a.departamento, i.nombre AS iniciativa
                FROM ajustes a
                LEFT JOIN iniciativas i ON i.id = a.iniciativa_id
                LEFT JOIN (SELECT ajuste_id, MAX(creado_en) AS fecha FROM ajustes_historial
                           WHERE campo = 'estado' AND valor_nuevo = 'completado'
                           GROUP BY ajuste_id) h ON h.ajuste_id = a.id
                WHERE a.estado = 'completado'
                  AND DATE(COALESCE(h.fecha, a.actualizado_en)) BETWEEN ? AND ?
                ORDER BY a.departamento, COALESCE(h.fecha, a.actualizado_en)";
        return $this->db->query($sql, array($desde, $hasta))->result_array();
    }
}
