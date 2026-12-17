<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Ventas;
use App\Clientes;

class TelegramBotController extends Controller
{
    public function webhook(Request $request)
    {
        $message = $request->input('message');
        if (!$message || !isset($message['text'])) {
            return response()->json(['ok' => true]);
        }

        $chatId = $message['chat']['id'];
        $texto  = trim($message['text']);

        // 1. Validar que el chat_id esté autorizado en tu sistema
        $autorizado = DB::table('users')
            ->where('telegram_chat_id', $chatId)
            ->first();

        if (!$autorizado) {
            $this->enviarMensaje($chatId, "⛔ Acceso no autorizado. Tu ID es: `{$chatId}`");
            return response()->json(['ok' => true]);
        }

        // 2. Interpretar comando
        $partes  = explode(' ', $texto, 2);
        $comando = strtolower($partes[0]);
        $param   = isset($partes[1]) ? trim($partes[1]) : '';

        switch ($comando) {
            case '/start':
            case '/ayuda':
                $respuesta = "📊 *Consultas disponibles:*\n\n"
                    . "• `/ventas` - Ventas del día\n"
                    . "• `/cxc` - Resumen de cuentas por cobrar\n"
                    . "• `/cliente nombre` - Saldo de un cliente\n"
                    . "• `/bancos` - Saldos de bancos/cajas";
                break;

            case '/ventas':
                $hoy = Carbon::now('America/Caracas')->toDateString();
                $res = Ventas::whereDate('fecha_hora', $hoy)
                    ->where('estado', '!=', 'Anulado') // ajusta según tu campo de estado
                    ->selectRaw('COUNT(*) as cant, COALESCE(SUM(total_venta), 0) as total_us, COALESCE(SUM(saldo), 0) as pendiente_us')
                    ->first();

                $respuesta = "💰 *Ventas de hoy ({$hoy}):*\n"
                    . "• Facturas: *{$res->cant}*\n"
                    . "• Total vendido: *$" . number_format($res->total_us, 2) . "*\n"
                    . "• Pendiente por cobrar: *$" . number_format($res->pendiente_us, 2) . "*";
                break;

            case '/cxc':
                $totalCxc = Ventas::where('saldo', '>', 0)
                    ->where('estado', '!=', 'Anulado')
                    ->sum('saldo');

                $respuesta = "📋 *Cuentas por cobrar:*\n"
                    . "• Saldo total pendiente: *$" . number_format($totalCxc, 2) . "*";
                break;

            case '/cliente':
                if ($param === '') {
                    $respuesta = "⚠️ Indica el nombre o cédula. Ej: `/cliente Juan`";
                    break;
                }
                $clientes = Clientes::where('nombre', 'LIKE', "%{$param}%")
                    ->orWhere('cedula', 'LIKE', "%{$param}%")
                    ->limit(5)
                    ->get();

                if ($clientes->isEmpty()) {
                    $respuesta = "🔍 No encontré clientes con *{$param}*.";
                } else {
                    $lineas = ["👤 *Resultados para \"{$param}\":*\n"];
                    foreach ($clientes as $cli) {
                        $deuda = Ventas::where('idcliente', $cli->id_cliente)
                            ->where('saldo', '>', 0)
                            ->where('estado', '!=', 'Anulado')
                            ->sum('saldo');
                        $lineas[] = "• *{$cli->nombre}* ({$cli->cedula}): Saldo *$" . number_format($deuda, 2) . "*";
                    }
                    $respuesta = implode("\n", $lineas);
                }
                break;

            case '/bancos':
                // Ajusta según cómo calculas el saldo actual en tu tabla bancos / mov_bancos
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
        return response()->json(['ok' => true]);
    }

    private function enviarMensaje($chatId, $texto)
    {
        $token = config('services.telegram.token'); // o env('TELEGRAM_BOT_TOKEN')
        Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id'    => $chatId,
            'text'       => $texto,
            'parse_mode' => 'Markdown',
        ]);
    }
}