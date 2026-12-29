<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Lee los commits del repositorio en GitHub (config/github.php) para el historial de cambios.
 * Guarda cada página en la caché de archivos unos minutos, y además una copia de respaldo
 * que se muestra si GitHub no responde.
 */
class Github {

    const POR_PAGINA = 50;

    protected $CI;
    protected $repo;
    protected $rama;
    protected $token;
    protected $minutos;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('github');
        $this->CI->load->driver('cache', array('adapter' => 'file'));

        $this->repo    = $this->CI->config->item('github_repo');
        $this->rama    = $this->CI->config->item('github_rama');
        $this->token   = $this->CI->config->item('github_token');
        $this->minutos = (int) $this->CI->config->item('github_cache_minutos');
    }

    public function repo() { return $this->repo; }
    public function rama() { return $this->rama; }

    /**
     * Una página de commits, del más reciente al más antiguo.
     * Devuelve array('commits' => [...], 'hay_mas' => bool, 'aviso' => string|NULL, 'error' => string|NULL)
     */
    public function commits($pagina = 1)
    {
        $pagina = max(1, (int) $pagina);
        $clave  = 'github_commits_' . md5($this->repo . '|' . $this->rama) . '_' . $pagina;

        $guardado = $this->CI->cache->get($clave);
        if ($guardado !== FALSE)
        {
            return $guardado + array('aviso' => NULL, 'error' => NULL);
        }

        $respuesta = $this->_pedir($pagina);
        if (isset($respuesta['error']))
        {
            $copia = $this->CI->cache->get($clave . '_copia');
            if ($copia !== FALSE)
            {
                return $copia + array('aviso' => 'No se pudo consultar GitHub (' . $respuesta['error'] . '). Se muestra la última copia guardada.', 'error' => NULL);
            }
            return array('commits' => array(), 'hay_mas' => FALSE, 'aviso' => NULL, 'error' => $respuesta['error']);
        }

        $datos = array(
            'commits' => $this->_limpiar($respuesta['datos']),
            'hay_mas' => count($respuesta['datos']) === self::POR_PAGINA,
        );
        $this->CI->cache->save($clave, $datos, max(1, $this->minutos) * 60);
        $this->CI->cache->save($clave . '_copia', $datos, 30 * 24 * 3600);

        return $datos + array('aviso' => NULL, 'error' => NULL);
    }

    // ---------- Internos ----------

    // array('datos' => [...]) o array('error' => 'mensaje')
    private function _pedir($pagina)
    {
        if (!function_exists('curl_init'))
        {
            return array('error' => 'la extensión curl de PHP no está activa');
        }

        $url = 'https://api.github.com/repos/' . $this->repo . '/commits?' . http_build_query(array(
            'sha' => $this->rama, 'per_page' => self::POR_PAGINA, 'page' => $pagina,
        ));
        $cabeceras = array(
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
            'User-Agent: historial-cambios',
        );
        if ($this->token) { $cabeceras[] = 'Authorization: Bearer ' . $this->token; }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_HTTPHEADER     => $cabeceras,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
        ));
        $cuerpo = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $falla  = curl_error($ch);
        curl_close($ch);

        if ($cuerpo === FALSE)
        {
            log_message('error', 'GitHub: ' . $falla);
            return array('error' => 'sin conexión con GitHub');
        }
        if ($codigo === 404) { return array('error' => 'no se encontró el repositorio o la rama; si es privado, falta el token'); }
        if ($codigo === 401) { return array('error' => 'el token de GitHub no es válido'); }
        if ($codigo === 403 || $codigo === 429) { return array('error' => 'GitHub limitó las consultas por un rato'); }
        if ($codigo === 409) { return array('datos' => array()); }   // repositorio vacío

        $datos = json_decode($cuerpo, TRUE);
        if ($codigo !== 200 || !is_array($datos))
        {
            log_message('error', 'GitHub respondió ' . $codigo . ': ' . substr($cuerpo, 0, 300));
            return array('error' => 'respuesta inesperada de GitHub (' . $codigo . ')');
        }
        return array('datos' => $datos);
    }

    // Solo lo que se muestra: sha, fecha local, título, líneas de detalle y enlace
    private function _limpiar($lista)
    {
        $commits = array();
        foreach ($lista as $c)
        {
            if (empty($c['commit']) || (isset($c['parents']) && count($c['parents']) > 1)) { continue; }   // sin merges

            $lineas = preg_split('/\R/', trim($c['commit']['message']));
            $titulo = array_shift($lineas);
            $detalle = array();
            foreach ($lineas as $l)
            {
                $l = trim($l);
                if ($l === '' || stripos($l, 'co-authored-by:') === 0) { continue; }
                $detalle[] = preg_replace('/^[-*•]\s*/u', '', $l);
            }

            $fecha = $c['commit']['author']['date'];
            $commits[] = array(
                'sha'     => substr($c['sha'], 0, 7),
                'fecha'   => date('Y-m-d H:i', strtotime($fecha)),
                'titulo'  => $titulo,
                'detalle' => $detalle,
                'url'     => $c['html_url'],
            );
        }
        return $commits;
    }
}
