<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Informe mensual para Dirección Ejecutiva: informes?mes=AAAA-MM
 * Solo muestra resultados; prioridades, fechas límite, notas y transcripciones son internas.
 */
class Informes extends CI_Controller {

    const DEPARTAMENTO_PROPIO = 'Inteligencia Artificial';

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('informes_model', 'iniciativas_model', 'ajustes_model', 'reuniones_model'));
        $this->load->helper(array('url', 'form', 'ajustes', 'reuniones'));
    }

    public function index()
    {
        $hoy   = date('Y-m-d');
        $mes   = $this->_mes_valido($this->input->get('mes'));
        $desde = $mes . '-01';
        $fin   = date('Y-m-t', strtotime($desde));

        $completados = $this->informes_model->get_completados($desde, $fin);
        $reuniones   = $this->reuniones_model->get_entre($desde, min($fin, $hoy));
        $iniciativas = $this->iniciativas_model->get_lista();

        $data = array(
            'title'        => 'Informe de ' . mes_largo($desde),
            'mes'          => $mes,
            'meses'        => $this->_meses($mes),
            'completados'  => $this->_por_departamento($completados),
            'en_curso'     => $this->_por_departamento($this->ajustes_model->get_abiertos()),
            'iniciativas'  => $iniciativas,
            'etapas'       => ajuste_etiquetas('etapas'),
            'reuniones'    => $reuniones,
            'proximas'     => $this->reuniones_model->get_despues($hoy, 10),
            'tipos'        => $this->reuniones_model->tipos(),
            'n_completados' => count($completados),
            'n_marcha'     => count(array_intersect(array_column($iniciativas, 'etapa'), array('analisis', 'desarrollo', 'piloto'))),
            'n_deptos'     => count($this->_atendidos($completados, $reuniones)),
        );

        $this->load->view('layouts/header', $data);
        $this->load->view('informes/index', $data);
        $this->load->view('layouts/footer');
    }

    // ---------- Ayudantes internos ----------

    // AAAA-MM; si falta, no es válido o es futuro, el mes actual
    private function _mes_valido($mes)
    {
        $ok = is_string($mes) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])\z/', $mes) && $mes <= date('Y-m');
        return $ok ? $mes : date('Y-m');
    }

    // Los últimos 12 meses y, si es más antiguo, el que se está viendo
    private function _meses($mes)
    {
        $meses = array();
        for ($n = 0; $n < 12; $n++)
        {
            $meses[] = date('Y-m', strtotime(date('Y-m-01') . ' -' . $n . ' months'));
        }
        if (!in_array($mes, $meses, TRUE)) { $meses[] = $mes; }
        return $meses;
    }

    private function _por_departamento($ajustes)
    {
        $grupos = array();
        foreach ($ajustes as $a)
        {
            $grupos[$a['departamento']][] = $a;
        }
        uksort($grupos, 'strcoll');
        return $grupos;
    }

    // Departamentos con ajustes completados o reuniones en el mes, sin contar el propio
    private function _atendidos($completados, $reuniones)
    {
        $deptos = array_column($completados, 'departamento');
        foreach ($reuniones as $r)
        {
            $deptos = array_merge($deptos, reunion_deptos($r));
        }
        return array_diff(array_unique($deptos), array(self::DEPARTAMENTO_PROPIO));
    }
}
