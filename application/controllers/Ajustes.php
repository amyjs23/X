<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ajustes extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('ajustes_model', 'reuniones_model', 'departamentos_model'));
        $this->load->helper(array('url', 'form', 'ajustes', 'reuniones'));
        $this->load->library('form_validation');
    }

    // Pantalla principal
    public function index()
    {
        $data = array_merge($this->_datos_comunes(), $this->_datos_tareas());
        $data['title']       = 'Inteligencia Artificial';
        $data['grupos']      = $this->_resumir($data['grupos'], 8);
        $data['resumen_inicio'] = TRUE;
        $data['volver']      = 'ajustes';
        $data['resumen']     = $this->ajustes_model->get_resumen();
        $data['tipos']       = $this->reuniones_model->tipos();
        $data['semanas']     = $this->reuniones_model->get_semanas(date('Y-m-d'));
        $data['mas_adelante'] = $this->reuniones_model->contar_despues($data['semanas']);

        $this->_mostrar('ajustes/index', $data);
    }

    // Página solo con el formulario
    public function nuevo()
    {
        $data = $this->_datos_comunes();
        $data['title']  = 'Nuevo ajuste';
        $data['origen'] = 'nuevo';
        // Departamento preseleccionado cuando se llega desde la página de un departamento
        $data['preseleccion'] = (string) $this->input->get('departamento');

        $this->_mostrar('ajustes/nuevo', $data);
    }

    // Página solo con la lista de pendientes
    public function proximos()
    {
        $data = array_merge($this->_datos_comunes(), $this->_datos_tareas());
        $data['title']  = 'Ajustes';
        $data['volver'] = 'ajustes/proximos';

        $this->_mostrar('ajustes/proximos', $data);
    }

    // Página de detalle de un ajuste: información, notas e historial
    public function ver($id = 0)
    {
        $ajuste = $this->ajustes_model->get($id);
        if (!$ajuste)
        {
            show_404();
        }

        $data = $this->_datos_comunes();
        $data['title']      = ajuste_codigo($ajuste['id']) . ' · ' . $ajuste['titulo'];
        $data['ajuste']     = $ajuste;
        $data['codigo']     = ajuste_codigo($ajuste['id']);
        $data['depto']      = $this->departamentos_model->get_por_nombre($ajuste['departamento']);
        $data['volver']     = 'ajustes/ver/' . $ajuste['id'];
        $data['notas']      = $this->ajustes_model->get_notas($ajuste['id']);
        $data['historial']  = $this->ajustes_model->get_historial($ajuste['id']);
        $data['prioridades'] = ajuste_etiquetas('prioridades');

        // Los archivos del ajuste solo se consultan si entró una de las cuentas con acceso
        $this->load->library('sesion_privada');
        $data['con_acceso'] = (bool) $this->sesion_privada->usuario();
        if ($data['con_acceso'])
        {
            $this->load->model('documentos_model');
            $this->load->helper('documentos');
            $this->output->set_header('Cache-Control: no-store');
            $data['documentos'] = $this->documentos_model->get_lista($ajuste['id']);
        }

        $this->_mostrar('ajustes/ver', $data);
    }

    // Agrega una nota al ajuste
    public function nota($id = 0)
    {
        $ajuste = $this->ajustes_model->get($id);
        if (!$ajuste || $this->input->method() !== 'post')
        {
            show_404();
        }

        $this->form_validation->set_rules('autor', 'Autor', 'required|max_length[100]');
        $this->form_validation->set_rules('nota', 'Nota', 'required|max_length[5000]');

        if ($this->form_validation->run() === FALSE)
        {
            $this->ver($id);
            return;
        }

        $this->ajustes_model->agregar_nota($ajuste['id'], trim($this->input->post('autor')), trim($this->input->post('nota')));
        redirect('ajustes/ver/' . $ajuste['id'] . '#notas');
    }

    // Edita la información del ajuste (cada cambio queda en el historial)
    public function editar($id = 0)
    {
        $ajuste = $this->ajustes_model->get($id);
        if (!$ajuste || $this->input->method() !== 'post')
        {
            show_404();
        }

        $nombres = array_column($this->ajustes_model->get_departamentos(), 'nombre');

        $this->form_validation->set_rules('titulo', 'Título', 'required|max_length[160]');
        $this->form_validation->set_rules('departamento', 'Departamento', 'required|in_list[' . implode(',', $nombres) . ']');
        $this->form_validation->set_rules('prioridad', 'Prioridad', 'required|in_list[urgente,alta,media,baja]');
        $this->form_validation->set_rules('estado', 'Estado', 'required|in_list[pendiente,en_proceso,en_espera,completado]');
        $this->form_validation->set_rules('fecha_limite', 'Fecha límite', 'regex_match[/^\d{4}-\d{2}-\d{2}$/]');
        $this->form_validation->set_rules('solicitado_por', 'Solicitado por', 'max_length[100]');
        $this->form_validation->set_rules('modulo', 'Módulo', 'max_length[120]');
        $this->form_validation->set_rules('responsable', 'Responsable', 'max_length[80]');

        if ($this->form_validation->run() === FALSE)
        {
            $this->ver($id);
            return;
        }

        $cambios = array(
            'titulo'       => trim($this->input->post('titulo')),
            'departamento' => $this->input->post('departamento'),
            'prioridad'    => $this->input->post('prioridad'),
            'estado'       => $this->input->post('estado'),
        );
        foreach (array('solicitado_por', 'modulo', 'responsable', 'fecha_limite', 'descripcion') as $campo)
        {
            $valor = trim((string) $this->input->post($campo));
            $cambios[$campo] = ($valor === '') ? NULL : $valor;
        }

        $this->ajustes_model->actualizar($ajuste['id'], $cambios);
        redirect('ajustes/ver/' . $ajuste['id']);
    }

    // Guarda un ajuste nuevo
    public function crear()
    {
        $nombres = array_column($this->ajustes_model->get_departamentos(), 'nombre');

        $this->form_validation->set_rules('titulo', 'Título', 'required|max_length[160]');
        $this->form_validation->set_rules('departamento', 'Departamento', 'required|in_list[' . implode(',', $nombres) . ']');
        $this->form_validation->set_rules('prioridad', 'Prioridad', 'required|in_list[urgente,alta,media,baja]');
        $this->form_validation->set_rules('fecha_limite', 'Fecha límite', 'regex_match[/^\d{4}-\d{2}-\d{2}$/]');

        if ($this->form_validation->run() === FALSE)
        {
            $this->nuevo();
            return;
        }

        $this->ajustes_model->crear();
        redirect('ajustes/proximos');
    }

    // Cambia el estado de un ajuste (círculo de completar y desplegable de estado)
    public function estado()
    {
        $id     = (int) $this->input->post('id');
        $estado = $this->input->post('estado');
        $volver = $this->input->post('volver');

        $validos = array('pendiente', 'en_proceso', 'en_espera', 'completado');
        if ($id > 0 && in_array($estado, $validos, TRUE))
        {
            $this->ajustes_model->cambiar_estado($id, $estado);
        }

        // Solo se permite volver a pantallas conocidas (evita redirecciones arbitrarias)
        $permitido = in_array($volver, array('ajustes', 'ajustes/proximos'), TRUE)
                  || preg_match('#^ajustes/ver/\d+$#', (string) $volver);

        redirect($permitido ? $volver : 'ajustes');
    }

    // ---------- Ayudantes internos ----------

    private function _datos_comunes()
    {
        return array(
            'estados'       => ajuste_etiquetas('estados'),
            'departamentos' => $this->ajustes_model->get_departamentos(),
        );
    }

    private function _datos_tareas()
    {
        $abiertos = $this->ajustes_model->get_abiertos();

        return array(
            'abiertos'    => $abiertos,
            'por_prio'    => $this->_contar_prioridades($abiertos),
            'grupos'      => $this->_agrupar($abiertos),
            'completados' => $this->ajustes_model->get_completados(8),
        );
    }

    private function _contar_prioridades($abiertos)
    {
        $por_prio = array('urgente' => 0, 'alta' => 0, 'media' => 0, 'baja' => 0);
        foreach ($abiertos as $t)
        {
            $por_prio[$t['prioridad']]++;
        }
        return $por_prio;
    }

    // Reparte los pendientes en: vencidos, esta semana, más adelante y sin fecha
    private function _agrupar($abiertos)
    {
        $hoy = date('Y-m-d');
        $en7 = date('Y-m-d', strtotime('+7 days'));

        $grupos = array(
            'vencidos'  => array('titulo' => 'Vencidos',     'clase' => 'rojo', 'tareas' => array()),
            'semana'    => array('titulo' => 'Esta semana',  'clase' => 'azul', 'tareas' => array()),
            'despues'   => array('titulo' => 'Más adelante', 'clase' => '',     'tareas' => array()),
            'sin_fecha' => array('titulo' => 'Sin fecha',    'clase' => '',     'tareas' => array()),
        );

        foreach ($abiertos as $t)
        {
            if (empty($t['fecha_limite']))      { $k = 'sin_fecha'; }
            elseif ($t['fecha_limite'] < $hoy)  { $k = 'vencidos'; }
            elseif ($t['fecha_limite'] <= $en7) { $k = 'semana'; }
            else                                { $k = 'despues'; }

            $grupos[$k]['tareas'][] = $t;
        }
        return $grupos;
    }

    // Para Inicio: todos los urgentes y, hasta llegar a $limite, los que siguen en el orden de los grupos
    private function _resumir($grupos, $limite)
    {
        $cupo = $limite;
        foreach ($grupos as $g)
        {
            $cupo -= count(array_keys(array_column($g['tareas'], 'prioridad'), 'urgente', TRUE));
        }

        foreach ($grupos as $k => $g)
        {
            $elegidas = array();
            foreach ($g['tareas'] as $t)
            {
                if ($t['prioridad'] === 'urgente' || $cupo-- > 0) { $elegidas[] = $t; }
            }
            $grupos[$k]['tareas'] = $elegidas;
        }
        return $grupos;
    }

    private function _mostrar($vista, $data)
    {
        $this->load->view('layouts/header', $data);
        $this->load->view($vista, $data);
        $this->load->view('layouts/footer');
    }
}