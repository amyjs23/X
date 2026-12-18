<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Documentos compartidos entre las cuentas con acceso. Todo aquí exige haber iniciado sesión.
 */
class Documentos extends CI_Controller {

    private $usuario;

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('url', 'form', 'ajustes', 'documentos'));
        $this->load->library('sesion_privada');

        $this->usuario = $this->sesion_privada->usuario();
        if (!$this->usuario)
        {
            if ($this->input->is_ajax_request())
            {
                set_status_header(401);
                header('Content-Type: application/json');
                exit(json_encode(array('error' => 'Tu sesión terminó. Vuelve a entrar y reintenta.')));
            }
            redirect('acceso?volver=documentos');
        }

        $this->load->model(array('documentos_model', 'ajustes_model'));
        $this->output->set_header('Cache-Control: no-store');
    }

    public function index()
    {
        $data['title']      = 'Documentos';
        $data['usuario']    = $this->usuario;
        $data['documentos'] = $this->documentos_model->get_lista();
        $data['ajustes']    = $this->ajustes_model->get_abiertos();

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
        if (!$parte || $parte['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($parte['tmp_name']))
        {
            return $this->_json(array('error' => 'No llegó una parte del archivo.'), 500);
        }

        // Cada cuenta tiene sus propias subidas
        $subida = $this->usuario['id'] . '_' . $subida;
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
            'usuario_id' => $this->usuario['id'],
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

        // Libera la sesión para poder seguir usando el sistema mientras se descarga
        session_write_close();
        set_time_limit(0);
        while (ob_get_level()) { ob_end_clean(); }

        // Siempre como descarga: un archivo subido nunca se ejecuta dentro del sistema
        $simple = preg_replace('/[^\x20-\x7E]|["\\\\%]/', '_', $d['nombre']);
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . $simple . "\"; filename*=UTF-8''" . rawurlencode($d['nombre']));
        header('Content-Length: ' . filesize($ruta));
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit;
    }

    public function borrar($id = 0)
    {
        if ($this->input->method() !== 'post')
        {
            show_404();
        }
        $this->documentos_model->borrar($this->_documento_o_404($id));

        // Se vuelve al ajuste si se borró desde allí
        $volver = (string) $this->input->post('volver');
        redirect(preg_match('#^ajustes/ver/\d+\z#', $volver) ? $volver . '#documentos' : 'documentos');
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
