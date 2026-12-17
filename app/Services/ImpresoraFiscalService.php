<?php

namespace App\Services;

use App\Models\Empresa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ImpresoraFiscalService
{
    public const MODO_DESACTIVADO = 'desactivado';
    public const MODO_SERVIDOR    = 'servidor_directo';
    public const MODO_NAVEGADOR   = 'navegador_local';

    public function prepararPayload(string $cmd, array $data = []): array
    {
        return [
            'cmd'  => $cmd,
            'data' => (object) $data,
        ];
    }

	public function resolverConfiguracion(?Empresa $empresa = null): array
	{
		$registro = DB::table('empresa')->where('idempresa', '=', '1')->first();

		$modo = $registro->modo_impresion_fiscal ?? self::MODO_SERVIDOR;
		$url  = $registro->url_impresora_fiscal ?? 'http://127.0.0.1:50384/';

		return [
			'habilitada' => ($modo !== self::MODO_DESACTIVADO),
			'modo'       => $modo,
			'url'        => $url,
		];
	}

    public function enviarComando(string $cmd, array $data = [], ?Empresa $empresa = null): array
    {
        $config  = $this->resolverConfiguracion($empresa);
        $modo    = $config['modo'];
        $url     = $config['url'];
        $payload = $this->prepararPayload($cmd, $data);

        if (! $config['habilitada'] || $modo === self::MODO_DESACTIVADO) {
            return [
                'ok'        => false,
                'transport' => 'none',
                'modo'      => $modo,
                'message'   => 'La impresión fiscal está desactivada.',
            ];
        }

        if ($modo === self::MODO_NAVEGADOR) {
            return [
                'ok'        => true,
                'transport' => 'browser',
                'modo'      => $modo,
                'url'       => $url,
                'payload'   => $payload,
            ];
        }

        return $this->enviarDesdeServidor($url, $payload, $modo);
    }

    protected function enviarDesdeServidor(string $url, array $payload, string $modo): array
    {
        try {
            $response = Http::timeout(15)
                ->asJson()
                ->post($url, $payload);

            if (! $response->successful()) {
                return [
                    'ok'         => false,
                    'transport'  => 'server',
                    'modo'       => $modo,
                    'error_code' => $response->status(),
                    'message'    => 'Error HTTP al comunicar con el servicio fiscal.',
                    'raw'        => $response->body(),
                ];
            }

            $json      = $response->json() ?? [];
            $success   = (bool) data_get($json, 'status.success', false);
            $errorCode = (int) data_get($json, 'status.error_code', -1);

            if (! $success || $errorCode !== 0) {
                return [
                    'ok'         => false,
                    'transport'  => 'server',
                    'modo'       => $modo,
                    'error_code' => $errorCode,
                    'message'    => 'La impresora fiscal reportó un error en el comando.',
                    'raw'        => $json,
                ];
            }

            return [
                'ok'         => true,
                'transport'  => 'server',
                'modo'       => $modo,
                'error_code' => 0,
                'data'       => data_get($json, 'data', []),
                'raw'        => $json,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'         => false,
                'transport'  => 'server',
                'modo'       => $modo,
                'error_code' => 'CONNECTION_ERROR',
                'message'    => $e->getMessage(),
                'raw'        => null,
            ];
        }
    }

    public function prepararPago(int $medioPagoId, $monto): array
    {
        return $this->prepararPayload('addPay', [
            'id'     => $medioPagoId,
            'amount' => $this->escalarMonto($monto),
        ]);
    }

    public function prepararTextoFiscal(string $texto, bool $center = false, bool $bold = false, bool $double = false): array
    {
        return $this->prepararPayload('addText', [
            'text'   => $texto,
            'center' => $center,
            'bold'   => $bold,
            'double' => $double,
        ]);
    }

    public function prepararQr(string $contenido, string $align = 'c', string $ecl = 'M', int $size = 4): array
    {
        $eclPermitidos   = ['L', 'M', 'Q', 'H'];
        $alignPermitidos = ['l', 'c', 'r'];

        $eclLimpio   = strtoupper(trim($ecl));
        $alignLimpio = strtolower(trim($align));
        $sizeLimpio  = max(1, min(10, $size));

        return $this->prepararPayload('printQR', [
            'align'   => in_array($alignLimpio, $alignPermitidos, true) ? $alignLimpio : 'c',
            'ecl'     => in_array($eclLimpio, $eclPermitidos, true) ? $eclLimpio : 'M',
            'size'    => $sizeLimpio,
            'content' => mb_substr(trim($contenido), 0, 255),
        ]);
    }

    public function prepararCodigoBarras(string $codigo, string $type = 'CODE128', string $label = 'bottom'): array
    {
        $tiposPermitidos  = ['UPC_A', 'UPC_E', 'EAN13', 'EAN8', 'CODE39', 'ITF', 'CODABAR', 'CODE128'];
        $labelsPermitidos = ['top', 'bottom', 'both', 'none'];

        $tipoLimpio  = strtoupper(trim($type));
        $labelLimpio = strtolower(trim($label));

        return $this->prepararPayload('printBar', [
            'code'  => trim($codigo),
            'type'  => in_array($tipoLimpio, $tiposPermitidos, true) ? $tipoLimpio : 'CODE128',
            'label' => in_array($labelLimpio, $labelsPermitidos, true) ? $labelLimpio : 'bottom',
        ]);
    }

    public function consultarPagos(?Empresa $empresa = null): array
    {
        return $this->enviarComando('queryPayments', [], $empresa);
    }

    public function consultarFormasPago(?Empresa $empresa = null): array
    {
        return $this->enviarComando('queryPMTS', [], $empresa);
    }

    public function escalarMonto($monto): int
    {
        if (is_string($monto)) {
            $monto = trim($monto);
            if (strpos($monto, ',') !== false) {
                $monto = str_replace('.', '', $monto);
                $monto = str_replace(',', '.', $monto);
            }
        }

        return (int) round(((float) $monto) * 100);
    }

    public function escalarCantidad($cantidad): int
    {
        if (is_string($cantidad)) {
            $cantidad = trim($cantidad);
            if (strpos($cantidad, ',') !== false) {
                $cantidad = str_replace('.', '', $cantidad);
                $cantidad = str_replace(',', '.', $cantidad);
            }
        }

        return (int) round(((float) $cantidad) * 1000);
    }

    public function mapearTaxIva($iva): string
    {
        $valor = (int) round((float) $iva);

        switch ($valor) {
            case 0:
                return '0'; // Exento
            case 8:
                return '2'; // Reducida 8,00 %
            case 16:
                return '3'; // General 16,00 %
            case 31:
                return '4'; // Adicional 31,00 %
            default:
                return '3';
        }
    }

    public function construirSecuenciaFactura(array $cliente, array $items, array $pagos, string $tipoCierre = 't'): array
    {
        $secuencia = [];

        $secuencia[] = $this->prepararPayload('openF', [
            'cli'     => mb_strtoupper(trim((string) ($cliente['nombre'] ?? ''))),
            'rif'     => strtoupper(trim((string) ($cliente['rif'] ?? ''))),
            'address' => mb_strtoupper(trim((string) ($cliente['direccion'] ?? ''))),
        ]);

        foreach ($items as $item) {
            $desc = mb_substr(mb_strtoupper(trim((string) ($item['desc'] ?? ''))), 0, 512);

            $secuencia[] = $this->prepararPayload('addItem', [
                'desc'     => $desc,
                'qty'      => $this->escalarCantidad($item['qty'] ?? 0),
                'price'    => $this->escalarMonto($item['price'] ?? 0),
                'tax_iva'  => (string) ($item['tax_iva'] ?? '3'),
                'incl_tax' => strtolower((string) ($item['incl_tax'] ?? 'n')) === 's' ? 's' : 'n',
            ]);
        }

        foreach ($pagos as $pago) {
            $secuencia[] = $this->prepararPago(
                (int) ($pago['id'] ?? 1),
                $pago['amount'] ?? 0
            );
        }

        $secuencia[] = $this->prepararPayload('closeF', [
            'type' => in_array($tipoCierre, ['t', 'p'], true) ? $tipoCierre : 't',
        ]);

        return $secuencia;
    }

    /**
     * Construye secuencia para Nota de Crédito ('nc') o Nota de Débito ('nd').
     */
    public function construirSecuenciaNota(
        string $tipoNota,
        array $cliente,
        array $documentoAfectado,
        array $items,
        array $pagos = [],
        string $tipoCierre = 't'
    ): array {
        $tipo = strtolower(trim($tipoNota));
        $cmdAbrir = $tipo === 'nd' ? 'openNd' : 'openNc';

        $secuencia = [];

        $secuencia[] = $this->prepararPayload($cmdAbrir, [
            'cli'     => mb_strtoupper(trim((string) ($cliente['nombre'] ?? ''))),
            'rif'     => strtoupper(trim((string) ($cliente['rif'] ?? ''))),
            'address' => mb_strtoupper(trim((string) ($cliente['direccion'] ?? ''))),
            'inv'     => trim((string) ($documentoAfectado['inv'] ?? '')),
            'serial'  => strtoupper(trim((string) ($documentoAfectado['serial'] ?? ''))),
            'date'    => substr(trim((string) ($documentoAfectado['date'] ?? '')), 0, 10),
            'time'    => substr(trim((string) ($documentoAfectado['time'] ?? '')), 0, 8),
        ]);

        foreach ($items as $item) {
            $desc = mb_substr(mb_strtoupper(trim((string) ($item['desc'] ?? ''))), 0, 512);

            $secuencia[] = $this->prepararPayload('addItem', [
                'desc'     => $desc,
                'qty'      => $this->escalarCantidad($item['qty'] ?? 0),
                'price'    => $this->escalarMonto($item['price'] ?? 0),
                'tax_iva'  => (string) ($item['tax_iva'] ?? '3'),
                'incl_tax' => strtolower((string) ($item['incl_tax'] ?? 'n')) === 's' ? 's' : 'n',
            ]);
        }

        foreach ($pagos as $pago) {
            $secuencia[] = $this->prepararPago(
                (int) ($pago['id'] ?? 1),
                $pago['amount'] ?? 0
            );
        }

        $secuencia[] = $this->prepararPayload('closeF', [
            'type' => in_array($tipoCierre, ['t', 'p'], true) ? $tipoCierre : 't',
        ]);

        return $secuencia;
    }

    public function ejecutarSecuenciaServidor(string $url, array $secuencia, string $modo, string $cmdCancelar = 'cancelF'): array
    {
        $resultados = [];
        $documentoAbierto = false;
        $cierreParcialEnviado = false;
        $comandosApertura = ['openF', 'openNc', 'openNd'];

        foreach ($secuencia as $indice => $payload) {
            $cmd = $payload['cmd'];
            $res = $this->enviarDesdeServidor($url, $payload, $modo);

            $resultados[] = [
                'paso'      => $indice + 1,
                'cmd'       => $cmd,
                'resultado' => $res,
            ];

            if (in_array($cmd, $comandosApertura, true) && $res['ok']) {
                $documentoAbierto = true;
            }

            if ($cmd === 'closeF' && $res['ok'] && (($payload['data']->type ?? 't') === 'p')) {
                $cierreParcialEnviado = true;
            }

            if (! $res['ok']) {
                $cancelacion = null;

                if ($documentoAbierto && ! $cierreParcialEnviado && $cmd !== 'closeF') {
                    $cancelacion = $this->enviarDesdeServidor($url, $this->prepararPayload($cmdCancelar), $modo);
                }

                return [
                    'ok'           => false,
                    'transport'    => 'server',
                    'modo'         => $modo,
                    'paso_fallido' => $indice + 1,
                    'cmd_fallido'  => $cmd,
                    'cancelada'    => $cancelacion['ok'] ?? false,
                    'message'      => $res['message'] ?? 'Falló un paso de la secuencia fiscal.',
                    'detalles'     => $resultados,
                ];
            }
        }

        $ultimo = end($resultados);
        $numeroFiscal = data_get($ultimo, 'resultado.data.numero');

        return [
            'ok'            => true,
            'transport'     => 'server',
            'modo'          => $modo,
            'numero_fiscal' => $numeroFiscal,
            'detalles'      => $resultados,
        ];
    }

    public function ejecutarSecuenciaFacturaServidor(string $url, array $secuencia, string $modo): array
    {
        return $this->ejecutarSecuenciaServidor($url, $secuencia, $modo, 'cancelF');
    }
	public function prepararDescuento(
        string $descripcion,
        $valor,
        string $tipo = 'a',
        string $taxIva = '3'
    ): array {
        $tipoLimpio = strtolower(trim($tipo)) === 'p' ? 'p' : 'a';

        return $this->prepararPayload('discount', [
            'desc'     => mb_substr(mb_strtoupper(trim($descripcion)), 0, 255),
            'value'    => $this->escalarMonto($valor),
            'type'     => $tipoLimpio,
            'tax_iva'  => (string) $taxIva,
        ]);
    }
	public function prepararTextoNoFiscal(string $texto, bool $center = false, bool $bold = false, bool $double = false): array
    {
        return $this->prepararPayload('addTextNf', [
            'text'   => $texto,
            'center' => $center,
            'bold'   => $bold,
            'double' => $double,
        ]);
    }

    public function construirSecuenciaNoFiscal(array $lineas, ?array $qr = null, ?array $codigoBarras = null): array
    {
        $secuencia = [
            $this->prepararPayload('openNf'),
        ];

        foreach ($lineas as $linea) {
            if (is_array($linea)) {
                $secuencia[] = $this->prepararTextoNoFiscal(
                    (string) ($linea['text'] ?? ''),
                    (bool) ($linea['center'] ?? false),
                    (bool) ($linea['bold'] ?? false),
                    (bool) ($linea['double'] ?? false)
                );
            } else {
                $secuencia[] = $this->prepararTextoNoFiscal((string) $linea);
            }
        }

        if ($codigoBarras && ! empty($codigoBarras['code'])) {
            $secuencia[] = $this->prepararCodigoBarras(
                (string) $codigoBarras['code'],
                (string) ($codigoBarras['type'] ?? 'CODE128'),
                (string) ($codigoBarras['label'] ?? 'bottom')
            );
        }

        if ($qr && ! empty($qr['content'])) {
            $secuencia[] = $this->prepararQr(
                (string) $qr['content'],
                (string) ($qr['align'] ?? 'c'),
                (string) ($qr['ecl'] ?? 'M'),
                (int) ($qr['size'] ?? 4)
            );
        }

        $secuencia[] = $this->prepararPayload('closeNf');

        return $secuencia;
    }

    public function reporteX(bool $queryOnly = false, ?Empresa $empresa = null): array
    {
        return $this->enviarComando('rptX', [
            'query_only' => $queryOnly,
        ], $empresa);
    }

    public function reporteZ(?Empresa $empresa = null): array
    {
        return $this->enviarComando('rptZ', [], $empresa);
    }

    public function reporteMemoriaFiscal(string $mode, $from, $to, string $type = 'print', ?Empresa $empresa = null): array
    {
        $modoLimpio = strtolower(trim($mode)) === 'number' ? 'number' : 'date';

        return $this->enviarComando('rptF', [
            'mode' => $modoLimpio,
            'from' => $modoLimpio === 'number' ? (int) $from : (string) $from,
            'to'   => $modoLimpio === 'number' ? (int) $to : (string) $to,
            'type' => trim($type),
        ], $empresa);
    }
}