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

    // ---------- Consultas ----------

    // Una reunión con sus participantes (NULL si no existe)
    public function get($id)
    {
        $filas = $this->db->get_where('reuniones', array('id' => (int) $id))->result_array();
        $filas = $this->_con_participantes($filas);
        return isset($filas[0]) ? $filas[0] : NULL;
    }

    // Dos semanas seguidas (lunes a domingo) a partir de la semana que contiene $fecha:
    // [ ['lunes' => Y-m-d, 'domingo' => Y-m-d, 'dias' => [Y-m-d => [reuniones]]], ... ]
    public function get_semanas($fecha)
    {
        $lunes = date('Y-m-d', strtotime('monday this week', strtotime($fecha)));
        $fin   = date('Y-m-d', strtotime($lunes . ' +13 days'));

        $por_dia = array();
        $this->_select_lista();
        $this->db->where('fecha >=', $lunes)->where('fecha <=', $fin);
        $this->db->order_by('fecha', 'ASC')->order_by('hora IS NULL', '', FALSE)->order_by('hora', 'ASC');
        foreach ($this->_con_participantes($this->db->get('reuniones')->result_array()) as $r)
        {
            $por_dia[$r['fecha']][] = $r;
        }

        $semanas = array();
        for ($s = 0; $s < 2; $s++)
        {
            $dias = array();
            for ($d = 0; $d < 7; $d++)
            {
                $dia = date('Y-m-d', strtotime($lunes . ' +' . ($s * 7 + $d) . ' days'));
                $dias[$dia] = isset($por_dia[$dia]) ? $por_dia[$dia] : array();
            }
            $claves = array_keys($dias);
            $semanas[] = array('lunes' => $claves[0], 'domingo' => $claves[6], 'dias' => $dias);
        }
        return $semanas;
    }

    // Cuántas reuniones hay después de las semanas que se están mostrando
    public function contar_despues($semanas)
    {
        $ultima = end($semanas);
        return $this->db->where('fecha >', $ultima['domingo'])->count_all_results('reuniones');
    }

    // Reuniones posteriores a una fecha, de la más cercana a la más lejana
    public function get_despues($fecha, $limite = 20)
    {
        $this->_select_lista();
        $this->db->where('fecha >', $fecha)->order_by('fecha', 'ASC')->order_by('hora', 'ASC')->limit($limite);
        return $this->_con_participantes($this->db->get('reuniones')->result_array());
    }

    // Reuniones anteriores a una fecha, de la más reciente a la más antigua
    public function get_antes($fecha, $limite = 20)
    {
        $this->_select_lista();
        $this->db->where('fecha <', $fecha)->order_by('fecha', 'DESC')->order_by('hora', 'DESC')->limit($limite);
        return $this->_con_participantes($this->db->get('reuniones')->result_array());
    }

    // Reuniones entre dos fechas (ambas incluidas), en orden
    public function get_entre($desde, $hasta)
    {
        $this->_select_lista();
        $this->db->where('fecha >=', $desde)->where('fecha <=', $hasta)->order_by('fecha', 'ASC')->order_by('hora', 'ASC');
        return $this->_con_participantes($this->db->get('reuniones')->result_array());
    }

    public function get_de_iniciativa($iniciativa_id)
    {
        $this->_select_lista();
        $this->db->where('iniciativa_id', (int) $iniciativa_id)->order_by('fecha', 'DESC')->order_by('hora', 'DESC');
        return $this->_con_participantes($this->db->get('reuniones')->result_array());
    }

    // Reunión de la que salió un ajuste (NULL si se anotó directamente)
    public function get_origen_ajuste($ajuste_id)
    {
        $this->db->select('r.id, r.titulo, r.fecha')->from('reuniones_asignaciones s')->join('reuniones r', 'r.id = s.reunion_id');
        return $this->db->where('s.ajuste_id', (int) $ajuste_id)->get()->row_array();
    }

    // Nombres ya usados, para autocompletar a las personas y a los responsables
    public function get_personas()
    {
        $sql = "SELECT nombre FROM reuniones_participantes
                UNION SELECT responsable FROM reuniones_asignaciones WHERE responsable IS NOT NULL
                UNION SELECT responsable FROM ajustes WHERE responsable IS NOT NULL
                UNION SELECT solicitado_por FROM ajustes WHERE solicitado_por IS NOT NULL
                ORDER BY nombre";
        return array_column($this->db->query($sql)->result_array(), 'nombre');
    }

    // ---------- Guardar la reunión ----------

    // $participantes: [ ['nombre' => ..., 'departamento' => ... o NULL], ... ]
    public function crear($participantes)
    {
        $this->db->trans_start();
        $this->db->insert('reuniones', $this->_datos_formulario());
        $id = $this->db->insert_id();
        $this->_guardar_participantes($id, $participantes);
        $this->db->trans_complete();

        return $id;
    }

    public function actualizar($id, $participantes)
    {
        $this->db->trans_start();
        $this->db->where('id', (int) $id)->update('reuniones', $this->_datos_formulario());
        $this->db->where('reunion_id', (int) $id)->delete('reuniones_participantes');
        $this->_guardar_participantes($id, $participantes);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    // Las personas y asignaciones se eliminan en cascada (llaves foráneas)
    public function borrar($id)
    {
        return $this->db->where('id', (int) $id)->delete('reuniones');
    }

    public function guardar_campo($id, $campo, $valor)
    {
        return $this->db->where('id', (int) $id)->update('reuniones', array($campo => ($valor === '') ? NULL : $valor));
    }

    // ---------- Asignaciones ----------

    // Pendientes primero y, dentro de cada grupo, por fecha límite.
    // Si la asignación pasó a ajustes, está completada cuando lo esté su ajuste ('ajuste_estado').
    public function get_asignaciones($reunion_id)
    {
        $this->db->select("s.id, s.reunion_id, s.ajuste_id, s.descripcion, s.responsable, s.fecha_limite, s.frase,
                           a.estado AS ajuste_estado, IF(a.id IS NULL, s.completada, a.estado = 'completado') AS completada", FALSE);
        $this->db->from('reuniones_asignaciones s')->join('ajustes a', 'a.id = s.ajuste_id', 'left');
        $this->db->where('s.reunion_id', (int) $reunion_id);
        $this->db->order_by('completada', 'ASC')->order_by('s.fecha_limite IS NULL', '', FALSE);
        $this->db->order_by('s.fecha_limite', 'ASC')->order_by('s.id', 'ASC');
        return $this->db->get()->result_array();
    }

    public function get_asignacion($id)
    {
        return $this->db->get_where('reuniones_asignaciones', array('id' => (int) $id))->row_array();
    }

    public function agregar_asignaciones($filas)
    {
        return empty($filas) ? 0 : $this->db->insert_batch('reuniones_asignaciones', $filas);
    }

    public function alternar_asignacion($id)
    {
        $this->db->set('completada', '1 - completada', FALSE);
        return $this->db->where('id', (int) $id)->where('ajuste_id IS NULL', NULL, FALSE)->update('reuniones_asignaciones');
    }

    public function borrar_asignacion($id)
    {
        return $this->db->where('id', (int) $id)->delete('reuniones_asignaciones');
    }

    // ---------- Ayudantes internos ----------

    // En las listas no hace falta traer el texto completo de la transcripción
    private function _select_lista()
    {
        $this->db->select('id, tipo, titulo, departamento, fecha, hora, modalidad, lugar,
                           (transcripcion IS NOT NULL) AS transcrita', FALSE);
    }

    // Agrega a cada reunión su clave 'participantes'; el departamento vacío toma el de la reunión
    private function _con_participantes($reuniones)
    {
        if (empty($reuniones))
        {
            return array();
        }

        $por_reunion = array();
        $this->db->where_in('reunion_id', array_column($reuniones, 'id'))->order_by('id', 'ASC');
        foreach ($this->db->get('reuniones_participantes')->result_array() as $p)
        {
            $por_reunion[$p['reunion_id']][] = $p;
        }

        foreach ($reuniones as $i => $r)
        {
            $lista = isset($por_reunion[$r['id']]) ? $por_reunion[$r['id']] : array();
            foreach ($lista as $j => $p)
            {
                $lista[$j]['depto'] = $p['departamento'] ?: $r['departamento'];
            }
            $reuniones[$i]['participantes'] = $lista;
        }
        return $reuniones;
    }

    private function _guardar_participantes($id, $participantes)
    {
        foreach ($participantes as $p)
        {
            $this->db->insert('reuniones_participantes', array('reunion_id' => (int) $id) + $p);
        }
    }

    private function _datos_formulario()
    {
        return array(
            'tipo'         => $this->input->post('tipo'),
            'titulo'       => trim($this->input->post('titulo')),
            'departamento' => $this->_opcional('departamento'),
            'iniciativa_id' => $this->_opcional('iniciativa_id'),
            'fecha'        => $this->input->post('fecha'),
            'hora'         => $this->_opcional('hora'),
            'modalidad'    => $this->input->post('modalidad'),
            'lugar'        => $this->_opcional('lugar'),
            'notas'        => $this->_opcional('notas'),
            'temas'        => $this->_opcional('temas'),
        );
    }

    private function _opcional($campo)
    {
        $valor = trim((string) $this->input->post($campo));
        return ($valor === '') ? NULL : $valor;
    }
}
