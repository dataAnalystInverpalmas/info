<?php
include_once('funciones/conexion.php');
$c = new \App\Controllers\PowerBIController();
$c->show('Plano de siembras', 'https://app.powerbi.com/view?r=eyJrIjoiZjA3NjZjODItZGFlZi00OWM2LTkzN2MtM2NlYWFkM2E2NjFkIiwidCI6IjFmZTU2MjBkLWEwYTktNDU0Yy1iZTdhLTViOWY1MDA4OTQ0NCJ9');
