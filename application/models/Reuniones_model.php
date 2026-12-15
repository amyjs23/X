<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reuniones_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Tipos de reunión: clave => nombre que se muestra
    public function tipos()
    {
        return array(
            'levantamiento' => 'Levantamiento',
            'seguimiento'   => 'Seguimiento',
            'capacitacion'  => 'Capacitación',
        );
    }

    // Reuniones de un año, ordenadas por fecha y hora
    public function get_por_anio($anio)
    {
        $this->db->where('fecha >=', ((int) $anio) . '-01-01');
        $this->db->where('fecha <=', ((int) $anio) . '-12-31');
        $this->db->order_by('fecha', 'ASC');
        $this->db->order_by('hora', 'ASC');
        return $this->db->get('reuniones')->result_array();
    }

    // Las reuniones del año repartidas por mes: [1 => [...], 2 => [...], ... 12 => [...]]
    public function get_calendario($anio)
    {
        $meses = array_fill(1, 12, array());
        foreach ($this->get_por_anio($anio) as $r)
        {
            $meses[(int) substr($r['fecha'], 5, 2)][] = $r;
        }
        return $meses;
    }

    // Próximas reuniones desde hoy
    public function get_proximas($limite = 8)
    {
        $this->db->where('fecha >= CURDATE()', NULL, FALSE);
        $this->db->order_by('fecha', 'ASC');
        $this->db->order_by('hora', 'ASC');
        $this->db->limit($limite);
        return $this->db->get('reuniones')->result_array();
    }

    public function crear()
    {
        $data = array(
            'tipo'         => $this->input->post('tipo'),
            'titulo'       => trim($this->input->post('titulo')),
            'departamento' => $this->_opcional('departamento'),
            'fecha'        => $this->input->post('fecha'),
            'hora'         => $this->_opcional('hora'),
            'lugar'        => $this->_opcional('lugar'),
            'notas'        => $this->_opcional('notas'),
        );
        return $this->db->insert('reuniones', $data);
    }

    private function _opcional($campo)
    {
        $valor = trim((string) $this->input->post($campo));
        return ($valor === '') ? NULL : $valor;
    }
}