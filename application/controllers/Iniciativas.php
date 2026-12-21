<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Iniciativas (proyectos) del módulo, con su etapa y su avance.
 */
class Iniciativas extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('iniciativas_model', 'ajustes_model', 'reuniones_model'));
        $this->load->helper(array('url', 'form', 'ajustes', 'reuniones'));
        $this->load->library('form_validation');
    }

    // Todas las iniciativas, agrupadas por etapa
    public function index()
    {
        $grupos = array_fill_keys(array_keys(ajuste_etiquetas('etapas')), array());
        foreach ($this->iniciativas_model->get_lista() as $i)
        {
            $grupos[$i['etapa']][] = $i;
        }

        $this->_mostrar('iniciativas/index', array(
            'title'  => 'Iniciativas',
            'etapas' => ajuste_etiquetas('etapas'),
            'grupos' => array_filter($grupos),
        ));
    }

    public function ver($id = 0)
    {
        $i = $this->_iniciativa_o_404($id);

        $this->load->model('documentos_model');
        $this->load->helper('documentos');

        $this->_mostrar('iniciativas/ver', array(
            'title'       => $i['nombre'],
            'i'           => $i,
            'etapas'      => ajuste_etiquetas('etapas'),
            'estados'     => ajuste_etiquetas('estados'),
            'prioridades' => ajuste_etiquetas('prioridades'),
            'ajustes'     => $this->iniciativas_model->get_ajustes($i['id']),
            'reuniones'   => $this->reuniones_model->get_de_iniciativa($i['id']),
            'tipos'       => $this->reuniones_model->tipos(),
            'documentos'  => $this->documentos_model->get_de_iniciativa($i['id']),
        ));
    }

    public function nueva()
    {
        $this->_formulario('iniciativas/crear', array(
            'nombre' => '', 'departamento_id' => NULL, 'etapa' => 'idea',
            'responsable' => '', 'objetivo' => '', 'beneficio' => '',
        ));
    }

    // Con archivos adjuntos el formulario llega por AJAX: se responde el id y el navegador sube los archivos
    public function crear()
    {
        $ajax = $this->input->is_ajax_request();
        if (!$this->_validar())
        {
            if ($ajax)
            {
                return $this->_json(array('errores' => validation_errors('<div>', '</div>')), 400);
            }
            $this->nueva();
            return;
        }

        $id = $this->iniciativas_model->crear($this->_datos_post());
        if ($ajax)
        {
            return $this->_json(array('id' => (int) $id, 'url' => site_url('iniciativas/ver/' . $id)));
        }
        redirect('iniciativas/ver/' . $id);
    }

    // Muestra el formulario y, al enviarlo, guarda los cambios
    public function editar($id = 0)
    {
        $i = $this->_iniciativa_o_404($id);

        if ($this->input->method() === 'post' && $this->_validar())
        {
            $this->iniciativas_model->actualizar($i['id'], $this->_datos_post());
            redirect('iniciativas/ver/' . $i['id']);
        }
        $this->_formulario('iniciativas/editar/' . $i['id'], $i);
    }

    // Cambio rápido de etapa desde la página de la iniciativa
    public function etapa($id = 0)
    {
        $i     = $this->_iniciativa_post($id);
        $etapa = (string) $this->input->post('etapa');
        if (array_key_exists($etapa, ajuste_etiquetas('etapas')))
        {
            $this->iniciativas_model->actualizar($i['id'], array('etapa' => $etapa));
        }
        redirect('iniciativas/ver/' . $i['id']);
    }

    public function borrar($id = 0)
    {
        $i = $this->_iniciativa_post($id);
        $this->iniciativas_model->borrar($i['id']);
        redirect('iniciativas');
    }

    // ---------- Ayudantes internos ----------

    private function _iniciativa_o_404($id)
    {
        $i = $this->iniciativas_model->get($id);
        if (!$i)
        {
            show_404();
        }
        return $i;
    }

    private function _iniciativa_post($id)
    {
        if ($this->input->method() !== 'post')
        {
            show_404();
        }
        return $this->_iniciativa_o_404($id);
    }

    private function _validar()
    {
        $deptos = array_column($this->ajustes_model->get_departamentos(), 'id');

        $this->form_validation->set_rules('nombre', 'Nombre', 'trim|required|max_length[160]');
        $this->form_validation->set_rules('departamento_id', 'Departamento', 'in_list[' . implode(',', $deptos) . ']');
        $this->form_validation->set_rules('etapa', 'Etapa', 'required|in_list[' . implode(',', array_keys(ajuste_etiquetas('etapas'))) . ']');
        $this->form_validation->set_rules('responsable', 'Responsable', 'max_length[100]');
        $this->form_validation->set_rules('objetivo', 'Objetivo', 'max_length[3000]');
        $this->form_validation->set_rules('beneficio', 'Beneficio esperado', 'max_length[1000]');

        return $this->form_validation->run();
    }

    private function _datos_post()
    {
        $datos = array();
        foreach (array('nombre', 'departamento_id', 'etapa', 'responsable', 'objetivo', 'beneficio') as $campo)
        {
            $valor = trim((string) $this->input->post($campo));
            $datos[$campo] = ($valor === '') ? NULL : $valor;
        }
        return $datos;
    }

    private function _formulario($accion, $i)
    {
        $editando = isset($i['id']);
        $this->load->model('documentos_model');
        $this->load->helper('documentos');

        $this->_mostrar('iniciativas/_form', array(
            'title'         => $editando ? 'Editar iniciativa' : 'Nueva iniciativa',
            'editando'      => $editando,
            'accion'        => $accion,
            'i'             => $i,
            'etapas'        => ajuste_etiquetas('etapas'),
            'departamentos' => $this->ajustes_model->get_departamentos(),
            'personas'      => $this->reuniones_model->get_personas(),
        ));
    }

    private function _json($datos, $codigo = 200)
    {
        $this->output->set_status_header($codigo)
                     ->set_content_type('application/json')
                     ->set_output(json_encode($datos));
    }

    private function _mostrar($vista, $data)
    {
        $this->load->view('layouts/header', $data);
        $this->load->view($vista, $data);
        $this->load->view('layouts/footer');
    }
}
