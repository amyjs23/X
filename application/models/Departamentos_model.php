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

    public function get_por_nombre($nombre)
    {
        return $this->db->get_where('departamentos', array('nombre' => $nombre))->row_array();
    }

    // Todos los departamentos con sus conteos y la fecha de su última actividad (para el dashboard)
    public function get_todos_con_stats()
    {
        $sql = "SELECT d.id, d.nombre,
                    COUNT(a.id)                                                       AS total,
                    COALESCE(SUM(a.estado <> 'completado'), 0)                        AS abiertos,
                    COALESCE(SUM(a.estado = 'completado'), 0)                         AS completados,
                    COALESCE(SUM(a.estado <> 'completado' AND a.fecha_limite < CURDATE()), 0) AS vencidos,
                    COALESCE(SUM(a.estado = 'en_espera'), 0)                          AS en_espera,
                    COUNT(DISTINCT a.modulo)                                          AS modulos,
                    MAX(h.ultima)                                                     AS ultima_actividad
                FROM departamentos d
                LEFT JOIN ajustes a ON a.departamento = d.nombre
                LEFT JOIN (SELECT ajuste_id, MAX(creado_en) AS ultima
                           FROM ajustes_historial GROUP BY ajuste_id) h ON h.ajuste_id = a.id
                GROUP BY d.id, d.nombre
                ORDER BY d.nombre ASC";
        return $this->db->query($sql)->result_array();
    }

    // Conteos de un departamento, opcionalmente limitado a un módulo
    public function get_resumen($nombre, $modulo = FALSE)
    {
        $this->db->select("COUNT(*) AS total,
                           COALESCE(SUM(estado <> 'completado'), 0) AS abiertos,
                           COALESCE(SUM(estado = 'completado'), 0) AS completados,
                           COALESCE(SUM(estado <> 'completado' AND fecha_limite < CURDATE()), 0) AS vencidos,
                           COALESCE(SUM(estado = 'en_proceso'), 0) AS en_proceso,
                           COALESCE(SUM(estado = 'en_espera'), 0) AS en_espera", FALSE);
        $this->db->where('departamento', $nombre);
        $this->_filtro_modulo('modulo', $modulo);

        return array_map('intval', $this->db->get('ajustes')->row_array());
    }

    // Módulos de un departamento con sus conteos y última actividad
    public function get_modulos($nombre)
    {
        $sql = "SELECT COALESCE(a.modulo, '')               AS modulo,
                    COUNT(*)                                AS total,
                    SUM(a.estado <> 'completado')           AS abiertos,
                    SUM(a.estado = 'completado')            AS completados,
                    MAX(h.ultima)                           AS ultima_actividad
                FROM ajustes a
                LEFT JOIN (SELECT ajuste_id, MAX(creado_en) AS ultima
                           FROM ajustes_historial GROUP BY ajuste_id) h ON h.ajuste_id = a.id
                WHERE a.departamento = ?
                GROUP BY COALESCE(a.modulo, '')
                ORDER BY (COALESCE(a.modulo, '') = '') ASC, ultima_actividad DESC, modulo ASC";
        return $this->db->query($sql, array($nombre))->result_array();
    }

    // Ajustes del departamento (y módulo): abiertos primero, luego por prioridad y fecha
    public function get_ajustes($nombre, $modulo = FALSE)
    {
        $this->db->where('departamento', $nombre);
        $this->_filtro_modulo('modulo', $modulo);
        $this->db->order_by("estado = 'completado'", '', FALSE);
        $this->db->order_by("FIELD(prioridad,'urgente','alta','media','baja')", '', FALSE);
        $this->db->order_by('fecha_limite IS NULL', '', FALSE);
        $this->db->order_by('fecha_limite', 'ASC');
        return $this->db->get('ajustes')->result_array();
    }

    // Línea de tiempo: todos los eventos del historial de los ajustes del departamento (y módulo)
    public function get_actividad($nombre, $modulo = FALSE, $limite = 200)
    {
        $this->db->select('h.*, a.titulo, a.modulo');
        $this->db->from('ajustes_historial h');
        $this->db->join('ajustes a', 'a.id = h.ajuste_id');
        $this->db->where('a.departamento', $nombre);
        $this->_filtro_modulo('a.modulo', $modulo);
        $this->db->order_by('h.creado_en', 'DESC')->order_by('h.id', 'DESC');
        $this->db->limit($limite);
        return $this->db->get()->result_array();
    }

    // $modulo: FALSE = todos, '' = sin módulo, texto = ese módulo
    private function _filtro_modulo($columna, $modulo)
    {
        if ($modulo === FALSE)
        {
            return;
        }
        if ($modulo === '')
        {
            $this->db->where($columna . ' IS NULL', NULL, FALSE);
        }
        else
        {
            $this->db->where($columna, $modulo);
        }
    }
}
