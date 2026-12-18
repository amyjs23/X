<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Inicio de sesión para la parte privada (documentos). El resto del sistema sigue abierto.
 */
class Sesion_privada {

    const MAX_FALLOS      = 5;
    const MINUTOS_BLOQUEO = 5;

    private $ci;
    private $usuario = FALSE;   // FALSE = todavía no se ha consultado

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('session');
        $this->ci->load->database();
    }

    // Usuario conectado, o NULL. Se valida contra la base en cada página: si la cuenta se
    // elimina o cambia su contraseña, las sesiones que estaban abiertas dejan de servir.
    public function usuario()
    {
        if ($this->usuario === FALSE)
        {
            $s = $this->ci->session->userdata('privada');
            $u = $s ? $this->ci->db->get_where('usuarios', array('id' => (int) $s['id']))->row_array() : NULL;
            $this->usuario = ($u && hash_equals($this->_huella($u), $s['huella'])) ? $u : NULL;
        }
        return $this->usuario;
    }

    // Devuelve '' si entró, o el mensaje de error
    public function entrar($usuario, $clave)
    {
        $u = $this->ci->db->get_where('usuarios', array('usuario' => $usuario))->row_array();

        if ($u && $u['bloqueado_hasta'] && strtotime($u['bloqueado_hasta']) > time())
        {
            return 'Demasiados intentos. Espera ' . self::MINUTOS_BLOQUEO . ' minutos y vuelve a intentar.';
        }
        if (!$u || !password_verify($clave, $u['clave']))
        {
            if ($u) { $this->_registrar_fallo($u); }
            return 'El usuario o la contraseña no son correctos.';
        }

        $this->ci->db->where('id', $u['id'])->update('usuarios', array('fallos' => 0, 'bloqueado_hasta' => NULL));
        $this->_abrir($u);
        return '';
    }

    public function salir()
    {
        $this->ci->session->sess_destroy();
    }

    public function cambiar_clave($nueva)
    {
        $u = $this->usuario();
        $u['clave'] = password_hash($nueva, PASSWORD_DEFAULT);
        $this->ci->db->where('id', $u['id'])->update('usuarios', array('clave' => $u['clave']));
        $this->_abrir($u);
    }

    public function hay_usuarios()
    {
        return $this->ci->db->count_all('usuarios') > 0;
    }

    // Las cuentas se crean una sola vez y desde la propia computadora donde está el sistema
    public function puede_configurar()
    {
        return in_array($this->ci->input->server('REMOTE_ADDR'), array('127.0.0.1', '::1'), TRUE) && !$this->hay_usuarios();
    }

    // $cuentas: [ ['nombre', 'usuario', 'clave'], ... ]
    public function crear_cuentas($cuentas)
    {
        $this->ci->db->trans_start();
        foreach ($cuentas as $c)
        {
            $c['clave'] = password_hash($c['clave'], PASSWORD_DEFAULT);
            $this->ci->db->insert('usuarios', $c);
        }
        $this->ci->db->trans_complete();
        return $this->ci->db->trans_status();
    }

    private function _abrir($u)
    {
        $this->ci->session->sess_regenerate(TRUE);
        $this->ci->session->set_userdata('privada', array('id' => $u['id'], 'huella' => $this->_huella($u)));
        $this->usuario = $u;
    }

    private function _huella($u)
    {
        return hash('sha256', $u['clave']);
    }

    private function _registrar_fallo($u)
    {
        $fallos = $u['fallos'] + 1;
        $bloquear = ($fallos >= self::MAX_FALLOS);
        $this->ci->db->where('id', $u['id'])->update('usuarios', array(
            'fallos'          => $bloquear ? 0 : $fallos,
            'bloqueado_hasta' => $bloquear ? date('Y-m-d H:i:s', time() + self::MINUTOS_BLOQUEO * 60) : NULL,
        ));
    }
}
