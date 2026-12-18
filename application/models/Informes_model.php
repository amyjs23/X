<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Consultas del informe mensual: cómo estaba todo en una fecha de corte ($corte, 'Y-m-d H:i:s').
 * Lo creado después del corte no aparece, y el estado o la etapa son los de ese momento.
 */
class Informes_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Ajustes que existían al corte, con su 'estado' en ese momento.
    // 'completado_en' es el último cambio a completado hasta el corte: editar un ajuste viejo no lo mueve de mes
    // (los que se completaron antes de existir el historial usan su última actualización).
    public function get_ajustes($corte)
    {
        $estado = $this->_valor_al_corte('ajustes_historial', 'ajuste_id', "h.campo = 'estado' AND", 'a.estado', 'a.id');
        $sql = "SELECT a.titulo, a.departamento, a.iniciativa_id, i.nombre AS iniciativa, $estado AS estado,
                    COALESCE((SELECT MAX(h.creado_en) FROM ajustes_historial h
                              WHERE h.ajuste_id = a.id AND h.campo = 'estado'
                                AND h.valor_nuevo = 'completado' AND h.creado_en <= ?), a.actualizado_en) AS completado_en
                FROM ajustes a
                LEFT JOIN iniciativas i ON i.id = a.iniciativa_id AND i.creado_en <= ?
                WHERE a.creado_en <= ?
                ORDER BY a.departamento, FIELD(a.prioridad, 'urgente', 'alta', 'media', 'baja'), a.id";
        return $this->db->query($sql, array_fill(0, 5, $corte))->result_array();
    }

    // Iniciativas que existían al corte, con su 'etapa' en ese momento, en el orden de las etapas
    public function get_iniciativas($corte)
    {
        $etapa = $this->_valor_al_corte('iniciativas_etapas', 'iniciativa_id', '', 'i.etapa', 'i.id');
        $sql = "SELECT * FROM (
                SELECT i.id, i.nombre, i.beneficio, d.nombre AS departamento, $etapa AS etapa
                FROM iniciativas i
                LEFT JOIN departamentos d ON d.id = i.departamento_id
                WHERE i.creado_en <= ?) t
                ORDER BY FIELD(t.etapa, 'idea', 'analisis', 'desarrollo', 'piloto', 'en_uso'), t.nombre";
        return $this->db->query($sql, array_fill(0, 3, $corte))->result_array();
    }

    // Valor de un campo al corte: el último cambio hasta esa fecha; si no hay, lo que tenía antes
    // del primer cambio posterior; y si nunca cambió, el actual. Usa dos parámetros (?) con el corte.
    private function _valor_al_corte($tabla, $llave, $filtro, $actual, $id)
    {
        return "COALESCE(
                    (SELECT h.valor_nuevo FROM $tabla h WHERE $filtro h.$llave = $id AND h.creado_en <= ?
                     ORDER BY h.creado_en DESC, h.id DESC LIMIT 1),
                    (SELECT h.valor_anterior FROM $tabla h WHERE $filtro h.$llave = $id AND h.creado_en > ?
                     ORDER BY h.creado_en ASC, h.id ASC LIMIT 1),
                    $actual)";
    }
}
