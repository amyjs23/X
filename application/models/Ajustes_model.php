<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ajustes_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function get_abiertos()
    {
        $this->db->where('estado !=', 'completado');
        $this->db->order_by("FIELD(prioridad,'urgente','alta','media','baja')", '', FALSE);
        $this->db->order_by('fecha_limite IS NULL', '', FALSE);
        $this->db->order_by('fecha_limite', 'ASC');
        return $this->db->get('ajustes')->result_array();
    }

    public function get_resumen()
    {
        $sql = "SELECT
                    COUNT(*) AS abiertos,
                    SUM(prioridad = 'urgente') AS urgentes,
                    SUM(fecha_limite < CURDATE()) AS vencidos,
                    SUM(fecha_limite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS semana,
                    SUM(estado = 'en_proceso') AS en_proceso,
                    SUM(estado = 'en_espera') AS en_espera,
                    (SELECT COUNT(*) FROM ajustes WHERE estado = 'completado') AS completados
                FROM ajustes
                WHERE estado <> 'completado'";
        $fila = $this->db->query($sql)->row_array();

        $resumen = array();
        foreach ($fila as $clave => $valor)
        {
            $resumen[$clave] = (int) $valor;
        }
        return $resumen;
    }

    public function get_por_estado()
    {
        $base = array('pendiente' => 0, 'en_proceso' => 0, 'en_espera' => 0, 'completado' => 0);

        $this->db->select('estado, COUNT(*) AS n', FALSE);
        $this->db->group_by('estado');
        foreach ($this->db->get('ajustes')->result_array() as $f)
        {
            $base[$f['estado']] = (int) $f['n'];
        }
        return $base;
    }

    public function get_stats_depto()
    {
        $sql = "SELECT departamento,
                    COUNT(*) AS abiertas,
                    SUM(fecha_limite < CURDATE()) AS vencidas,
                    SUM(fecha_limite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS semana,
                    SUM(estado = 'en_espera') AS en_espera
                FROM ajustes
                WHERE estado <> 'completado'
                GROUP BY departamento
                ORDER BY abiertas DESC, departamento ASC";
        return $this->db->query($sql)->result_array();
    }

    public function get_departamentos()
    {
        return $this->db->order_by('nombre', 'ASC')->get('departamentos')->result_array();
    }  

        // Últimos ajustes completados, para la sección plegable
    public function get_completados($limite = 8)
    {
        $this->db->where('estado', 'completado');
        $this->db->order_by('actualizado_en', 'DESC');
        $this->db->limit($limite);
        return $this->db->get('ajustes')->result_array();
    }

    // Un solo ajuste (para la página de detalle)
    public function get($id)
    {
        return $this->db->get_where('ajustes', array('id' => (int) $id))->row_array();
    }

    // Cambia el estado de un ajuste y lo deja en el historial
    public function cambiar_estado($id, $estado)
    {
        return $this->actualizar($id, array('estado' => $estado));
    }

    // Actualiza los campos indicados y registra en el historial solo los que cambiaron
    public function actualizar($id, $cambios)
    {
        $actual = $this->get($id);
        if (!$actual)
        {
            return FALSE;
        }

        $diferentes = array();
        foreach ($cambios as $campo => $nuevo)
        {
            if ((string) $actual[$campo] !== (string) $nuevo)
            {
                $diferentes[$campo] = $nuevo;
            }
        }
        if (empty($diferentes))
        {
            return TRUE;
        }

        $this->db->trans_start();
        $this->db->where('id', (int) $id)->update('ajustes', $diferentes);
        foreach ($diferentes as $campo => $nuevo)
        {
            $this->_registrar($id, 'cambio', $campo, $actual[$campo], $nuevo);
        }
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function crear()
    {
        $data = array(
            'titulo'         => trim($this->input->post('titulo')),
            'departamento'   => trim($this->input->post('departamento')),
            'prioridad'      => $this->input->post('prioridad'),
            'solicitado_por' => $this->_opcional('solicitado_por'),
            'modulo'         => $this->_opcional('modulo'),
            'responsable'    => $this->_opcional('responsable'),
            'fecha_limite'   => $this->_opcional('fecha_limite'),
        );

        $this->db->trans_start();
        $this->db->insert('ajustes', $data);
        $id = $this->db->insert_id();
        $this->_registrar($id, 'creado');
        $this->db->trans_complete();

        return $id;
    }

    // ---------- Notas ----------

    public function get_notas($ajuste_id)
    {
        $this->db->where('ajuste_id', (int) $ajuste_id);
        $this->db->order_by('creado_en', 'DESC')->order_by('id', 'DESC');
        return $this->db->get('ajustes_notas')->result_array();
    }

    public function agregar_nota($ajuste_id, $autor, $nota)
    {
        $this->db->trans_start();
        $this->db->insert('ajustes_notas', array(
            'ajuste_id' => (int) $ajuste_id,
            'autor'     => $autor,
            'nota'      => $nota,
        ));
        $this->_registrar($ajuste_id, 'nota', NULL, NULL, $autor);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // ---------- Historial ----------

    public function get_historial($ajuste_id)
    {
        $this->db->where('ajuste_id', (int) $ajuste_id);
        $this->db->order_by('creado_en', 'DESC')->order_by('id', 'DESC');
        return $this->db->get('ajustes_historial')->result_array();
    }

    private function _registrar($ajuste_id, $tipo, $campo = NULL, $anterior = NULL, $nuevo = NULL)
    {
        $this->db->insert('ajustes_historial', array(
            'ajuste_id'      => (int) $ajuste_id,
            'tipo'           => $tipo,
            'campo'          => $campo,
            'valor_anterior' => $anterior,
            'valor_nuevo'    => $nuevo,
        ));
    }

    private function _opcional($campo)
    {
        $valor = trim((string) $this->input->post($campo));
        return ($valor === '') ? NULL : $valor;
    }
}