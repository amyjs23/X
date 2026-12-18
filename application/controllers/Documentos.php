<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Documentos compartidos, organizados por departamento.
 */
class Documentos extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('url', 'form', 'ajustes', 'documentos'));
        $this->load->model(array('documentos_model', 'ajustes_model', 'departamentos_model', 'iniciativas_model'));
    }

    public function index()
    {
        $data['title']         = 'Documentos';
        $data['grupos']        = $this->_por_departamento($this->documentos_model->get_lista());
        $data['ajustes']       = $this->ajustes_model->get_abiertos();
        $data['departamentos'] = $this->ajustes_model->get_departamentos();

        $this->load->view('layouts/header', $data);
        $this->load->view('documentos/index', $data);
        $this->load->view('layouts/footer');
    }

    // Recibe un archivo por partes (JSON). Así los archivos pesados no dependen del límite de PHP.
    // subida: identificador creado por el navegador; desde: byte donde empieza esta parte.
    public function subir()
    {
        if ($this->input->method() !== 'post' || !$this->input->is_ajax_request())
        {
            show_404();
        }

        $subida = (string) $this->input->post('subida');
        $nombre = documento_nombre_limpio((string) $this->input->post('nombre'));
        $tamano = (int) $this->input->post('tamano');
        $desde  = (int) $this->input->post('desde');
        $ajuste = (int) $this->input->post('ajuste_id');
        $depto  = (int) $this->input->post('departamento_id');
        $id_iniciativa = (int) $this->input->post('iniciativa_id');
        $iniciativa    = $id_iniciativa ? $this->iniciativas_model->get($id_iniciativa) : NULL;
        $parte  = isset($_FILES['parte']) ? $_FILES['parte'] : NULL;

        if (!preg_match('/^[a-f0-9]{32}\z/', $subida) || $nombre === '')
        {
            return $this->_json(array('error' => 'La subida no es válida.'), 400);
        }
        if ($tamano < 1 || $tamano > Documentos_model::TAMANO_MAXIMO)
        {
            return $this->_json(array('error' => 'El archivo está vacío o pesa más de ' . tamano_legible(Documentos_model::TAMANO_MAXIMO) . '.'), 400);
        }
        if ($ajuste && !$this->ajustes_model->get($ajuste))
        {
            return $this->_json(array('error' => 'Ese ajuste ya no existe.'), 400);
        }
        if ($id_iniciativa && !$iniciativa)
        {
            return $this->_json(array('error' => 'Esa iniciativa ya no existe.'), 400);
        }
        if ($iniciativa && !$depto)
        {
            $depto = (int) $iniciativa['departamento_id'];
        }
        if ($depto && !$this->departamentos_model->get($depto))
        {
            return $this->_json(array('error' => 'Ese departamento ya no existe.'), 400);
        }
        if (!$parte || $parte['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($parte['tmp_name']))
        {
            return $this->_json(array('error' => 'No llegó una parte del archivo.'), 500);
        }

        if ($desde === 0 && !$this->documentos_model->preparar($tamano))
        {
            return $this->_json(array('error' => 'No hay espacio suficiente en el servidor.'), 400);
        }

        // Si no coincide, el navegador continúa desde donde el servidor se quedó
        $recibido = $this->documentos_model->recibido($subida);
        if ($recibido !== $desde || $recibido + $parte['size'] > $tamano)
        {
            return $this->_json(array('recibido' => $recibido), 409);
        }

        if (!$this->documentos_model->agregar_parte($subida, $parte['tmp_name']))
        {
            return $this->_json(array('error' => 'No se pudo guardar el archivo en el servidor.'), 500);
        }

        $recibido += $parte['size'];
        $completo = ($recibido === $tamano);
        if ($completo && !$this->documentos_model->terminar($subida, array(
            'ajuste_id'  => $ajuste ?: NULL,
            'iniciativa_id' => (!$ajuste && $iniciativa) ? $iniciativa['id'] : NULL,
            // Con ajuste, el departamento y la iniciativa son los del ajuste y no se guardan aparte
            'departamento_id' => (!$ajuste && $depto) ? $depto : NULL,
            'nombre'     => $nombre,
            'tamano'     => $tamano,
        )))
        {
            return $this->_json(array('error' => 'No se pudo guardar el archivo en el servidor.'), 500);
        }

        $this->_json(array('recibido' => $recibido, 'completo' => $completo));
    }

    public function bajar($id = 0)
    {
        $d    = $this->_documento_o_404($id);
        $ruta = $this->documentos_model->ruta($d);
        if (!is_file($ruta))
        {
            show_404();
        }

        set_time_limit(0);
        while (ob_get_level()) { ob_end_clean(); }

        // Siempre como descarga: un archivo subido nunca se ejecuta dentro del sistema
        $simple = preg_replace('/[^\x20-\x7E]|["\\\\%]/', '_', $d['nombre']);
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $simple . "\"; filename*=UTF-8''" . rawurlencode($d['nombre']));
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;
    }

    // Cambia el departamento de un archivo que no es de un ajuste (vacío = general)
    public function mover($id = 0)
    {
        $d     = $this->_documento_o_404($id);
        $depto = (int) $this->input->post('departamento_id');
        if ($this->input->method() !== 'post' || $d['ajuste_id'] || ($depto && !$this->departamentos_model->get($depto)))
        {
            show_404();
        }
        $this->documentos_model->mover($d['id'], $depto ?: NULL);
        redirect('documentos');
    }

    public function borrar($id = 0)
    {
        if ($this->input->method() !== 'post')
        {
            show_404();
        }
        $this->documentos_model->borrar($this->_documento_o_404($id));

        // Se vuelve al ajuste, al departamento o a la iniciativa si se borró desde allí
        $volver = (string) $this->input->post('volver');
        redirect(preg_match('#^(ajustes|departamentos|iniciativas)/ver/\d+\z#', $volver) ? $volver . '#documentos' : 'documentos');
    }

    // [ nombre del departamento => documentos ]; '' son los generales y van primero
    private function _por_departamento($documentos)
    {
        $grupos = array();
        foreach ($documentos as $d)
        {
            $grupos[(string) $d['departamento']][] = $d;
        }
        uksort($grupos, 'strcoll');
        return $grupos;
    }

    private function _documento_o_404($id)
    {
        $d = $this->documentos_model->get($id);
        if (!$d)
        {
            show_404();
        }
        return $d;
    }

    private function _json($datos, $codigo = 200)
    {
        $this->output->set_status_header($codigo)
                     ->set_content_type('application/json')
                     ->set_output(json_encode($datos));
    }
}
