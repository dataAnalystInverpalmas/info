<?php
namespace App\Controllers;

use App\Models\Application;
use App\Helpers\Database;
use Carbon\Carbon;

class ApplicationController {

    public function index() {
        $conexion = Database::getConnection();

        try {
            $di = Carbon::now();
            $de = Carbon::now();
            $dateIni = $di->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
            $dateEnd = $de->endOfWeek(Carbon::SUNDAY)->format('Y-m-d');
        } catch (\Throwable $e) {
            $dow = (int) date('N'); // 1 (lunes) a 7 (domingo)
            $dateIni = date('Y-m-d', strtotime('-' . ($dow - 1) . ' days'));
            $dateEnd = date('Y-m-d', strtotime('+' . (7 - $dow) . ' days'));
        }

        $where = " WHERE p.producto in('CLAVEL','MINICLAVEL','CLAVEL STANDARD','CLAVEL MINIATURA') ";
        $tipo  = '';
        $finca = '';

        if (!empty($_POST['xtipo']))  $tipo  = $_POST['xtipo'];
        if (!empty($_POST['xfinca'])) $finca = $_POST['xfinca'];

        $expr = Application::fechaAplicacionExpr();

        if (isset($_POST['buscar'])) {
            $rawIni = !empty($_POST['dateIni']) ? $_POST['dateIni'] : $dateIni;
            $rawEnd = !empty($_POST['dateEnd']) ? $_POST['dateEnd'] : $rawIni;
            if ($rawIni > $rawEnd) {
                [$rawIni, $rawEnd] = [$rawEnd, $rawIni];
            }
            $dateIni = $rawIni;
            $dateEnd = $rawEnd;

            try {
                $weekIni = Carbon::parse($rawIni)->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
                $weekEnd = Carbon::parse($rawEnd)->endOfWeek(Carbon::SUNDAY)->format('Y-m-d');
            } catch (\Throwable $e) {
                $tsIni = strtotime($rawIni) ?: time();
                $tsEnd = strtotime($rawEnd) ?: time();
                $dowIni = (int) date('N', $tsIni);
                $dowEnd = (int) date('N', $tsEnd);
                $weekIni = date('Y-m-d', strtotime('-' . ($dowIni - 1) . ' days', $tsIni));
                $weekEnd = date('Y-m-d', strtotime('+' . (7 - $dowEnd) . ' days', $tsEnd));
            }

            $weekIniEsc = $conexion->real_escape_string($weekIni);
            $weekEndEsc = $conexion->real_escape_string($weekEnd);

            if ($tipo  !== '') $where .= " AND a.tipo='"  . $conexion->real_escape_string($tipo)  . "' ";
            if ($finca !== '') $where .= " AND a.finca='" . $conexion->real_escape_string($finca) . "' ";
            $where .= " AND $expr between '$weekIniEsc' AND '$weekEndEsc' ";
        } else {
            $finca = 'INVERPALMAS';
            $tipo  = 'GIBERELINA';
            $where .= " AND a.finca='INVERPALMAS' AND a.tipo='GIBERELINA' AND $expr between '$dateIni' AND '$dateEnd' ";
        }

        $rows             = Application::getMain($where);
        $supplies         = Application::getSupplies($where);
        $materialsByBlock = Application::getMaterialsByBlock($where);
        $tipos            = Application::getTipos();
        $fincas           = Application::getFincas();

        extract([
            'rows'             => $rows,
            'supplies'         => $supplies,
            'materialsByBlock' => $materialsByBlock,
            'tipos'            => $tipos,
            'fincas'           => $fincas,
            'dateIni'          => $dateIni,
            'dateEnd'          => $dateEnd,
            'tipo'             => $tipo,
            'finca'            => $finca,
        ]);

        require_once __DIR__ . '/../Views/Applications/index.php';
    }
}
