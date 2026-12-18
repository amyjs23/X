<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Entrada a los documentos privados: iniciar sesión, primera configuración y cambio de contraseña.
 */
class Acceso extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('url', 'form'));
        $this->load->library(array('form_validation', 'sesion_privada'));
    }

    public function index()
    {
        $volver = $this->_volver();

        if ($this->sesion_privada->usuario())
        {
            redirect($volver);
        }
        if ($this->sesion_privada->puede_configurar())
        {
            redirect('acceso/configurar');
        }

        $error = '';
        if ($this->input->method() === 'post')
        {
            $error = $this->sesion_privada->entrar(
                trim((string) $this->input->post('usuario')), (string) $this->input->post('clave')
            );
            if ($error === '')
            {
                redirect($volver);
            }
        }

        $this->_mostrar('acceso/entrar', array(
            'title' => 'Entrar a documentos', 'volver' => $volver, 'error' => $error,
            'sin_cuentas' => !$this->sesion_privada->hay_usuarios(),
        ));
    }

    public function salir()
    {
        if ($this->input->method() === 'post')
        {
            $this->sesion_privada->salir();
        }
        redirect('ajustes');
    }

    // Primera vez: crea las dos cuentas que tendrán acceso
    public function configurar()
    {
        if (!$this->sesion_privada->puede_configurar())
        {
            redirect('acceso');
        }

        foreach (array(1 => 'tu cuenta', 2 => 'la cuenta de tu supervisor') as $n => $de)
        {
            $this->form_validation->set_rules('nombre' . $n, 'Nombre de ' . $de, 'trim|required|max_length[100]');
            $this->form_validation->set_rules('usuario' . $n, 'Usuario de ' . $de, 'trim|required|max_length[50]|regex_match[/^[a-zA-Z0-9._-]+$/]'
                . ($n === 2 ? '|differs[usuario1]' : ''));
            $this->form_validation->set_rules('clave' . $n, 'Contraseña de ' . $de, 'required|min_length[10]|max_length[72]');
        }

        if ($this->form_validation->run() === FALSE)
        {
            $this->_mostrar('acceso/configurar', array('title' => 'Configurar acceso'));
            return;
        }

        $cuentas = array();
        foreach (array(1, 2) as $n)
        {
            $cuentas[] = array(
                'nombre'  => $this->input->post('nombre' . $n),
                'usuario' => $this->input->post('usuario' . $n),
                'clave'   => $this->input->post('clave' . $n),
            );
        }
        $this->sesion_privada->crear_cuentas($cuentas);
        $this->sesion_privada->entrar($cuentas[0]['usuario'], $cuentas[0]['clave']);
        redirect('documentos');
    }

    public function clave()
    {
        $usuario = $this->sesion_privada->usuario();
        if (!$usuario)
        {
            redirect('acceso');
        }

        $this->form_validation->set_rules('actual', 'Contraseña actual', 'required');
        $this->form_validation->set_rules('nueva', 'Contraseña nueva', 'required|min_length[10]|max_length[72]');
        $this->form_validation->set_rules('repetir', 'Repetir contraseña', 'required|matches[nueva]');

        $error = '';
        if ($this->form_validation->run())
        {
            if (password_verify($this->input->post('actual'), $usuario['clave']))
            {
                $this->sesion_privada->cambiar_clave($this->input->post('nueva'));
                redirect('documentos');
            }
            $error = 'La contraseña actual no es correcta.';
        }

        $this->_mostrar('acceso/clave', array('title' => 'Cambiar contraseña', 'error' => $error));
    }

    // Solo se permite volver a pantallas conocidas
    private function _volver()
    {
        $volver = (string) $this->input->post_get('volver');
        return preg_match('#^(documentos|ajustes/ver/\d+)\z#', $volver) ? $volver : 'documentos';
    }

    private function _mostrar($vista, $data)
    {
        $this->load->view('layouts/header', $data);
        $this->load->view($vista, $data);
        $this->load->view('layouts/footer');
    }
}
