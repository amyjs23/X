<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Mensajes de error de la base de datos
$lang['db_invalid_connection_str']      = 'No se pudo leer la configuración de la base de datos a partir de la cadena de conexión.';
$lang['db_unable_to_connect']           = 'No se pudo conectar con el servidor de la base de datos. Revisa que MySQL esté encendido.';
$lang['db_unable_to_select']            = 'No se pudo abrir la base de datos: %s';
$lang['db_unable_to_create']            = 'No se pudo crear la base de datos: %s';
$lang['db_invalid_query']               = 'La consulta no es válida.';
$lang['db_must_set_table']              = 'Falta indicar la tabla de la consulta.';
$lang['db_must_use_set']                = 'Falta usar "set" para actualizar un registro.';
$lang['db_must_use_index']              = 'Falta indicar un índice para la actualización por lotes.';
$lang['db_batch_missing_index']         = 'A una o más filas de la actualización por lotes les falta el índice indicado.';
$lang['db_must_use_where']              = 'No se permite actualizar sin una condición "where".';
$lang['db_del_must_use_where']          = 'No se permite eliminar sin una condición "where" o "like".';
$lang['db_field_param_missing']         = 'Falta el nombre de la tabla para obtener sus campos.';
$lang['db_unsupported_function']        = 'Esta función no está disponible en la base de datos que se usa.';
$lang['db_transaction_failure']         = 'Falló la transacción y se deshicieron los cambios.';
$lang['db_unable_to_drop']              = 'No se pudo eliminar la base de datos indicada.';
$lang['db_unsupported_feature']         = 'La base de datos que se usa no admite esta característica.';
$lang['db_unsupported_compression']     = 'El servidor no admite el formato de compresión elegido.';
$lang['db_filepath_error']              = 'No se pudo escribir en la ruta indicada.';
$lang['db_invalid_cache_path']          = 'La carpeta de caché no es válida o no permite escritura.';
$lang['db_table_name_required']         = 'Falta el nombre de la tabla.';
$lang['db_column_name_required']        = 'Falta el nombre de la columna.';
$lang['db_column_definition_required']  = 'Falta la definición de la columna.';
$lang['db_unable_to_set_charset']       = 'No se pudo establecer el juego de caracteres de la conexión: %s';
$lang['db_error_heading']               = 'Ocurrió un error en la base de datos';
