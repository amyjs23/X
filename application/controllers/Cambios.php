<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Historial de cambios de la plataforma: los commits de GitHub, agrupados por mes.
 * cambios?pagina=N para ver los anteriores.
 */
class Cambios extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->library('github');
        $this->load->helper(array('url', 'reuniones'));
    }

    public function index()
    {
        $pagina = max(1, (int) $this->input->get('pagina'));
        $r = $this->github->commits($pagina);

        $meses = array();
        foreach ($r['commits'] as $c)
        {
            $meses[mes_largo($c['fecha'])][] = $c;
        }

        $data = array(
            'title'   => 'Historial de cambios',
            'meses'   => $meses,
            'pagina'  => $pagina,
            'hay_mas' => $r['hay_mas'],
            'aviso'   => $r['aviso'],
            'error'   => $r['error'],
            'repo'    => $this->github->repo(),
            'rama'    => $this->github->rama(),
            'minutos' => (int) $this->config->item('github_cache_minutos'),
        );

        $this->load->view('layouts/header', $data);
        $this->load->view('cambios/index', $data);
        $this->load->view('layouts/footer');
    }
}
