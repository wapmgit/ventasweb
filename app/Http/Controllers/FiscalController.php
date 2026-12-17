<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Services\ImpresoraFiscalService;

class FiscalController extends Controller
{
public function probarImpresora()
{
    $baseUrl = 'http://127.0.0.1:7480';
    $rutas = [
        '/',
        '/status',
        '/estado',
        '/info',
        '/printer',
        '/fiscal',
        '/2VR0000001',
    ];

    $resultados = [];

    foreach ($rutas as $ruta) {
        try {
            $res = Http::timeout(5)->post($baseUrl . $ruta);
            $resultados[$ruta] = [
                'status' => $res->status(),
                'body'   => $res->json() ?? $res->body(),
            ];
        } catch (\Throwable $e) {
            $resultados[$ruta] = [
                'error' => $e->getMessage(),
            ];
        }
    }

    return response()->json($resultados);
}

	public function consultarSerial(ImpresoraFiscalService $fiscalService)
    {
        $resultado = $fiscalService->enviarComando('querySerial');

        return response()->json($resultado, $resultado['ok'] ? 200 : 422);
    
	}
		public function consultarStatus(ImpresoraFiscalService $fiscalService)
    {
       $resultado = $fiscalService->enviarComando('queryStatus', [
        'query' => 'doc_counters',
    ]);
        return response()->json($resultado, $resultado['ok'] ? 200 : 422);
    
	}
	
public function probarFactura(ImpresoraFiscalService $fiscalService)
{
   $secuencia = $fiscalService->construirSecuenciaFactura(
    [
        'nombre'    => 'CLIENTE DE PRUEBA',
        'rif'       => 'V-12345678-9',
        'direccion' => 'SANTA CRUZ DE MORA MERIDA',
    ],
    [
        [
            'desc'     => 'CAFE MOLIDO PRUEBA',
            'qty'      => 1,
            'price'    => 15.60,
            'tax_iva'  => '0',
            'incl_tax' => 'n',
        ],
    ],
    [
        [
            'id'     => 1,
            'amount' => 15.60,
        ],
    ],
    't'
);

$config = $fiscalService->resolverConfiguracion();
$res = $fiscalService->ejecutarSecuenciaFacturaServidor(
    $config['url'],
    $secuencia,
    $config['modo']
);

\Illuminate\Support\Facades\Log::info('Prueba factura fiscal', ['res' => $res]);
}
}
