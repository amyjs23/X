<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ajustes extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('ajustes_model', 'reuniones_model', 'departamentos_model', 'iniciativas_model'));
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
        $data['tipos']       = $this->reuniones_model->tipos();
        $data['semanas']     = $this->reuniones_model->get_semanas(date('Y-m-d'));
        $data['mas_adelante'] = $this->reuniones_model->contar_despues($data['semanas']);

        $iniciativas = $this->iniciativas_model->get_lista();
        $data['n_iniciativas'] = count($iniciativas);
        $data['iniciativas']   = array_slice($this->_en_marcha($iniciativas), 0, 4);
        $data['etapas']        = ajuste_etiquetas('etapas');

        $this->_mostrar('ajustes/index', $data);
    }

    // Página solo con el formulario. Puede llegar con datos ya puestos:
    // ?departamento=Nombre, ?iniciativa=id o ?asignacion=id (de una reunión)
    public function nuevo()
    {
        $data = $this->_datos_comunes();
        $data['title']  = 'Nuevo ajuste';
        $data['iniciativas'] = $this->iniciativas_model->get_opciones();
        $data['previo']      = array('titulo' => '', 'descripcion' => '', 'responsable' => '', 'fecha_limite' => '', 'iniciativa_id' => NULL,
                                     'departamento' => (string) $this->input->get('departamento'));
        $data['ocultos']     = array();
        $data['volver']      = 'ajustes/proximos';
        $data['reunion']     = NULL;

        $asignacion = $this->_asignacion();
        $iniciativa = $this->iniciativas_model->get($this->input->post_get('iniciativa'));
        if ($asignacion)
        {
            if ($asignacion['ajuste_id'])
            {
                redirect('ajustes/ver/' . $asignacion['ajuste_id']);
            }
            $reunion = $this->reuniones_model->get($asignacion['reunion_id']);
            $texto   = $asignacion['descripcion'];
            $largo   = mb_strlen($texto) > 160;
            $data['previo'] = array(
                'titulo'        => $largo ? mb_substr($texto, 0, 159) . '…' : $texto,
                'descripcion'   => $largo ? $texto : '',
                'responsable'   => mb_substr((string) $asignacion['responsable'], 0, 80),
                'fecha_limite'  => $asignacion['fecha_limite'],
                'departamento'  => (string) $reunion['departamento'],
                'iniciativa_id' => $reunion['iniciativa_id'],
            );
            $data['ocultos'] = array('asignacion' => $asignacion['id']);
            $data['volver']  = 'reuniones/ver/' . $reunion['id'];
            $data['reunion'] = $reunion;
        }
        elseif ($iniciativa)
        {
            $data['previo']['iniciativa_id'] = $iniciativa['id'];
            $data['previo']['departamento']  = (string) $iniciativa['departamento'];
            $data['ocultos'] = array('iniciativa' => $iniciativa['id']);
            $data['volver']  = 'iniciativas/ver/' . $iniciativa['id'];
        }

        $this->_mostrar('ajustes/nuevo', $data);
    }

    // Página solo con la lista de pendientes
    public function proximos()
    {
        $data = array_merge($this->_datos_comunes(), $this->_datos_tareas());
        $data['title']  = 'Ajustes';
        $data['volver'] = 'ajustes/proximos';
        $data['conteo'] = $this->ajustes_model->contar_por_estado();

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
        $data['iniciativas'] = $this->iniciativas_model->get_opciones();
        $data['origen']      = $this->reuniones_model->get_origen_ajuste($ajuste['id']);

        $this->load->model('documentos_model');
        $this->load->helper('documentos');
        $data['documentos'] = $this->documentos_model->get_lista($ajuste['id']);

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

        $this->form_validation->set_rules('autor', 'Quién escribe', 'required|max_length[100]');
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

        $this->form_validation->set_rules('iniciativa_id', 'Iniciativa', $this->iniciativas_model->regla());

        if ($this->form_validation->run() === FALSE)
        {
            $this->nuevo();
            return;
        }

        $asignacion = $this->_asignacion();
        $this->ajustes_model->crear($asignacion ? $asignacion['id'] : NULL);

        // Se vuelve a donde se empezó
        if ($asignacion)
        {
            redirect('reuniones/ver/' . $asignacion['reunion_id'] . '#asignaciones');
        }
        $iniciativa = $this->iniciativas_model->get($this->input->post('iniciativa'));
        redirect($iniciativa ? 'iniciativas/ver/' . $iniciativa['id'] . '#ajustes' : 'ajustes/proximos');
    }

    // Pone el ajuste en una iniciativa, o lo saca (vacío)
    public function iniciativa($id = 0)
    {
        $ajuste = $this->ajustes_model->get($id);
        if (!$ajuste || $this->input->method() !== 'post')
        {
            show_404();
        }

        $iniciativa = $this->iniciativas_model->get($this->input->post('iniciativa_id'));
        $this->iniciativas_model->vincular_ajuste($ajuste['id'], $iniciativa ? $iniciativa['id'] : NULL);
        redirect('ajustes/ver/' . $ajuste['id']);
    }

    // Cambia el estado de un ajuste (círculo de completar y desplegable de estado)
    public function estado()
    {
        $id     = (int) $this->input->post('id');
        $estado = $this->input->post('estado');
        $volver = $this->input->post('volver');

        $validos = array('pendiente', 'en_proceso', 'en_espera', 'completado');
        $ok = ($id > 0 && in_array($estado, $validos, TRUE)
               && $this->ajustes_model->cambiar_estado($id, $estado));

        // Solo se permite volver a pantallas conocidas (evita redirecciones arbitrarias)
        $permitido = in_array($volver, array('ajustes', 'ajustes/proximos'), TRUE)
                  || preg_match('#^ajustes/ver/\d+$#', (string) $volver);
        $volver = $permitido ? $volver : 'ajustes';

        // Cambio sin recargar la página. Desde la lista se devuelve la fila para su nuevo sitio
        // (completados recientes o su grupo de prioridad); desde el detalle, el historial y la fecha
        if ($this->input->is_ajax_request())
        {
            $respuesta = array('ok' => (bool) $ok);
            $ajuste = $ok ? $this->ajustes_model->get($id) : NULL;
            if ($ajuste && $this->input->post('detalle'))
            {
                $respuesta['actualizado'] = date('d/m/Y H:i', strtotime($ajuste['actualizado_en']));
                $respuesta['historial']   = $this->load->view('ajustes/_historial', array(
                    'historial' => $this->ajustes_model->get_historial($id),
                ), TRUE);
            }
            elseif ($ajuste)
            {
                $vista = ($ajuste['estado'] === 'completado') ? 'ajustes/_fila_hecha' : 'ajustes/_fila_abierta';
                $respuesta['prioridad'] = $ajuste['prioridad'];
                $respuesta['html'] = $this->load->view($vista, array(
                    't'       => $ajuste,
                    'estados' => ajuste_etiquetas('estados'),
                    'volver'  => $volver,
                ), TRUE);
            }

            $this->output
                ->set_status_header($ajuste ? 200 : 400)
                ->set_content_type('application/json')
                ->set_output(json_encode($respuesta));
            return;
        }

        redirect($volver);
    }

    // ---------- Ayudantes internos ----------

    // Asignación de reunión indicada en la dirección o en el formulario (NULL si no hay)
    private function _asignacion()
    {
        $id = $this->input->post_get('asignacion');
        if (!$id)
        {
            return NULL;
        }
        $asignacion = $this->reuniones_model->get_asignacion($id);
        if (!$asignacion)
        {
            show_404();
        }
        return $asignacion;
    }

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
            // "hechos" y no "completados": las vistas de iniciativas usan ese nombre para un número
            'hechos'      => $this->ajustes_model->get_completados(8),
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

    // Reparte los pendientes por prioridad, de urgente a baja
    private function _agrupar($abiertos)
    {
        $grupos = array();
        foreach (ajuste_etiquetas('prioridades') as $clave => $nombre)
        {
            $grupos[$clave] = array('titulo' => $nombre, 'clase' => ($clave === 'urgente') ? 'rojo' : '', 'tareas' => array());
        }

        foreach ($abiertos as $t)
        {
            $grupos[$t['prioridad']]['tareas'][] = $t;
        }
        return $grupos;
    }

    // Iniciativas que aún no están en uso, de la etapa más avanzada a la menos
    private function _en_marcha($iniciativas)
    {
        $por_etapa = array_fill_keys(array('piloto', 'desarrollo', 'analisis', 'idea'), array());
        foreach ($iniciativas as $i)
        {
            if (isset($por_etapa[$i['etapa']])) { $por_etapa[$i['etapa']][] = $i; }
        }
        return array_merge(...array_values($por_etapa));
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