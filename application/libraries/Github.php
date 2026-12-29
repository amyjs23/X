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
    // $autor: usuario de GitHub para ver solo sus cambios (NULL = todos)
    public function commits($pagina = 1, $autor = NULL)
    {
        $params = array('sha' => $this->rama, 'per_page' => self::POR_PAGINA, 'page' => max(1, (int) $pagina));
        if ($autor) { $params['author'] = $autor; }

        $r = $this->_consultar('commits', $params, function ($datos) {
            return array(
                'commits' => $this->_limpiar($datos),
                'hay_mas' => count($datos) === self::POR_PAGINA,
            );
        });
        return $r + array('commits' => array(), 'hay_mas' => FALSE);
    }

    /**
     * Quienes han hecho cambios en el repositorio, de más a menos commits:
     * array de array('usuario', 'avatar', 'total'). Si falla, un array vacío (el filtro no se muestra).
     */
    public function personas()
    {
        $r = $this->_consultar('contributors', array('per_page' => 100), function ($datos) {
            $personas = array();
            foreach ($datos as $p)
            {
                if (empty($p['login']) || (isset($p['type']) && $p['type'] === 'Bot')) { continue; }
                $personas[] = array('usuario' => $p['login'], 'avatar' => $p['avatar_url'], 'total' => (int) $p['contributions']);
            }
            return array('personas' => $personas);
        });
        return isset($r['personas']) ? $r['personas'] : array();
    }

    // ---------- Internos ----------

    // Pide /repos/{repo}/{ruta} pasando por la caché; $transformar convierte la respuesta en lo que se guarda.
    // Devuelve lo guardado + 'aviso' y 'error'.
    private function _consultar($ruta, $params, $transformar)
    {
        // El "v2" cambia cuando cambia lo que se guarda, para no mostrar copias con el formato anterior
        $clave = 'github_v3_' . $ruta . '_' . md5($this->repo . '|' . json_encode($params));

        $guardado = $this->CI->cache->get($clave);
        if ($guardado !== FALSE)
        {
            return $guardado + array('aviso' => NULL, 'error' => NULL);
        }

        $respuesta = $this->_pedir($ruta, $params);
        if (isset($respuesta['error']))
        {
            $copia = $this->CI->cache->get($clave . '_copia');
            if ($copia !== FALSE)
            {
                return $copia + array('aviso' => 'No se pudo consultar GitHub (' . $respuesta['error'] . '). Se muestra la última copia guardada.', 'error' => NULL);
            }
            return array('aviso' => NULL, 'error' => $respuesta['error']);
        }

        $datos = $transformar($respuesta['datos']);
        $this->CI->cache->save($clave, $datos, max(1, $this->minutos) * 60);
        $this->CI->cache->save($clave . '_copia', $datos, 30 * 24 * 3600);

        return $datos + array('aviso' => NULL, 'error' => NULL);
    }

    // array('datos' => [...]) o array('error' => 'mensaje')
    private function _pedir($ruta, $params)
    {
        if (!function_exists('curl_init'))
        {
            return array('error' => 'la extensión curl de PHP no está activa');
        }

        $url = 'https://api.github.com/repos/' . $this->repo . '/' . $ruta . '?' . http_build_query($params);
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
        if ($codigo === 409 || $codigo === 204) { return array('datos' => array()); }   // repositorio vacío

        $datos = json_decode($cuerpo, TRUE);
        if ($codigo !== 200 || !is_array($datos))
        {
            log_message('error', 'GitHub respondió ' . $codigo . ': ' . substr($cuerpo, 0, 300));
            return array('error' => 'respuesta inesperada de GitHub (' . $codigo . ')');
        }
        return array('datos' => $datos);
    }

    /**
     * Convierte el cuerpo del commit en puntos: array de array('texto', 'tipo' => 'punto'|'seccion').
     * Los mensajes se escriben partidos en líneas cortas, así que las líneas se juntan:
     * - Si el mensaje usa viñetas (-, * o •), cada viñeta es un punto y las líneas sin viñeta que
     *   le siguen son su continuación. Una línea suelta tras una línea en blanco, con viñetas
     *   debajo, es el título de una sección.
     * - Si es prosa, cada frase es un punto: una línea sigue a la anterior salvo que la frase
     *   haya terminado (. ! ?) y la línea empiece con mayúscula, número, ¿, ¡ o comillas.
     * Una línea en blanco siempre cierra el punto.
     */
    private function _puntos($lineas)
    {
        $vineta = '/^[-*•]\s+/u';
        $lineas = array_values(array_filter(array_map('trim', $lineas), function ($l) {
            return stripos($l, 'co-authored-by:') !== 0;
        }));
        $con_vinetas = (bool) preg_grep($vineta, $lineas);

        $puntos  = array();
        $abierto = FALSE;   // si la línea siguiente puede continuar el último punto
        foreach ($lineas as $i => $l)
        {
            if ($l === '') { $abierto = FALSE; continue; }

            $es_vineta = (bool) preg_match($vineta, $l);
            $texto     = preg_replace($vineta, '', $l);

            if ($es_vineta)
            {
                $puntos[] = array('texto' => $texto, 'tipo' => 'punto');
            }
            elseif ($abierto && $con_vinetas)
            {
                $puntos[count($puntos) - 1]['texto'] .= ' ' . $texto;
            }
            elseif ($abierto && !(preg_match('/[.!?]$/u', $puntos[count($puntos) - 1]['texto'])
                                  && preg_match('/^[\p{Lu}\d¿¡"“]/u', $texto)))
            {
                $puntos[count($puntos) - 1]['texto'] .= ' ' . $texto;
            }
            else
            {
                $siguiente = isset($lineas[$i + 1]) ? $lineas[$i + 1] : '';
                $seccion   = !$abierto && $con_vinetas && preg_match($vineta, $siguiente);
                $puntos[]  = array('texto' => $texto, 'tipo' => $seccion ? 'seccion' : 'punto');
                if ($seccion) { continue; }   // el título no se continúa
            }
            $abierto = TRUE;
        }
        return $puntos;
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
            $detalle = $this->_puntos($lineas);

            $fecha = $c['commit']['author']['date'];
            $commits[] = array(
                'sha'     => substr($c['sha'], 0, 7),
                'fecha'   => date('Y-m-d H:i', strtotime($fecha)),
                'titulo'  => $titulo,
                'detalle' => $detalle,
                'url'     => $c['html_url'],
                // Cuenta de GitHub de quien lo hizo; si su correo no está ligado a una cuenta, solo el nombre
                'usuario' => !empty($c['author']['login']) ? $c['author']['login'] : NULL,
                'autor'   => !empty($c['author']['login']) ? $c['author']['login'] : $c['commit']['author']['name'],
                'avatar'  => !empty($c['author']['avatar_url']) ? $c['author']['avatar_url'] : NULL,
            );
        }
        return $commits;
    }
}
