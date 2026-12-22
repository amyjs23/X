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

    // Cuántos ajustes hay en cada estado, para los indicadores de la página Ajustes
    public function contar_por_estado()
    {
        $this->db->select("COALESCE(SUM(estado <> 'completado'), 0) AS abiertos,
                           COALESCE(SUM(estado = 'pendiente'), 0)   AS pendiente,
                           COALESCE(SUM(estado = 'en_proceso'), 0)  AS en_proceso,
                           COALESCE(SUM(estado = 'en_espera'), 0)   AS en_espera,
                           COALESCE(SUM(estado = 'completado'), 0)  AS completado", FALSE);
        return array_map('intval', $this->db->get('ajustes')->row_array());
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

    // $asignacion_id: asignación de una reunión que pasa a ser este ajuste.
    // Devuelve el id, o FALSE si esa asignación ya se había pasado (doble envío)
    public function crear($asignacion_id = NULL)
    {
        $data = array(
            'titulo'         => trim($this->input->post('titulo')),
            'departamento'   => trim($this->input->post('departamento')),
            'prioridad'      => $this->input->post('prioridad'),
            'solicitado_por' => $this->_opcional('solicitado_por'),
            'modulo'         => $this->_opcional('modulo'),
            'responsable'    => $this->_opcional('responsable'),
            'fecha_limite'   => $this->_opcional('fecha_limite'),
            'descripcion'    => $this->_opcional('descripcion'),
            'iniciativa_id'  => $this->_opcional('iniciativa_id'),
        );

        $this->db->trans_begin();
        $this->db->insert('ajustes', $data);
        $id = $this->db->insert_id();
        $this->_registrar($id, 'creado');

        $ok = TRUE;
        if ($asignacion_id)
        {
            $this->db->where('id', (int) $asignacion_id)->where('ajuste_id IS NULL', NULL, FALSE);
            $this->db->update('reuniones_asignaciones', array('ajuste_id' => $id));
            $ok = ($this->db->affected_rows() === 1);
        }

        if (!$ok || !$this->db->trans_status())
        {
            $this->db->trans_rollback();
            return FALSE;
        }
        $this->db->trans_commit();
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