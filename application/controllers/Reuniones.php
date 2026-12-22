<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reuniones extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('reuniones_model', 'ajustes_model', 'iniciativas_model'));
        $this->load->helper(array('url', 'form', 'reuniones', 'ajustes'));
        $this->load->library('form_validation');
    }

    // Calendario de dos semanas + reuniones posteriores y anteriores: reuniones?semana=AAAA-MM-DD
    public function index()
    {
        $semana  = $this->_fecha_valida($this->input->get('semana')) ?: date('Y-m-d');
        $semanas = $this->reuniones_model->get_semanas($semana);

        $data['title']   = 'Reuniones';
        $data['tipos']   = $this->reuniones_model->tipos();
        $data['semanas'] = $semanas;
        $data['navegar'] = TRUE;
        $data['despues'] = $this->reuniones_model->get_despues($semanas[1]['domingo']);
        $data['antes']   = $this->reuniones_model->get_antes($semanas[0]['lunes']);

        $this->_mostrar('reuniones/index', $data);
    }

    // Página de una reunión: datos, temas, transcripción y asignaciones
    public function ver($id = 0)
    {
        $reunion = $this->_reunion_o_404($id);

        $data['title']        = $reunion['titulo'];
        $data['r']            = $reunion;
        $data['tipos']        = $this->reuniones_model->tipos();
        $data['asignaciones'] = $this->reuniones_model->get_asignaciones($reunion['id']);
        $data['personas']     = $this->_personas_conocidas($reunion);
        $data['estados']      = ajuste_etiquetas('estados');
        $data['iniciativa']   = $reunion['iniciativa_id'] ? $this->iniciativas_model->get($reunion['iniciativa_id']) : NULL;
        $data['deptos_id']    = array_column($this->ajustes_model->get_departamentos(), 'id', 'nombre');

        $this->_mostrar('reuniones/ver', $data);
    }

    // Formulario para programar una reunión (se puede preseleccionar ?fecha=AAAA-MM-DD y ?iniciativa=id)
    public function nueva()
    {
        $fecha = $this->_fecha_valida($this->input->get('fecha')) ?: date('Y-m-d');
        $iniciativa = $this->iniciativas_model->get($this->input->get('iniciativa'));

        $this->_formulario('reuniones/crear', array(
            'tipo' => '', 'titulo' => '', 'fecha' => $fecha,
            'departamento'  => $iniciativa ? $iniciativa['departamento'] : '',
            'iniciativa_id' => $iniciativa ? $iniciativa['id'] : NULL,
            'hora' => '',
            'modalidad' => '', 'lugar' => '', 'notas' => '', 'temas' => '', 'participantes' => array(),
        ));
    }

    public function crear()
    {
        if (!$this->_validar())
        {
            $this->nueva();
            return;
        }

        $id = $this->reuniones_model->crear($this->_participantes_post());
        redirect('reuniones/ver/' . $id);
    }

    public function editar($id = 0)
    {
        $reunion = $this->_reunion_o_404($id);

        if ($this->input->method() === 'post' && $this->_validar())
        {
            $this->reuniones_model->actualizar($reunion['id'], $this->_participantes_post());
            redirect('reuniones/ver/' . $reunion['id']);
        }

        $this->_formulario('reuniones/editar/' . $reunion['id'], $reunion);
    }

    // Elimina la reunión junto con sus personas, transcripción y asignaciones
    public function borrar($id = 0)
    {
        $reunion = $this->_reunion_post($id);
        $this->reuniones_model->borrar($reunion['id']);
        redirect('reuniones?semana=' . $reunion['fecha']);
    }

    // ---------- Contenido de la reunión ----------

    // Guarda los temas discutidos (uno por línea)
    public function temas($id = 0)
    {
        $reunion = $this->_reunion_post($id);
        $this->reuniones_model->guardar_campo($reunion['id'], 'temas', trim((string) $this->input->post('temas')));
        redirect('reuniones/ver/' . $reunion['id']);
    }

    // Guardado automático de la transcripción (JSON).
    // 'base' es la huella del texto sobre el que se estaba escribiendo: si no coincide, otra
    // ventana guardó antes y se rechaza para no borrar lo que ya estaba.
    public function transcripcion($id = 0)
    {
        $reunion = $this->_reunion_post($id);

        $texto  = str_replace(array("\r\n", "\r"), "\n", (string) $this->input->post('texto'));
        $actual = (string) $reunion['transcripcion'];

        if ($texto !== $actual && $this->input->post('base') !== md5($actual))
        {
            $this->_json(array('ok' => FALSE, 'error' => 'conflicto'), 409);
            return;
        }

        $ok = $this->reuniones_model->guardar_campo($reunion['id'], 'transcripcion', $texto);
        $this->_json(array('ok' => (bool) $ok, 'base' => md5($texto)), $ok ? 200 : 500);
    }

    // Guarda el idioma en que se transcribe la reunión (JSON)
    public function idioma($id = 0)
    {
        $reunion = $this->_reunion_post($id);
        $idioma  = $this->input->post('idioma');

        if (!in_array($idioma, array('es', 'en'), TRUE))
        {
            $this->_json(array('ok' => FALSE), 400);
            return;
        }

        $ok = $this->reuniones_model->guardar_campo($reunion['id'], 'idioma', $idioma);
        $this->_json(array('ok' => (bool) $ok), $ok ? 200 : 500);
    }

    // Propone asignaciones a partir de la transcripción guardada (JSON)
    public function sugerir($id = 0)
    {
        $reunion = $this->_reunion_post($id);
        $this->load->library('extractor_asignaciones');

        $propuestas = $this->extractor_asignaciones->extraer(
            (string) $reunion['transcripcion'], $this->_personas_conocidas($reunion), $reunion['fecha']
        );

        // Lo que ya se agregó a la lista no se vuelve a proponer
        $usadas = array_column($this->reuniones_model->get_asignaciones($reunion['id']), 'frase');
        $nuevas = array();
        foreach ($propuestas as $p)
        {
            if (!in_array($p['frase'], $usadas, TRUE)) { $nuevas[] = $p; }
        }

        $this->_json(array('ok' => TRUE, 'sugerencias' => $nuevas));
    }

    // Agrega una o varias asignaciones: item[n][incluir|descripcion|responsable|fecha|frase]
    public function asignaciones($id = 0)
    {
        $reunion = $this->_reunion_post($id);

        $filas = array();
        foreach ((array) $this->input->post('item') as $item)
        {
            $descripcion = $this->_texto($item, 'descripcion', 500);
            if (empty($item['incluir']) || $descripcion === NULL)
            {
                continue;
            }
            $filas[] = array(
                'reunion_id'   => $reunion['id'],
                'descripcion'  => $descripcion,
                'responsable'  => $this->_texto($item, 'responsable', 100),
                'fecha_limite' => $this->_fecha_valida($this->_texto($item, 'fecha', 10)),
                'frase'        => $this->_texto($item, 'frase', 500),
            );
        }
        $this->reuniones_model->agregar_asignaciones($filas);

        redirect('reuniones/ver/' . $reunion['id']);
    }

    // Marca una asignación como hecha o la reabre
    public function asignacion_estado($id = 0)
    {
        $a = $this->_asignacion_post($id);
        $this->reuniones_model->alternar_asignacion($a['id']);
        redirect('reuniones/ver/' . $a['reunion_id']);
    }

    public function asignacion_borrar($id = 0)
    {
        $a = $this->_asignacion_post($id);
        $this->reuniones_model->borrar_asignacion($a['id']);
        redirect('reuniones/ver/' . $a['reunion_id']);
    }

    // ---------- Ayudantes internos ----------

    private function _reunion_o_404($id)
    {
        $reunion = $this->reuniones_model->get($id);
        if (!$reunion)
        {
            show_404();
        }
        return $reunion;
    }

    private function _reunion_post($id)
    {
        if ($this->input->method() !== 'post')
        {
            show_404();
        }
        return $this->_reunion_o_404($id);
    }

    private function _asignacion_post($id)
    {
        $a = $this->reuniones_model->get_asignacion($id);
        if (!$a || $this->input->method() !== 'post')
        {
            show_404();
        }
        return $a;
    }

    private function _validar()
    {
        $tipos   = implode(',', array_keys($this->reuniones_model->tipos()));
        $nombres = array_column($this->ajustes_model->get_departamentos(), 'nombre');

        $this->form_validation->set_rules('titulo', 'Título', 'required|max_length[160]');
        $this->form_validation->set_rules('tipo', 'Tipo', 'required|in_list[' . $tipos . ']');
        $this->form_validation->set_rules('departamento', 'Departamento', 'in_list[' . implode(',', $nombres) . ']');
        $this->form_validation->set_rules('iniciativa_id', 'Iniciativa', $this->iniciativas_model->regla());
        $this->form_validation->set_rules('fecha', 'Fecha', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
        $this->form_validation->set_rules('hora', 'Hora', 'regex_match[/^\d{2}:\d{2}$/]');
        $this->form_validation->set_rules('modalidad', 'Método', 'required|in_list[presencial,online]');
        $this->form_validation->set_rules('lugar', 'Lugar o enlace', 'max_length[500]');
        $this->form_validation->set_rules('temas', 'Temas', 'max_length[5000]');

        return $this->form_validation->run();
    }

    // Personas del formulario: persona[] y persona_depto[] van en paralelo; las filas vacías se ignoran
    private function _participantes_post()
    {
        $nombres = $this->input->post('persona');
        $deptos  = $this->input->post('persona_depto');
        $validos = array_column($this->ajustes_model->get_departamentos(), 'nombre');

        $lista = array();
        foreach (is_array($nombres) ? array_keys($nombres) : array() as $i)
        {
            $nombre = $this->_texto($nombres, $i, 100);
            $depto  = $this->_texto($deptos, $i, 80);
            if ($nombre !== NULL)
            {
                $lista[] = array(
                    'nombre'       => $nombre,
                    'departamento' => in_array($depto, $validos, TRUE) ? $depto : NULL,
                );
            }
        }
        return $lista;
    }

    private function _formulario($accion, $reunion)
    {
        // Si hubo un error de validación se conservan las personas que ya se habían escrito
        if ($this->input->method() === 'post')
        {
            $reunion['participantes'] = $this->_participantes_post();
        }

        $data['editando']      = isset($reunion['id']);
        $data['title']         = $data['editando'] ? 'Editar reunión' : 'Nueva reunión';
        $data['accion']        = $accion;
        $data['r']             = $reunion;
        $data['tipos']         = $this->reuniones_model->tipos();
        $data['departamentos'] = $this->ajustes_model->get_departamentos();
        $data['iniciativas']   = $this->iniciativas_model->get_opciones();
        $data['personas']      = $this->reuniones_model->get_personas();

        $this->_mostrar('reuniones/nueva', $data);
    }

    // Los participantes van primero: tienen prioridad al reconocer nombres
    private function _personas_conocidas($reunion)
    {
        return array_values(array_unique(array_merge(
            array_column($reunion['participantes'], 'nombre'), $this->reuniones_model->get_personas()
        )));
    }

    // Texto recortado de un arreglo recibido por POST, o NULL si falta o está vacío
    private function _texto($arreglo, $clave, $max)
    {
        $valor = (is_array($arreglo) && isset($arreglo[$clave]) && is_string($arreglo[$clave])) ? trim($arreglo[$clave]) : '';
        return ($valor === '') ? NULL : mb_substr($valor, 0, $max);
    }

    private function _fecha_valida($fecha)
    {
        $ok = is_string($fecha) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m) && checkdate($m[2], $m[3], $m[1]);
        return $ok ? $fecha : NULL;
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
