<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Consultas por departamento y por módulo.
 * Los ajustes guardan el departamento por nombre (ajustes.departamento = departamentos.nombre)
 * y el módulo como texto libre (ajustes.modulo, NULL = sin módulo).
 */
class Departamentos_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function get($id)
    {
        return $this->db->get_where('departamentos', array('id' => (int) $id))->row_array();
    }

    // Todos los departamentos con sus ajustes abiertos y totales; primero los que tienen más abiertos
    public function get_todos_con_conteo()
    {
        $sql = "SELECT d.id, d.nombre, COUNT(a.id) AS total,
                    COALESCE(SUM(a.estado <> 'completado'), 0) AS abiertos
                FROM departamentos d
                LEFT JOIN ajustes a ON a.departamento = d.nombre
                GROUP BY d.id, d.nombre
                ORDER BY abiertos DESC, d.nombre ASC";
        return $this->db->query($sql)->result_array();
    }

    public function get_por_nombre($nombre)
    {
        return $this->db->get_where('departamentos', array('nombre' => $nombre))->row_array();
    }

    // Conteos de un departamento
    public function get_resumen($nombre)
    {
        $this->db->select("COUNT(*) AS total,
                           COALESCE(SUM(estado <> 'completado'), 0) AS abiertos,
                           COALESCE(SUM(estado = 'completado'), 0) AS completados,
                           COALESCE(SUM(estado = 'en_proceso'), 0) AS en_proceso,
                           COALESCE(SUM(estado = 'en_espera'), 0) AS en_espera", FALSE);
        $this->db->where('departamento', $nombre);

        return array_map('intval', $this->db->get('ajustes')->row_array());
    }

    // Ajustes del departamento: abiertos primero, luego por prioridad y fecha
    public function get_ajustes($nombre)
    {
        $this->db->where('departamento', $nombre);
        $this->db->order_by("estado = 'completado'", '', FALSE);
        $this->db->order_by("FIELD(prioridad,'urgente','alta','media','baja')", '', FALSE);
        $this->db->order_by('fecha_limite IS NULL', '', FALSE);
        $this->db->order_by('fecha_limite', 'ASC');
        return $this->db->get('ajustes')->result_array();
    }

    // Línea de tiempo: todos los eventos del historial de los ajustes del departamento
    public function get_actividad($nombre, $limite = 200)
    {
        $this->db->select('h.*, a.titulo, a.modulo');
        $this->db->from('ajustes_historial h');
        $this->db->join('ajustes a', 'a.id = h.ajuste_id');
        $this->db->where('a.departamento', $nombre);
        $this->db->order_by('h.creado_en', 'DESC')->order_by('h.id', 'DESC');
        $this->db->limit($limite);
        return $this->db->get()->result_array();
    }
}
