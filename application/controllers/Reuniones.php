<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reuniones extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('reuniones_model', 'ajustes_model'));
        $this->load->helper(array('url', 'form'));
        $this->load->library('form_validation');
    }

    // Calendario del año + próximas reuniones
    public function index()
    {
        $anio = (int) $this->input->get('anio');
        if ($anio < 2000 || $anio > 2100)
        {
            $anio = (int) date('Y');
        }

        $data['title']      = 'Reuniones';
        $data['anio']       = $anio;
        $data['tipos']      = $this->reuniones_model->tipos();
        $data['calendario'] = $this->reuniones_model->get_calendario($anio);
        $data['proximas']   = $this->reuniones_model->get_proximas(10);

        $this->_mostrar('reuniones/index', $data);
    }

    // Formulario para programar una reunión
    public function nueva()
    {
        $data['title']         = 'Nueva reunión';
        $data['tipos']         = $this->reuniones_model->tipos();
        $data['departamentos'] = $this->ajustes_model->get_departamentos();

        $this->_mostrar('reuniones/nueva', $data);
    }

    // Guarda la reunión
    public function crear()
    {
        $tipos   = implode(',', array_keys($this->reuniones_model->tipos()));
        $nombres = array_column($this->ajustes_model->get_departamentos(), 'nombre');

        $this->form_validation->set_rules('titulo', 'Título', 'required|max_length[160]');
        $this->form_validation->set_rules('tipo', 'Tipo', 'required|in_list[' . $tipos . ']');
        $this->form_validation->set_rules('departamento', 'Departamento', 'in_list[' . implode(',', $nombres) . ']');
        $this->form_validation->set_rules('fecha', 'Fecha', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
        $this->form_validation->set_rules('hora', 'Hora', 'regex_match[/^\d{2}:\d{2}$/]');
        $this->form_validation->set_rules('lugar', 'Lugar', 'max_length[120]');

        if ($this->form_validation->run() === FALSE)
        {
            $this->nueva();
            return;
        }

        $this->reuniones_model->crear();

        // Abre el calendario en el año de la reunión que se acaba de programar
        redirect('reuniones?anio=' . substr($this->input->post('fecha'), 0, 4));
    }

    private function _mostrar($vista, $data)
    {
        $this->load->view('layouts/header', $data);
        $this->load->view($vista, $data);
        $this->load->view('layouts/footer');
    }
}