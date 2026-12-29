<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| Historial de cambios (pestaña "Cambios"): commits del repositorio en GitHub.
|
| El token es opcional si el repositorio es público. Si es privado, crea
| application/config/github_token.php (no se sube a Git) con:
|     <?php $config['github_token'] = 'github_pat_...';
| Basta un token "fine-grained" de solo lectura, con el permiso Contents: Read de este repositorio.
*/
$config['github_repo']          = 'amyjs23/X';
$config['github_rama']          = 'main';
$config['github_cache_minutos'] = 10;
$config['github_token']         = '';

if (is_file(__DIR__ . '/github_token.php'))
{
    include __DIR__ . '/github_token.php';
}
