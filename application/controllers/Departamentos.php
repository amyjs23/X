<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Departamentos extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('departamentos_model');
        $this->load->helper(array('url', 'form', 'ajustes'));
    }

    // Todos los departamentos, con buscador
    public function index()
    {
        $this->_mostrar('departamentos/index', array(
            'title'         => 'Departamentos',
            'departamentos' => $this->departamentos_model->get_todos_con_conteo(),
        ));
    }

    // Página de un departamento: módulos, ajustes y actividad
    public function ver($id = 0)
    {
        $depto = $this->_depto_o_404($id);

        $data = $this->_datos_base($depto);
        $data['title']     = $depto['nombre'];
        $data['resumen']   = $this->departamentos_model->get_resumen($depto['nombre']);
        $data['modulos']   = $this->departamentos_model->get_modulos($depto['nombre']);
        $data['ajustes']   = $this->departamentos_model->get_ajustes($depto['nombre']);
        $data['actividad'] = $this->departamentos_model->get_actividad($depto['nombre']);

        $this->load->model('documentos_model');
        $this->load->helper('documentos');
        $data['documentos'] = $this->documentos_model->get_de_departamento($depto['nombre']);

        $this->_mostrar('departamentos/ver', $data);
    }

    // Página de un módulo dentro de un departamento: departamentos/modulo/{id}?m=Nombre
    // (m vacío = ajustes sin módulo asignado)
    public function modulo($id = 0)
    {
        $depto  = $this->_depto_o_404($id);
        $modulo = trim((string) $this->input->get('m'));

        $ajustes = $this->departamentos_model->get_ajustes($depto['nombre'], $modulo);
        if (empty($ajustes))
        {
            show_404();
        }

        $data = $this->_datos_base($depto);
        $data['modulo']        = $modulo;
        $data['modulo_nombre'] = ($modulo === '') ? 'Sin módulo' : $modulo;
        $data['title']         = $data['modulo_nombre'] . ' · ' . $depto['nombre'];
        $data['resumen']       = $this->departamentos_model->get_resumen($depto['nombre'], $modulo);
        $data['ajustes']       = $ajustes;
        $data['actividad']     = $this->departamentos_model->get_actividad($depto['nombre'], $modulo);

        $this->_mostrar('departamentos/modulo', $data);
    }

    // ---------- Ayudantes internos ----------

    private function _depto_o_404($id)
    {
        $depto = $this->departamentos_model->get($id);
        if (!$depto)
        {
            show_404();
        }
        return $depto;
    }

    private function _datos_base($depto)
    {
        return array(
            'depto'       => $depto,
            'color'       => depto_color($depto['nombre']),
            'estados'     => ajuste_etiquetas('estados'),
            'prioridades' => ajuste_etiquetas('prioridades'),
        );
    }

    private function _mostrar($vista, $data)
    {
        $this->load->view('layouts/header', $data);
        $this->load->view($vista, $data);
        $this->load->view('layouts/footer');
    }
}
