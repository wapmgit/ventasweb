<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TelegramBotService
{
    public function procesarMensaje(array $message): void
    {
        if (!isset($message['text'], $message['chat']['id'])) {
            return;
        }

        $chatId = $message['chat']['id'];
        $texto  = trim($message['text']);

        // 1. Validar autorización (puedes mover esto luego a tu tabla users)
        $autorizados = [1542131820];
        if (!in_array($chatId, $autorizados)) {
            $this->enviarMensaje($chatId, "⛔ Usuario no autorizado. ID: `{$chatId}`");
            return;
        }

        // 2. Separar comando y parámetro
        $partes  = explode(' ', $texto, 2);
        $comando = strtolower($partes[0]);
        $param   = isset($partes[1]) ? trim($partes[1]) : '';

        switch ($comando) {
            case '/start':
            case '/ayuda':
                $respuesta = "📊 *SysVent@s - Consultas rápidas*\n\n"
                    . "• `/ventas` - Ventas de hoy\n"
                    . "• `/cxc` - Cuentas por cobrar\n"
                    . "• `/cliente nombre` - Saldo de un cliente\n"
                    . "• `/bancos` - Saldos en bancos/cajas";
                break;

            case '/ventas':
                // Ajusta nombres de tabla/columnas según tu BD real
                $hoy = Carbon::now('America/Caracas')->toDateString();
                $res = DB::table('venta')
                    ->whereDate('fecha_emi', $hoy)
                    ->where('devolu', '=', 0)
                    ->selectRaw('COUNT(*) as cant, COALESCE(SUM(total_venta), 0) as total, COALESCE(SUM(saldo), 0) as pendiente')
                    ->first();

                $respuesta = "💰 *Ventas de hoy ({$hoy}):*\n"
                    . "• Facturas: *{$res->cant}*\n"
                    . "• Total vendido: *$" . number_format($res->total, 2) . "*\n"
                    . "• Pendiente por cobrar: *$" . number_format($res->pendiente, 2) . "*";
                break;

            case '/cxc':
                $total = DB::table('venta')
                    ->where('saldo', '>', 0)
                       ->where('devolu', '=', 0)
                    ->sum('saldo');

                $respuesta = "📋 *Cuentas por cobrar:*\n"
                    . "• Total pendiente: *$" . number_format($total, 2) . "*";
                break;

            case '/cliente':
                if ($param === '') {
                    $respuesta = "⚠️ Escribe un nombre o cédula. Ejemplo: `/cliente Perez`";
                    break;
                }
                $clientes = DB::table('clientes')
                    ->where('nombre', 'LIKE', "%{$param}%")
                    ->orWhere('cedula', 'LIKE', "%{$param}%")
                    ->limit(5)
                    ->get();

                if ($clientes->isEmpty()) {
                    $respuesta = "🔍 No encontré clientes con *{$param}*.";
                } else {
                    $lineas = ["👤 *Resultados para \"{$param}\":*\n"];
                    foreach ($clientes as $cli) {
                        $deuda = DB::table('venta')
                            ->where('idcliente', $cli->id_cliente)
                            ->where('saldo', '>', 0)
                               ->where('devolu', '=', 0)
                            ->sum('saldo');
                        $lineas[] = "• *{$cli->nombre}* ({$cli->cedula}): Saldo *$" . number_format($deuda, 2) . "*";
                    }
                    $respuesta = implode("\n", $lineas);
                }
                break;

            case '/bancos':
                $bancos = DB::table('bancos')->get();
                $lineas = ["🏦 *Saldos en Bancos:*\n"];
                foreach ($bancos as $b) {
                    $lineas[] = "• *{$b->nombre}*: " . number_format($b->saldo ?? 0, 2);
                }
                $respuesta = implode("\n", $lineas);
                break;

            default:
                $respuesta = "No reconozco ese comando. Escribe `/ayuda` para ver las opciones.";
                break;
        }

        $this->enviarMensaje($chatId, $respuesta);
    }

    public function enviarMensaje($chatId, string $texto): void
    {
        $token = config('services.telegram.token');
        Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id'    => $chatId,
            'text'       => $texto,
            'parse_mode' => 'Markdown',
        ]);
    }
}