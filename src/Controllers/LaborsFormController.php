<?php
namespace App\Controllers;

use App\Helpers\Database;

class LaborsFormController {

    public function index() {
        $conexion = Database::getConnection();

        $variedades = [];
        $resVar = $conexion->query(
            "SELECT DISTINCT variedad
             FROM program
             WHERE estado = 1 AND raiz = 0 AND variedad IS NOT NULL AND variedad <> ''
             ORDER BY variedad"
        );
        if ($resVar) {
            while ($row = $resVar->fetch_row()) {
                $variedades[] = $row[0];
            }
            $resVar->free();
        }

        $temporadas = [];
        $resTemp = $conexion->query(
            "SELECT DISTINCT temporada_obj
             FROM program
             WHERE estado = 1 AND raiz = 0 AND temporada_obj IS NOT NULL AND temporada_obj <> ''
             ORDER BY temporada_obj"
        );
        if ($resTemp) {
            while ($row = $resTemp->fetch_row()) {
                $temporadas[] = $row[0];
            }
            $resTemp->free();
        }

        require_once __DIR__ . '/../Views/LaborsForm/index.php';
    }
}
