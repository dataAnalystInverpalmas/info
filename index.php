<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.gc_maxlifetime', '10800');
    session_start();
}
require("funciones/conexion.php");
require_once('layouts/layout.php');
