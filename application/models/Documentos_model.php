<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Documentos compartidos. El contenido vive en application/documentos (carpeta que Apache no
 * sirve directamente) con un nombre aleatorio; solo se entrega a través del controlador.
 */
class Documentos_model extends CI_Model {

    const TAMANO_MAXIMO = 5368709120;   // 5 GB por archivo

    private $carpeta;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->carpeta = APPPATH . 'documentos' . DIRECTORY_SEPARATOR;
    }

    // ---------- Consultas ----------

    // Todos los documentos, o solo los de un ajuste; primero los más recientes.
    // 'iniciativa' es la del ajuste o la propia. 'departamento' es el del ajuste o, si no tiene ajuste, el que se eligió (NULL = general)
    public function get_lista($ajuste_id = NULL)
    {
        $this->db->select('d.*, a.titulo AS ajuste, COALESCE(a.iniciativa_id, d.iniciativa_id) AS iniciativa,
                           IF(d.ajuste_id IS NULL, p.nombre, a.departamento) AS departamento', FALSE);
        $this->db->from('documentos d');
        $this->db->join('ajustes a', 'a.id = d.ajuste_id', 'left');
        $this->db->join('departamentos p', 'p.id = d.departamento_id', 'left');
        if ($ajuste_id !== NULL)
        {
            $this->db->where('d.ajuste_id', (int) $ajuste_id);
        }
        $this->db->order_by('d.creado_en', 'DESC')->order_by('d.id', 'DESC');
        return $this->db->get()->result_array();
    }

    // Los de un departamento, incluidos los que se subieron en sus ajustes
    public function get_de_departamento($nombre)
    {
        return array_values(array_filter($this->get_lista(), function ($d) use ($nombre) {
            return $d['departamento'] === $nombre;
        }));
    }

    // Los de una iniciativa, incluidos los de sus ajustes
    public function get_de_iniciativa($id)
    {
        return array_values(array_filter($this->get_lista(), function ($d) use ($id) {
            return (int) $d['iniciativa'] === (int) $id;
        }));
    }

    public function get($id)
    {
        return $this->db->get_where('documentos', array('id' => (int) $id))->row_array();
    }

    public function ruta($documento)
    {
        return $this->carpeta . $documento['archivo'];
    }

    // ---------- Subida por partes ----------

    // Bytes que ya llegaron de una subida
    public function recibido($subida)
    {
        $ruta = $this->_ruta_parcial($subida);
        clearstatcache(TRUE, $ruta);
        return is_file($ruta) ? filesize($ruta) : 0;
    }

    // Prepara la carpeta y elimina subidas que quedaron a medias hace más de un día
    public function preparar($tamano)
    {
        if (!is_dir($this->carpeta) && !mkdir($this->carpeta, 0700, TRUE))
        {
            return FALSE;
        }
        foreach (glob($this->carpeta . '*.part') ?: array() as $vieja)
        {
            if (filemtime($vieja) < time() - 86400) { @unlink($vieja); }
        }
        return disk_free_space($this->carpeta) > $tamano + 1073741824;   // deja 1 GB libre
    }

    public function agregar_parte($subida, $temporal)
    {
        $origen  = fopen($temporal, 'rb');
        $destino = fopen($this->_ruta_parcial($subida), 'ab');
        $ok = $origen && $destino && stream_copy_to_stream($origen, $destino) === filesize($temporal);
        if ($origen)  { fclose($origen); }
        if ($destino) { $ok = fclose($destino) && $ok; }
        return $ok;
    }

    // Convierte la subida completa en un documento
    public function terminar($subida, $datos)
    {
        $datos['archivo'] = bin2hex(random_bytes(16));
        if (!rename($this->_ruta_parcial($subida), $this->ruta($datos)))
        {
            return FALSE;
        }
        return $this->db->insert('documentos', $datos);
    }

    // $departamento_id NULL = archivo general
    public function mover($id, $departamento_id)
    {
        return $this->db->where('id', (int) $id)->update('documentos', array('departamento_id' => $departamento_id));
    }

    public function borrar($documento)
    {
        $this->db->where('id', $documento['id'])->delete('documentos');
        $ruta = $this->ruta($documento);
        return !is_file($ruta) || unlink($ruta);
    }

    private function _ruta_parcial($subida)
    {
        return $this->carpeta . $subida . '.part';
    }
}
