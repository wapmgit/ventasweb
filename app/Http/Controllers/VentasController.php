<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use App\Models\Ventas;
use App\Models\Movnotas;
use App\Models\Monedas;
use App\Models\Notasadm;
use App\Models\Recibos;
use App\Models\MovBancos;
use App\Models\DetalleVentas;
use App\Models\Kardex;
use App\Models\Articulos;
use App\Models\Apartado;
use App\Models\Seriales;
use App\Models\Devolucion;
use App\Models\Devoludinero;
use App\Models\Detalledevolucion;
use App\Models\Formalibre;
use App\Models\Clientes;
use App\Models\Agrupados;
use App\clase\Errores;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use App\Services\ImpresoraFiscalService;
use DB;
use Auth;

class VentasController extends Controller
{
   public function __construct()
	{
		$this->middleware('auth');
	function truncar($numero, $digitos)
	{
    $truncar = 10**$digitos;
    return intval($numero * $truncar) / $truncar;
	}
	}
	 public function index(Request $request)
    {
        if ($request)
        {
			$rol=DB::table('roles')-> select('crearventa','anularventa')->where('iduser','=',$request->user()->id)->first();
			   $empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
            $query=trim($request->get('searchText'));
		$ventas = Ventas::select(
        'idventa', 
        'idcliente', // OJO: Es obligatorio incluir la llave foránea para que la relación 'cliente' funcione
        'fecha_hora', 
        'tipo_comprobante', 
        'serie_comprobante', 
        'num_comprobante', 
        'total_venta', 
        'devolu', 
        'saldo', 
        'user', 
        'estado'
    )
    ->with(['cliente' => function($q) {
        $q->select('id_cliente', 'nombre','diascredito as credito'); // Solo el ID y el nombre del cliente
    }])
    ->where(function($q) use ($query) {
        $q->where('idventa', 'LIKE', '%' . $query . '%')
          ->orWhereHas('cliente', function($q2) use ($query) {
              $q2->where('nombre', 'LIKE', '%' . $query . '%');
          });
    })
    ->orderBy('idventa', 'desc')
    ->paginate(50);

     return view ('ventas.venta.index',["rol"=>$rol,"ventas"=>$ventas,"searchText"=>$query,"empresa"=>$empresa]);
        }
    }
    public function create(Request $request){
		$rol=DB::table('roles')-> select('ajustasaventa','crearventa','aplidescuento','cambiarprecioventa','factsinexis','cargarapida','docFiscal')->where('iduser','=',$request->user()->id)->first();	
		 $empresa=DB::table('empresa')->join('sistema','sistema.idempresa','=','empresa.idempresa')->first();
		 if ($empresa->orderart==1){$order="nombre";}else{$order="idarticulo";}
		if ($rol->crearventa==1){
			 if($rol->factsinexis==0){ $exi='0';}else{$exi='-10000';} 
		$monedas=DB::table('monedas')->get();
		$vendedor=DB::table('vendedores')->where('activo','1')->get();
		$categoria=DB::table('categoriaclientes')->get();	
		$rutas=DB::table('rutas')->get();
       $subrutas=DB::table('subrutas')->get();
        $personas=DB::table('clientes')->join('vendedores','vendedores.id_vendedor','=','clientes.vendedor')
		->select('clientes.id_cliente','clientes.tipo_precio','clientes.tipo_cliente','clientes.nombre','clientes.cedula','vendedores.comision','vendedores.id_vendedor as nombrev','limitecre','diascredito')
		-> where('clientes.status','=','A')->groupby('clientes.id_cliente')->OrderBy('clientes.nombre','asc')->get();
         $contador=DB::table('venta')->select('idventa')->limit('1')->orderby('idventa','desc')->get();
      //dd($contador);
	  
		$q2=DB::table('articulos as art')
		->join('agrupados as pre','pre.idarticulo','=','art.idarticulo')
        -> select('art.nombre',DB::raw('CONCAT(IFNULL(art.'.$empresa->codart.',art.idarticulo)," ",art.nombre," ",pre.descripcion) as articulo'),'art.idarticulo',DB::raw('(art.stock/pre.cantidad) as stock'),DB::raw('(art.costo*pre.cantidad) as costo'),'pre.precio1 as precio_promedio','pre.precio2 as precio2','art.iva','art.serial','pre.fraccion','pre.precio2 as precio3','pre.id as usagrupo')
        -> where('art.estado','=','Activo')
        -> where ('art.stock','>',$exi) 
        -> where ('art.usagrupo','=','1')
        ->groupBy(
				'art.idarticulo', 
				'art.nombre', 
				'art.codigo', 
				'pre.descripcion', 
				'art.stock', 
				'pre.cantidad', 
				'art.costo', 
				'pre.precio1', 
				'art.iva', 
				'art.serial', 
				'art.fraccion', 
				'pre.id'
			);
	//
       $q3 =DB::table('articulos as art')
        -> select('art.nombre',DB::raw('CONCAT(IFNULL(art.'.$empresa->codart.',art.idarticulo)," ",art.nombre) as articulo'),'art.idarticulo',DB::raw('(art.stock-art.apartado) as stock'),'art.costo','art.precio1 as precio_promedio','art.precio2 as precio2','art.iva','art.serial','art.fraccion','art.precio3',DB::raw('(space(1)*0) as usagrupo'))
        -> where('art.estado','=','Activo')   
		-> where ('art.stock','>',$exi) 
        ->groupby('art.idarticulo');

		$articulos= $q2->union($q3)->orderBy($order, 'asc')->get();

		   $seriales =DB::table('seriales')->where('estatus','=',0)->get();
     if ($contador==""){$contador=0;}
	 	$cxc=0;
      return view("ventas.venta.create",["subrutas"=>$subrutas,"cxcc"=>$cxc,"categoria"=>$categoria,"rutas"=>$rutas,"seriales"=>$seriales,"rol"=>$rol,"personas"=>$personas,"articulos"=>$articulos,"monedas"=>$monedas,"contador"=>$contador,"empresa"=>$empresa,"vendedores"=>$vendedor]);
    } else { 
	return view("reportes.mensajes.noautorizado");
	}
	}	
    public function store(Request $request){

		$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		$cal_comi=$empresa->calc_comi;
		$user=Auth::user()->name;
		$mcomi=0;
	$rol=DB::table('roles')-> select('docFiscal')->where('iduser','=',$request->user()->id)->first();	
  DB::beginTransaction(); 
  try{
   $contador=DB::table('venta')->select('idventa')->limit('1')->orderby('idventa','desc')->first();
   if ($contador==NULL){$numero=0;}else{$numero=$contador->idventa;}

//registra la venta
    $venta=new Ventas;
	$idcliente=explode("_",$request->get('id_cliente'));
    $venta->idcliente=$idcliente[0];
    $venta->tipo_comprobante="FAC";
    $venta->serie_comprobante=$request->get('serie_comprobante');
    $venta->idvendedor=$request->get('nvendedor');
    $venta->num_comprobante=($numero+1);
    $venta->control=$request->get('control');
    $venta->tasa=$request->get('tc');
    $venta->total_venta=$request->get('total_venta');
    $venta->total_ventabs=$request->get('total_bs');
    //$venta->descuento=$request->get('mdsctoventa',0);
	$venta->descuento = $request->mdsctoventa ?? 0;
    $venta->base=$request->get('base_bs');
    $venta->base_us=$request->get('totalbase');
    $venta->total_iva=$request->get('iva_bs');
    $venta->iva_us=$request->get('total_iva');
    $venta->texe=$request->get('exe_bs');
    $venta->exe_us=$request->get('totalexe');
    $mytime=Carbon::now('America/Caracas');
    $venta->fecha_hora=$mytime->toDateTimeString();
	$venta->fecha_emi=$request->get('fecha_emi');
	$venta->lastrecargo=$request->get('fecha_emi');
    $venta->impuesto='16';
		if(($request->get('convertir')=="on")){
			$venta->flibre=1;
			}
	if(empty($request->get('tdeuda'))){   $venta->saldo=$request->get('total_venta');}
	else { $venta->saldo=$request->get('tdeuda');}
    if ($venta->saldo > 0){
    $venta->estado='Credito';} else { $venta->estado='Contado';}
    $venta->devolu='0';
    $venta->diascre=$request->get('credito');
    $venta->comision=$request->get('comision');
	$venta->montocomision=($request->get('total_venta')*($request->get('comision')/100));
	$venta->user=$user;
   $venta-> save();
   	$cli=Clientes::findOrFail($idcliente[0]);
		if(($request->get('convertir')=="on")){
			$pnro=DB::table('formalibre')
			->select(DB::raw('MAX(idforma) as pnum'))
			->first();				
			$fl=new Formalibre;
			$fl->idventa=$venta->idventa;
			$fl->nrocontrol=($pnro->pnum+1);
			$fl->save();
		}
    // inserta el recibo
          $idpago=$request->get('tidpago');
           $idbanco=$request->get('tidbanco');
		   $denomina=$request->get('denominacion');
           $tmonto=$request->get('tmonto');
           $tref=$request->get('tref');		 
           $contp=0;
		  if ($request->get('totala') > 0) {
    foreach ($idpago as $contp => $pago_id) {
        $recibo = new Recibos;
        $recibo->idventa = $venta->idventa;
        $recibo->tiporecibo = ($request->get('tdeuda') > 0) ? 'A' : 'P';
        $recibo->idpago = $pago_id;
        $recibo->idbanco = $idbanco[$contp];
        $recibo->recibido = $denomina[$contp];
        $recibo->monto = $tmonto[$contp];
		$recibo->tasap=$request->get('peso');
		$recibo->tasab=$request->get('tc');
        $recibo->referencia = $tref[$contp];
		$recibo->aux=$request->get('tdeuda');
        $recibo->fecha = $mytime;
		$recibo->fecharecibo=$mytime;
        $recibo->usuario = $user;
        $recibo->save();

        // Lógica de Movimiento Bancario
        $moneda = Monedas::find($pago_id);
        if ($moneda && $moneda->idbanco > 0) {
            $this->registrarMovimientoBancario($venta, $recibo, $moneda, $idcliente[0],$cli->nombre, $cli->cedula, $denomina[$contp],$idbanco[$contp]);
        }
    }
}
		    
        $idarticulo = $request -> get('idarticulo');
        $cantidad = $request -> get('cantidad');
        $descuento = $request -> get('descuento');
        $precio_venta = $request -> get('precio_venta');
        $precio = $request -> get('precio');
        $costoarticulo = $request -> get('costoarticulo');
        $usag = $request -> get('usag');

        $cont = 0;
            while($cont < count($idarticulo)){
				$articulo=Articulos::findOrFail($idarticulo[$cont]);
				$unidad=$articulo->unidad; $cntgrp=1;
			if($usag[$cont]>0){
				$opgrupo=Agrupados::findOrFail($usag[$cont]);
				$unidad=$opgrupo->descripcion;	
				$cntgrp=$opgrupo->cantidad;		
				}				
				if($articulo->comi){ $pcomiarti=$articulo->pcomision;
					$mcomiarti=(($cantidad[$cont]*$precio_venta[$cont])*($articulo->pcomision/100));
					$mcomi=$mcomi+$mcomiarti; }else{
					$pcomiarti=$request->get('comision');
					$mcomiarti=(($cantidad[$cont]*$precio_venta[$cont])*($request->get('comision')/100));
					$mcomi=$mcomi+$mcomiarti; }
					
            $detalle=new DetalleVentas();
            $detalle->idventa=$venta->idventa;
            $detalle->idarticulo=$idarticulo[$cont];
            $detalle->costoarticulo=$costoarticulo[$cont]*(($articulo->iva/100)+1);
            $detalle->iva=$articulo->iva;
            $detalle->precioriginal=$articulo->precio1;
            $detalle->cantidad=$cantidad[$cont];
            $detalle->unidad=$unidad;
            $detalle->cntgrp=$cntgrp;
            $detalle->precio=$precio[$cont];
            $detalle->descuento=$descuento[$cont];
            $detalle->precio_venta=$precio_venta[$cont];
            $detalle->pcomiarti=$pcomiarti;
            $detalle->mcomiarti=$mcomiarti;
			 $detalle->fecha_emi=$mytime->toDateTimeString();	
            $detalle->save();

		$kar=new Kardex;
		$kar->fecha=$mytime->toDateTimeString();
		$kar->documento="VENT-".$venta->idventa;
		$kar->idarticulo=$idarticulo[$cont];
		$kar->cantidad=$cantidad[$cont]*$cntgrp;
		$kar->costo=$costoarticulo[$cont];
		$kar->tipo=2; 
		$kar->user=$user;
		 $kar->save();  
                      //actualizo stock   
        $articulo->stock=$articulo->stock-($cantidad[$cont]*$cntgrp);
        $articulo->update();
			if ($request->has('pidserial') && is_array($request->get('pidserial'))) {
				$seriales_ids = $request->get('pidserial');

				foreach ($seriales_ids as $id_serial) {
				$ser = Seriales::find($id_serial);

				if ($ser) {
				$ser->idventa = $venta->idventa;
            
            // ¡OJO! Aquí debes asegurar que el serial se asocie al detalle correcto.
            // Si el serial pertenece al artículo que acabas de guardar:
				$ser->iddetalleventa = $detalle->iddetalle_venta; 
            
				$ser->estatus = 1; // 1 = Vendido / Activo
				$ser->update();
				}
				}
			}						
            $cont=$cont+1;
            }

	
        $cli->lastfact=$mytime->toDateTimeString();
        $cli->update();
			$actv=Ventas::findOrFail($venta->idventa);
			$actv->montocomision=$mcomi;	
			$actv->update();
	DB::commit();
}
catch(\Exception $e)
{
	$logsc=new Errores();
	$mensaje=$logsc->logs($e->getMessage(),$user);
    DB::rollback();
	return view("reportes.mensajes.msgerror",["mensaje"=>$mensaje]);
} 
//de los fiscal
// De lo fiscal
$fiscalService = app(\App\Services\ImpresoraFiscalService::class);
$configFiscal  = $fiscalService->resolverConfiguracion();
$modoFiscal    = $configFiscal['modo'] ?? ImpresoraFiscalService::MODO_DESACTIVADO;

// 1. Empresa: activa si el modo no es 'desactivado'
$empresaFiscalActiva = ($modoFiscal !== ImpresoraFiscalService::MODO_DESACTIVADO);

// 2. Rol: 1 permite fiscal, 0 no permite
$usuarioPuedeFiscal = (bool) ($rol->docFiscal ?? 0);

// 3. Solicitud desde la vista / request
$solicitoDocFiscal = ($request->input('tipo_comprobante') === 'docFiscal');

$emitirDocumentoFiscal = $empresaFiscalActiva && $usuarioPuedeFiscal && $solicitoDocFiscal;

if ($emitirDocumentoFiscal) {
    $datosCliente = [
        'nombre'    => $cli->nombre ?? 'CLIENTE GENERICO',
        'rif'       => $cli->cedula ?? $cli->rif ?? 'V-00000000-0',
        'direccion' => $cli->direccion ?? 'S/D',
    ];

    $itemsFiscales = [];
    $totalArticulos = is_array($idarticulo) ? count($idarticulo) : 0;
    for ($i = 0; $i < $totalArticulos; $i++) {
        $art = Articulos::findOrFail($idarticulo[$i]);
        $ivaArticulo = $art ? $art->iva : 16;
        $itemsFiscales[] = [
            'desc'     => $art ? $art->nombre : ('ARTICULO ' . $idarticulo[$i]),
            'qty'      => $cantidad[$i],
            'price'    => $precio_venta[$i],
            'tax_iva'  => $fiscalService->mapearTaxIva($ivaArticulo),
            'incl_tax' => 'n',
        ];
    }

    $pagosFiscales = [];
    if ($request->get('totala') > 0 && is_array($idpago)) {
        $mapaPagosFiscal = [
            1 => 1,
            2 => 1,
            3 => 1,
            4 => 1,
            5 => 1,
            6 => 1,
            7 => 1,
            8 => 1,
        ];

        foreach ($idpago as $idx => $pagoId) {
            $montoRaw = $tmonto[$idx] ?? 0;
            $montoEscalado = $fiscalService->escalarMonto($montoRaw);

            if ($montoEscalado > 0) {
                $idFiscal = $mapaPagosFiscal[(int) $pagoId] ?? 1;

                $pagosFiscales[] = [
                    'id'     => $idFiscal,
                    'amount' => $montoRaw,
                ];
            }
        }
    }

    \Illuminate\Support\Facades\Log::info('Arreglos fiscales antes de secuencia', [
        'venta_id'      => $venta->idventa,
        'idarticulo'    => $idarticulo ?? null,
        'idpago'        => $idpago ?? null,
        'tmonto'        => $tmonto ?? null,
        'itemsFiscales' => $itemsFiscales,
        'pagosFiscales' => $pagosFiscales,
    ]);

    $secuenciaFiscal = $fiscalService->construirSecuenciaFactura($datosCliente, $itemsFiscales, $pagosFiscales, 't');

    if ($modoFiscal === \App\Services\ImpresoraFiscalService::MODO_NAVEGADOR) {
        $resFiscal = [
            'ok'            => false,
            'transport'     => 'browser',
            'modo'          => $modoFiscal,
            'numero_fiscal' => null,
            'message'       => 'Modo navegador pendiente de ejecución en cliente.',
            'detalles'      => [],
        ];
    } else {
        $resFiscal = $fiscalService->ejecutarSecuenciaFacturaServidor(
            $configFiscal['url'],
            $secuenciaFiscal,
            $modoFiscal
        );

        \Illuminate\Support\Facades\Log::info('Respuesta ejecucion fiscal', [
            'venta_id' => $venta->idventa,
            'res'      => $resFiscal,
        ]);

        if (! ($resFiscal['ok'] ?? false)) {
            $logsc = new Errores();
            $logsc->logs('Error fiscal venta #' . $venta->idventa . ': ' . ($resFiscal['message'] ?? 'Fallo'), $user);
        }
    }

    $ultimoDetalle = !empty($resFiscal['detalles']) ? end($resFiscal['detalles']) : null;
    $errorCode = data_get($ultimoDetalle, 'resultado.error_code');

    if (($resFiscal['ok'] ?? false) === true && $errorCode === null) {
        $errorCode = '0';
    }

    $actvFiscal = Ventas::where('idventa', $venta->idventa)->firstOrFail();
    $actvFiscal->numero_fiscal     = $resFiscal['numero_fiscal'] ?? $venta->numero_fiscal;
    $actvFiscal->fiscal_enviado    = (bool) ($resFiscal['ok'] ?? false);
    $actvFiscal->fiscal_error_code = $errorCode !== null ? (string) $errorCode : null;
    $actvFiscal->fiscal_respuesta  = json_encode($resFiscal);
    $actvFiscal->save();
	//del log 
	\Illuminate\Support\Facades\Log::info('Venta actualizada con estado fiscal', [
    'venta_id'          => $actvFiscal->idventa,
    'tipo_comprobante'  => $actvFiscal->tipo_comprobante,
    'numero_fiscal'     => $actvFiscal->numero_fiscal,
    'fiscal_enviado'    => $actvFiscal->fiscal_enviado,
    'fiscal_error_code' => $actvFiscal->fiscal_error_code,
]);
}
//cierre fiscal
	if($request->get('convertir')=="on"){
	  return Redirect::to('fbs/'.$venta->idventa);
	}
	if($empresa->tikect==1){
		  return Redirect::to($request->get('formato').'/'.$venta->idventa);
	}else{
	return Redirect::to($request->get('formato').'/'.$venta->idventa);
	}
	}
 public function showdevolucion(Request $request, $id)
    {  

		$rol=DB::table('roles')-> select('editfecha','anularventa')->where('iduser','=',$request->user()->id)->first();	
	     $empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		if ($rol->anularventa==1){
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.fecha_emi','v.tasa','v.idventa','v.fecha_hora','v.devolu','p.cedula','p.nombre','p.telefono','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.saldo')
            ->where ('v.idventa','=',$id)
            -> first();

            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.nombre as articulo','dv.iddetalle_venta','dv.idarticulo','dv.unidad','dv.cntgrp','dv.cantidad','dv.descuento','dv.precio_venta')
            -> where ('dv.idventa','=',$id)
            ->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$dinerodevuelto=DB::table('devoludinero')-> where ('documento','=',"FAC")-> where ('iddocumento','=',$id)
            ->get();
		 $ncredito=DB::table('notasadm as na')
            -> select('descripcion','referencia','monto')
            -> where ('na.iddocnc','=',$id)
            ->get();
			//dd($ncredito);
            return view("ventas.venta.devolucion",["dinerodevuelto"=>$dinerodevuelto,"ncredito"=>$ncredito,"rol"=>$rol,"venta"=>$venta,"detalles"=>$detalles,"recibo"=>$recibo,"empresa"=>$empresa]);
		} else { 
			return view("reportes.mensajes.noautorizado");
		}
    }
public function devolucion(Request $request){

  DB::beginTransaction(); 
    try {
//registra la devolucion
	$user=Auth::user()->name;
    $devolucion=new Devolucion;
    $devolucion->idventa=$request->get('idventa');
    $devolucion->comprobante=$request->get('comprobante');
    $mytime=Carbon::now('America/Caracas');
    $devolucion->fecha_hora=$mytime->toDateTimeString();
    $devolucion->user=$user;
	$devolucion-> save();

    $venta=Ventas::findOrFail( $devolucion->idventa);
	$cliente=$venta->idcliente;
    $venta->devolu='1';
	$venta->saldo='0';
    $venta->update();
	$ser=DB::table('seriales')-> where('idventa','=',$devolucion->idventa)->first();
	if($ser<>NULL){
	$devs=Seriales::findOrFail( $ser->idserial);
    $devs->estatus=0;
    $devs->idventa=0;
    $devs->iddetalleventa=0;
    $devs->update();
	}
	$anularecibo=0;
	if($request -> get('nc')=="on"){
		$anularecibo=1;
	}
	$forma=DB::table('formalibre')-> where ('idventa','=',$request->get('idventa'))
            ->first();
	if($forma != NULL){
	$ventaf=Formalibre::findOrFail($forma->idforma);
    $ventaf->anulado=1;
    $ventaf->update();
	}
//registra el detalle de la devolucion
        $idarticulo = $request -> get('idarticulo');
        $cantidad = $request -> get('cantidad');
        $cntgrp = $request -> get('cntgrp');
        $descuento = $request -> get('descuento');
        $precio_venta = $request -> get('precio_venta');
        $recibos = $request -> get('idrecibo');
        $cont = 0;
        $contr = 0;

            while($cont < count($idarticulo)){
            $detalle=new Detalledevolucion();
            $detalle->iddevolucion=$devolucion->iddevolucion;
            $detalle->idarticulo=$idarticulo[$cont];
            $detalle->cantidad=$cantidad[$cont];
            $detalle->descuento=$descuento[$cont];
            $detalle->precio_venta=$precio_venta[$cont];
            $detalle->save();
           $articulo=Articulos::findOrFail($idarticulo[$cont]);
            $articulo->stock=($articulo->stock+($cantidad[$cont]*$cntgrp[$cont]));
            $articulo->update();
		$kar=new Kardex;
		$kar->fecha=$mytime->toDateTimeString();
		$kar->documento="DEV:V-".$request->get('comprobante');
		$kar->idarticulo=$idarticulo[$cont];
		$kar->cantidad=$cantidad[$cont]*$cntgrp[$cont];
		$kar->costo=$precio_venta[$cont];
		$kar->tipo=1; 
		$kar->user=$user;
		 $kar->save(); 
            $cont=$cont+1;
            }
		
				if(($request -> get('idrecibo')) and ($anularecibo==0)){
			 while($contr < count($recibos)){
			$recibo=Recibos::findOrFail($recibos[$contr]);
			$mrecibo=$recibo->monto;	
			 $recibo->referencia='Anulado ->'.$mrecibo;
			 $recibo->monto='0';
			 $recibo->recibido='0';
			 $recibo->update();
				 	$mbanco=DB::table('mov_ban')
					->where('tipodoc','=',"FAC")
					->where('iddocumento','=',$recibos[$contr])->first();
	
				if(($mbanco!= NULL) and ($anularecibo==0)){					
				$delmov=MovBancos::findOrFail($mbanco->id_mov);
				$delmov->monto=0;
				$delmov->concepto="Anul.".$request->get('idventa')."Rec".$recibos[$contr]."M:".$mrecibo;
				$delmov->estatus=1;
				$delmov->update();
				}	
				$contr=$contr+1;
				}  			
			 }
		
			if($request -> get('nc')=="on"){
	$contador=DB::table('notasadm')->select(DB::raw('count(ndocumento) as doc'))->where('tipo','=',2)->first();

   if ($contador==NULL){$numero=0;}else{$numero=$contador->doc;}
		$paciente=new Notasadm;
        $paciente->tipo=2;
        $paciente->ndocumento=$numero+1;
        $paciente->idcliente= $venta->idcliente;
        $paciente->descripcion="N/C por Devolucion";
        $paciente->referencia=$venta->tipo_comprobante." ".$venta->serie_comprobante." ".$venta->num_comprobante;
        $paciente->monto=$request->get('montonc');
		$mytime=Carbon::now('America/Caracas');
		$paciente->fecha=$mytime->toDateTimeString();
        $paciente->pendiente=$request->get('montonc');
        $paciente->pordevolucion=1;
        $paciente->iddocnc=$request->get('idventa');
		$paciente->usuario=Auth::user()->name;
        $paciente->save();
			}    
   DB::commit();
    } catch (\Exception $e) {
        DB::rollback();
       //  Opcional: Log::error($e->getMessage()); para depurar si algo falla
    } 			
	if(Auth::user()->nivel=="A"){
		return Redirect::to('ventas');}else{
		return Redirect::to('ventacaja');
	}
}
	 public function ajusfechafac(Request $request)
    {   
	 $venta=Ventas::findOrFail($request->get('vidventa'));
    $venta->fecha_emi=$request->get('vfecha_emi');
    $venta->update();
	$detalle = DetalleVentas::where('idventa','=',$request->get('vidventa'))->get();
	$detalle->toQuery()->update([
		'fecha_emi' => $request->get('vfecha_emi')]);
	return Redirect::to('showdevolucion/'.$request->get('vidventa'));      
    }
public function devoluparcial(Request $request) {
	
 /*  DB::beginTransaction(); 
    try {*/
        $user = Auth::user()->name;
        $vdolar = floatval($request->get('tasa', 1));
        
        $detalleventa = DetalleVentas::findOrFail($request->iddetalle);
        $idar = $detalleventa->idarticulo;
        $oldcomi = $detalleventa->mcomiarti;
        
        $cantidadAnt = $detalleventa->cantidad;
        $precioAnt = $detalleventa->precio_venta;
        
        $cantidadNew = floatval($request->get('cantidad'));
        $precioNew = floatval($request->get('precio'));

        // Totales anteriores y nuevos de la línea (EN DÓLARES)
        $auxAnt = $cantidadAnt * $precioAnt;
        $auxNew = $cantidadNew * $precioNew;
     
        $nc = ($cantidadAnt - $cantidadNew);
        $newcomi = (($cantidadNew * $precioNew) * ($detalleventa->pcomiarti / 100));
        $mnc = $auxAnt - $auxNew; // Monto de la nota de crédito en dólares
        $costo = $detalleventa->costoarticulo;

        $artcomi = Articulos::findOrFail($idar);

        // --- CÁLCULOS FISCALES ESTRICTAMENTE EN DÓLARES ---
        if ($artcomi->iva > 0) {
            $alicuota = floatval($artcomi->iva);

            // Base e IVA Anterior (Dólares)
            $baseant = round($auxAnt / (1 + ($alicuota / 100)), 2);
            $subivant = round($auxAnt - $baseant, 2);

            // Base e IVA Nuevo (Dólares)
            $basenew = round($auxNew / (1 + ($alicuota / 100)), 2);
            $subivanew = round($auxNew - $basenew, 2);

            $subexeant = 0;
            $subexenew = 0;
        } else {
            $subivant = $subivanew = $basenew = $baseant = 0;
            $subexeant = round($auxAnt, 2);
            $subexenew = round($auxNew, 2);
        }               
		$baseBs  = round($basenew * $vdolar, 2);
		$baseantBs  = round($baseant * $vdolar, 2);
		$ivaBs   = round($subivanew * $vdolar, 2);
		$ivaantBs   = round($subivant * $vdolar, 2);
		$exeBs   = round($subexenew * $vdolar, 2);
		$exeantBs   = round($subexeant * $vdolar, 2);
        $aventa = Ventas::findOrFail($request->get('idventa'));
 
         $mytime = Carbon::now('America/Caracas');
        // --- ACTUALIZACIÓN DE ACUMULADORES EN LA VENTA (DÓLARES) ---
        $aventa->base = round(($aventa->base  - $baseantBs) + $baseBs, 2);
        $aventa->base_us = round(($aventa->base_us - $baseant) + $basenew, 2);
        $aventa->total_iva = round(($aventa->total_iva  - $ivaantBs ) + $ivaBs, 2);
        $aventa->iva_us = round(($aventa->iva_us - $subivant) + $subivanew, 2);
        $aventa->texe = round(($aventa->texe - $exeantBs ) + $exeBs, 2);        
        $aventa->exe_us = round(($aventa->exe_us - $subexeant) + $subexenew, 2);        
        $descuento = $aventa->descuento;
        $aventa->total_venta = round(($aventa->total_venta - ($auxAnt + $descuento)) + $auxNew, 2);
        $aventa->total_pagar = 0; 
		$saldoAnterior = floatval($aventa->saldo);
		$abonoAnterior = max(0, round(floatval($aventa->total_venta) - $saldoAnterior, 2));
		   if ($saldoAnterior <= 0) {
				// Venta ya estaba pagada: no dejar saldo negativo en la factura
				$aventa->saldo = 0;
			} else {
				// Venta con saldo pendiente: si lo abonado cubre o supera el nuevo total, saldo = 0
				$aventa->saldo = max(0, round($aventa->total_venta - $abonoAnterior, 2));
			}                                 

        $aventa->montocomision = round(($aventa->montocomision - $oldcomi) + $newcomi, 2);  

		$aventa->total_ventabs = round($aventa->total_venta * $vdolar, 2);		
        $aventa->update();  
    
        // Actualizar detalle de venta
        $detalleventa->cantidad = $cantidadNew;
        $detalleventa->mcomiarti = $newcomi;
        $detalleventa->precio_venta = $precioNew;
        $detalleventa->update();

        // Actualizar stock
        $artcomi->stock = ($artcomi->stock + ($nc * $detalleventa->cntgrp));
        $artcomi->update();
                
        // Registrar en Kardex
        $kar = new Kardex;
        $mytime = Carbon::now('America/Caracas');
        $kar->fecha = $mytime->toDateTimeString();
        $kar->documento = "DEVP-" . $request->get('idventa');
        $kar->idarticulo = $idar;
        $kar->cantidad = $nc * $detalleventa->cntgrp;
        $kar->costo = $costo;
        $kar->tipo = 1; 
        $kar->user = $user;  
        $kar->save();   

        // Generar Nota de Crédito si aplica
        $devolverDinero = $request->input('devolver_dinero');

if ($devolverDinero === '0' || $devolverDinero === 0) {
    // Generar Nota de Crédito en notasadm (saldo a favor)
    $contador = DB::table('notasadm')
        ->select(DB::raw('count(ndocumento) as doc'))
        ->where('tipo', '=', 2)
        ->first();
    $numero = ($contador == null) ? 0 : $contador->doc;

    $paciente = new Notasadm;
    $paciente->tipo = 2;
    $paciente->ndocumento = $numero + 1;
    $paciente->idcliente = $aventa->idcliente;
    $paciente->descripcion = "N/C por Devolucion";
    $paciente->referencia = $aventa->tipo_comprobante . " " . $aventa->serie_comprobante . " " . $aventa->num_comprobante;
    $paciente->monto = $mnc;
    $paciente->fecha = $mytime->toDateTimeString();
    $paciente->pendiente = $mnc;
    $paciente->pordevolucion = 1;
    $paciente->iddocnc = $request->get('idventa');
    $paciente->usuario = Auth::user()->name;
    $paciente->save();
} elseif ($devolverDinero === '1' || $devolverDinero === 1) {
    // Devolver dinero: MovBancos + Devoludinero
    $datcliente = Clientes::findOrFail($aventa->idcliente);

    $data = explode("_", $request->get('idpago'));
    $idrecibo = $data[0];
    $idbanco = $data[1] ?? null;
    $datrecibo = Recibos::findOrFail($idrecibo);
    $valort = DB::table('monedas')->where('idmoneda', '=', $idbanco)->first();

    $mmov = $mnc; 
    if ($valort != null) {
        if ($valort->tipo == 0) { $mmov = $mnc; }
        if ($valort->tipo == 1) { $mmov = ($mnc * $datrecibo->tasab); }
        if ($valort->tipo == 2) { $mmov = ($mnc / $datrecibo->tasab); }
    }

    $mov = new MovBancos;
    $mov->idbanco = $valort->idbanco ?? 0;
    $mov->clasificador = 13;
    $mov->tipo_mov = "N/D";
    $mov->numero = "FAC" . $aventa->idventa;
    $mov->moneda = $valort->nombre ?? '';
    $mov->concepto = "Devolucion Dinero";
    $mov->idbeneficiario = $datcliente->id_cliente;
    $mov->identificacion = $datcliente->nombre;
    $mov->ced = $datcliente->cedula;
    $mov->tipo_per = $datcliente->tipo;
    $mov->monto = $mmov;
    $mov->tasadolar = $datrecibo->tasab;
    $mov->fecha_mov = $mytime->toDateTimeString();
    $mov->user = Auth::user()->name;
    $mov->save();

    $recibo = new Devoludinero;
    $recibo->documento = "FAC";
    $recibo->iddocumento = $aventa->idventa;
    $recibo->idbanco = $valort->idbanco ?? 0;
    $recibo->moneda = $valort->nombre ?? '';
    $recibo->recibido = $mmov;
    $recibo->monto = $mnc;
    $recibo->tasap = $datrecibo->tasap;
    $recibo->tasab = $datrecibo->tasab;
    $recibo->idmovban = $mov->id_mov;
    $recibo->referencia = "FAC" . $aventa->idventa;
    $recibo->fecha = $mytime;
    $recibo->usuario = Auth::user()->name;
    $recibo->save();
}

  /*    DB::commit();
    } catch (\Exception $e) {
        DB::rollback();
       //  Opcional: Log::error($e->getMessage()); para depurar si algo falla
    }   */

    return Redirect::to('showdevolucion/' . $request->get('idventa'));
}
public function recibo($id){
	
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.descuento','v.tasa','v.idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
       
	$detalles = DB::table('detalle_venta as dv')
    ->join('articulos as a', 'dv.idarticulo', '=', 'a.idarticulo')
    ->select(
        'a.nombre as articulo',
        'a.iva',
        DB::raw('sum(dv.cantidad) as cantidad'),
		 DB::raw('avg(dv.descuento) as descuento'),
        'dv.cntgrp',
        DB::raw('avg(dv.precio_venta) as precio_venta'),
        'dv.unidad',
        'a.peso'
    )
    ->where('dv.idventa', '=', $id)
    ->orderBy($order, 'asc')
    ->groupBy(
        'dv.idarticulo', 
        'dv.unidad',
        'a.nombre',
        'a.iva',
        'dv.descuento',
        'dv.cntgrp',
        'a.peso'
    )
    ->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.recibo",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function recibo58($id){
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.descuento','v.tasa','v.idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.nombre as articulo','a.iva','dv.cantidad','dv.descuento','dv.cntgrp','dv.precio_venta','a.unidad','a.peso')
            -> where ('dv.idventa','=',$id)
              ->OrderBy($order,'asc')
			->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.recibo58",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}public function recibobs($id){
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.descuento','v.tasa','v.idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.nombre as articulo','a.iva','dv.cantidad','dv.descuento','dv.precio_venta','a.unidad')
            -> where ('dv.idventa','=',$id)
            ->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.recibobs",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function show(Request $request, $id){

			$rol=DB::table('roles')-> select('cargarapida')->where('iduser','=',$request->user()->id)->first();	
			$ruta=$_SERVER["HTTP_REFERER"];
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			$c1= substr($ruta,$empresa->caracteres);				//modelo juancho
			//$c1= substr($ruta,24); //base sistema		

			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> leftjoin ('devolucion as dev','dev.idventa','=','v.idventa')
            -> select ('v.descuento','v.fecha_emi','v.idventa','v.tasa','v.fecha_hora','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu','dev.fecha_hora as fechadev','dev.user as userdev')
            ->where ('v.idventa','=',$id)
            -> first();
			if($rol->cargarapida==0){
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.peso','a.'.$empresa->codart.' as codigo','a.idarticulo','a.nombre as articulo','a.iva','dv.cntgrp','dv.unidad','dv.cantidad','dv.descuento','dv.precio','dv.precio_venta')
            -> where ('dv.idventa','=',$id)
            ->get();}else{
			
			$detalles = DB::table('detalle_venta as dv')
    ->join('articulos as a', 'dv.idarticulo', '=', 'a.idarticulo')
    ->select(
        'a.idarticulo',
        'a.peso',
        'a.'.$empresa->codart.' as codigo',
        'a.nombre as articulo',
        'a.iva',
        'dv.cntgrp',
        'dv.unidad',
        DB::raw('SUM(dv.cantidad) as cantidad'),
        DB::raw('AVG(dv.descuento) as descuento'),
        DB::raw('AVG(dv.precio) as precio'),
        DB::raw('AVG(dv.precio_venta) as precio_venta')
    )
    ->where('dv.idventa', '=', $id)
    ->groupBy(
        'a.idarticulo',
        'a.peso',
        'a.'.$empresa->codart,
        'a.nombre',
        'a.iva',
        'dv.cntgrp',
        'dv.unidad'
    )
    ->get();
			}
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			$retencion=DB::table('retencionventas')-> where ('idFactura','=',$id)
            ->first();
			
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.show",["retencion"=>$retencion,"ruta"=>$c1,"seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}

public function fbs($id){
//dd($id);
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
				if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
			->join('formalibre as fl','fl.idventa','v.idventa')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.descuento','v.idventa','fl.idforma','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			//dd($venta);
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.peso','a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.unidad','a.'.$empresa->codart.' as codigo','a.iva','dv.cantidad','dv.descuento','dv.precio','dv.precio_venta')
            -> where ('dv.idventa','=',$id)
             ->OrderBy($order,'asc')
			->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.formatobs",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function notabs($id){

			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.descuento','v.idventa','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			//dd($venta);
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.peso','a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.cntgrp','dv.unidad','a.codigo','a.iva','dv.cantidad','dv.descuento','dv.precio_venta','dv.precio')
            -> where ('dv.idventa','=',$id)
             ->OrderBy($order,'asc')
		   ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.notabs",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function notads($id){

			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			 if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.diascre','v.descuento','v.idventa','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula',DB::raw('CONCAT(p.codpais,p.telefono) as telefono'),'p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.peso','a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.unidad','a.'.$empresa->codart.' as codigo','a.iva','dv.cantidad','dv.cntgrp','dv.descuento','dv.precio_venta','dv.precio')
            -> where ('dv.idventa','=',$id)
           ->OrderBy($order,'asc')
		  ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.notads",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function nota2ds($id){

			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			 if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.descuento','v.idventa','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
		//dd($venta);
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.peso','a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.cntgrp','dv.unidad','a.'.$empresa->codart.' as codigo','a.iva','dv.cantidad','dv.descuento','dv.precio_venta','dv.precio')
            -> where ('dv.idventa','=',$id)
           ->OrderBy($order,'asc')
		  ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("ventas.venta.nota2ds",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
 public function almacena(Request $request)
    {	
	//dd($request);
     if($request->ajax()){
		 $paciente=new Clientes;
        $paciente->nombre=$request->get('cnombre');
        $paciente->cedula=$request->get('ccedula');
        $paciente->rif=$request->get('rif');
        $paciente->codpais=$request->get('codpais');
        $paciente->telefono=$request->get('ctelefono');
        $paciente->status='A';
        $paciente->direccion=$request->get('cdireccion');
        $paciente->tipo_cliente=$request->get('ctipo_cliente');
        $paciente->tipo_precio=$request->get('cprecio');
        $paciente->catcomercial=$request->get('categoria');
		 $paciente->vendedor=$request->get('idvendedor');
		 $paciente->ruta=$request->get('idruta');
		 $paciente->subruta = $request->input('idsubruta') ?: 0;
		  $mytime=Carbon::now('America/Caracas');
		$paciente->creado=$mytime->toDateTimeString();
        $paciente->save();
	// dd($paciente);
	$personas=DB::table('clientes')->join('vendedores','vendedores.id_vendedor','=','clientes.vendedor')->select('clientes.id_cliente','clientes.tipo_precio','clientes.nombre','clientes.cedula','clientes.tipo_cliente','vendedores.comision','vendedores.id_vendedor as nombrev','limitecre','diascredito')-> where('clientes.cedula','=',$request->get('ccedula'))->get();
           return response()->json($personas);
	}
    }
	public function validar (Request $request){
        if($request->ajax()){
			$pacientes=DB::table('clientes')->where('cedula','=',$request->get('ccedula'))->get();
         return response()->json($pacientes);
		}
      
     }
	 public function refrescar(Request $request)
    {
		$rol=DB::table('roles')-> select('factsinexis')->where('iduser','=',$request->user()->id)->first();	
		 $empresa=DB::table('empresa')->join('sistema','sistema.idempresa','=','empresa.idempresa')->first();
		  if ($empresa->orderart==1){$order="nombre";}else{$order="idarticulo";}
		 if($rol->factsinexis==0){ $exi='0';}else{$exi='-10000';} 
		if($request->ajax()){
		$q2=DB::table('articulos as art')
		->join('agrupados as pre','pre.idarticulo','=','art.idarticulo')
       -> select('art.nombre',DB::raw('CONCAT(IFNULL(art.'.$empresa->codart.',art.idarticulo)," ",art.nombre," ",pre.descripcion) as articulo'),'art.idarticulo',DB::raw('(art.stock/pre.cantidad) as stock'),DB::raw('(art.costo*pre.cantidad) as costo'),'pre.precio1 as precio_promedio','pre.precio2 as precio2','art.iva','art.serial','pre.fraccion','pre.precio2 as precio3','pre.id as usagrupo')
        -> where('art.estado','=','Activo')
        -> where ('art.stock','>',$exi)
        -> where ('art.usagrupo','=','1')
        ->groupBy(
				'art.idarticulo', 
				'art.nombre', 
				'art.codigo', 
				'pre.descripcion', 
				'art.stock', 
				'pre.cantidad', 
				'art.costo', 
				'pre.precio1', 
				'art.iva', 
				'art.serial', 
				'art.fraccion', 
				'pre.id'
			);
		
       $q3 =DB::table('articulos as art')
         -> select('art.nombre',DB::raw('CONCAT(IFNULL(art.'.$empresa->codart.',art.idarticulo)," ",art.nombre) as articulo'),'art.idarticulo',DB::raw('(art.stock-art.apartado) as stock'),'art.costo','art.precio1 as precio_promedio','art.precio2 as precio2','art.iva','art.serial','art.fraccion','art.precio3',DB::raw('(space(1)*0) as usagrupo'))
        -> where('art.estado','=','Activo')   
		-> where ('art.stock','>',$exi) 
        ->groupby('art.idarticulo');

		$articulos= $q2->union($q3)->orderBy($order, 'asc')->get();
           return response()->json($articulos);
		}
    }
	public function facturar(Request $request, $idcliente){
		//dd($request);
		$rol=DB::table('roles')-> select('ajustasaventa','crearventa','cambiarprecioventa','aplidescuento','factsinexis','cargarapida')->where('iduser','=',$request->user()->id)->first();	
		if ($rol->crearventa==1){
	     $monedas=DB::table('monedas')->get();
		 $rutas=DB::table('rutas')->get();
		 $subrutas=DB::table('subrutas')->get();
		 $categoria=DB::table('categoriaclientes')->get();	
	     $vendedor=DB::table('vendedores')->get();
		  $empresa=DB::table('empresa')->join('sistema','sistema.idempresa','=','empresa.idempresa')->first();
		  if ($empresa->orderart==1){$order="nombre";}else{$order="idarticulo";}
          if($rol->factsinexis==0){ $exi='0';}else{$exi='-10000';} 
		   $personas=DB::table('clientes')->join('vendedores','vendedores.id_vendedor','=','clientes.vendedor')
		->select('clientes.id_cliente','clientes.tipo_precio','clientes.tipo_cliente','clientes.nombre','clientes.cedula','vendedores.comision','vendedores.id_vendedor as nombrev','limitecre','diascredito')
		-> where('clientes.status','=','A')->groupby('clientes.id_cliente')->OrderBy('clientes.nombre','asc')->get();
         $contador=DB::table('venta')->select('idventa')->limit('1')->orderby('idventa','desc')->get();
      //dd($contador);
			$q2=DB::table('articulos as art')
		->join('agrupados as pre','pre.idarticulo','=','art.idarticulo')
        -> select('art.nombre',DB::raw('CONCAT(IFNULL(art.'.$empresa->codart.',art.idarticulo)," ",art.nombre," ",pre.descripcion) as articulo'),'art.idarticulo',DB::raw('(art.stock/pre.cantidad) as stock'),DB::raw('(art.costo*pre.cantidad) as costo'),'pre.precio1 as precio_promedio','pre.precio2 as precio2','art.iva','art.serial','pre.fraccion','pre.precio2 as precio3','pre.id as usagrupo')
        -> where('art.estado','=','Activo')
        -> where ('art.stock','>',$exi) 
        -> where ('art.usagrupo','=','1')
        ->groupBy(
				'art.idarticulo', 
				'art.nombre', 
				'art.codigo', 
				'pre.descripcion', 
				'art.stock', 
				'pre.cantidad', 
				'art.costo', 
				'pre.precio1', 
				'art.iva', 
				'art.serial', 
				'art.fraccion', 
				'pre.id'
			);
	//
       $q3 =DB::table('articulos as art')
        -> select('art.nombre',DB::raw('CONCAT(IFNULL(art.'.$empresa->codart.',art.idarticulo)," ",art.nombre) as articulo'),'art.idarticulo',DB::raw('(art.stock-art.apartado) as stock'),'art.costo','art.precio1 as precio_promedio','art.precio2 as precio2','art.iva','art.serial','art.fraccion','art.precio3',DB::raw('(space(1)*0) as usagrupo'))
        -> where('art.estado','=','Activo')   
		-> where ('art.stock','>',$exi) 
        ->groupby('art.idarticulo');

		$articulos= $q2->union($q3)->orderBy($order, 'asc')->get();
		  $cxcc=DB::table('venta as v')
        ->select(DB::raw('SUM(v.saldo) as monto' ),'v.idcliente')
        ->where('v.idcliente','=',$idcliente)
        ->where('v.devolu','=',0)
         ->groupby('v.idcliente')
        -> first();	
			if (!$cxcc) {
				$cxc=0;
				}else{
			$cxc=$cxcc->monto; }
	
		    $seriales =DB::table('seriales')->where('estatus','=',0)->get();
     return view("ventas.venta.create",["subrutas"=>$subrutas,"cxcc"=>$cxc,"categoria"=>$categoria,"rutas"=>$rutas,"seriales"=>$seriales,"rol"=>$rol,"personas"=>$personas,"monedas"=>$monedas,"articulos"=>$articulos,"contador"=>$contador,"empresa"=>$empresa,"vendedores"=>$vendedor]);
	    } else { 
	return view("reportes.mensajes.noautorizado");
	}
	}
	public function anular(Request $request){
		
    $id=$request->get('id');
    $tipo=$request->get('tipo');
	if($tipo==1){
		$user=Auth::user()->name;
			 $recibo=Recibos::findOrFail($id);
			 if($recibo->idmovban==0){			
				 $venta=$recibo->idventa;
				 $monton=$recibo->monto;
				 $nota=$recibo->idnota;
				 $recibo->referencia='Anulado ->'.$monton;
				 $recibo->monto='0';
				 $recibo->recibido='0';
				 $recibo->update();
					$mbanco=DB::table('mov_ban')
					->where('tipodoc','=',$request->get('doc'))
					->where('iddocumento','=',$request->get('id'))->first();
				
					if($mbanco!= NULL){	
					$delmov=MovBancos::findOrFail($mbanco->id_mov);
					$delmov->monto=0;
					$delmov->concepto="Anul.".$request->get('doc')."Rec".$request->get('id')."M:".$monton;
					$delmov->estatus=1;
					$delmov->update();
					}
					
					if($request->get('doc')=="FAC"){
						$ingreso=Ventas::findOrFail($venta);
						$ingreso->saldo=($ingreso->saldo+$monton);
						$ingreso->update(); }else{
						$nd=Notasadm::findOrFail($nota);
						$nd->pendiente=($nd->pendiente+$monton);
						$nd->update();
					}
			 }else{
				
				$recibos=DB::table('recibos')
				-> select('idrecibo','idventa')
				-> where ('idmovban','=',$recibo->idmovban)
				->get();
				$long = count($recibos);
				$array = array();
					foreach($recibos as $ct){
					$arrayid[] = $ct->idrecibo;
					$arrayidv[] = $ct->idventa;
					}		 
				for ($j=0;$j<$long;$j++){
					$recibo=Recibos::findOrFail($arrayid[$j]);
					$mrecibo=$recibo->monto;	
					 $recibo->referencia='Anulado ->'.$mrecibo;
					 $recibo->monto='0';
					 $recibo->recibido='0';
					 $recibo->update();
			
				$actventa=Ventas::findOrFail($arrayidv[$j]);
				$actventa->saldo=$actventa->saldo+$mrecibo;
				$actventa->update();				
				}		
	
			 }
	}
	{if($tipo==2){
		$nota=Movnotas::findOrFail($id);
				$nc=DB::table('relacionnc')-> where('idmov','=',$id)->first();
		$doc=$nota->tipodoc;
		
			if($doc=="N/D"){
				$mov=Notasadm::findOrFail($nota->iddoc); 	
				$mov->pendiente=$mov->pendiente+$nota->monto;
				$mov->update();
			}else{
				$mov=Ventas::findOrFail($nota->iddoc); 	
				$mov->saldo=$mov->saldo+$nota->monto;
				$mov->update();
			}
				$movnc=Notasadm::findOrFail($nc->idnota); 	
				$movnc->pendiente=$movnc->pendiente+$nota->monto;
				$movnc->update();
		$nota->monto=0;
		$nota->referencia="Anulado";
		$nota->update();		
	}	
		if($tipo==3){
		$user=Auth::user()->name;
			 $recibo=Recibos::findOrFail($id);
			 $venta=$recibo->idapartado;
			 $monton=$recibo->monto;
			 $nota=$recibo->idnota;
			 $recibo->referencia='Anulado ->'.$monton;
			 $recibo->monto='0';
			 $recibo->recibido='0';
			 $recibo->update();
				$mbanco=DB::table('mov_ban')
				->where('tipodoc','=',$request->get('doc'))
				->where('iddocumento','=',$request->get('id'))->first();
			
				if($mbanco!= NULL){	
				$delmov=MovBancos::findOrFail($mbanco->id_mov);
				$delmov->monto=0;
				$delmov->concepto="Anul.".$request->get('doc')."Rec".$request->get('id')."M:".$monton;
				$delmov->estatus=1;
				$delmov->update();
				}
				
			$ingreso=Apartado::findOrFail($venta);
			$ingreso->saldo=($ingreso->saldo+$monton);
			$ingreso->update(); 
		
		}
	}
				 return Redirect::to('detalleingresos');
	}
	public function vcxc(Request $request)
    {   
     if($request->ajax()){
		 $idcliente=explode("_",$request->get('id_cliente'));
         $datov=DB::table('venta as v')
        ->select(DB::raw('SUM(v.saldo) as monto' ),'v.idcliente')
        ->where('v.idcliente','=',$idcliente[0])
         ->groupby('v.idcliente')
        -> get();
		 $datnd=DB::table('notasadm as v')
        ->select(DB::raw('SUM(v.pendiente) as montond' ),'v.idcliente')
        ->where('v.idcliente','=',$idcliente[0])
        ->where('v.tipo','=',1)
         ->groupby('v.idcliente')
        -> get();
          return response()->json([$datov,$datnd]);
 }
    }
	public function anulforma(Request $request){

    $ventaf=Formalibre::findOrFail($request->id);
    $ventaf->anulado=1;
    $ventaf->update();
    return Redirect::to('correlativof');
}
private function registrarMovimientoBancario($venta, $recibo, $moneda, $idCliente, $clinombre,$clicedula, $monto, $tmoneda)
{
    $mov = new MovBancos;
    $mov->idbanco = $moneda->idbanco;
    $mov->clasificador = 1;
    $mov->tipodoc = "FAC";
    $mov->docrelacion = $venta->idventa;
    $mov->iddocumento = $recibo->idrecibo;
    $mov->tipo_mov = "N/C";
    $mov->numero = "FAC-{$venta->idventa} Rec-{$recibo->idrecibo}";
    $mov->concepto = "Ventas";
    $mov->moneda = $recibo->idbanco;
	$mov->tipo_per="C";
    $mov->idbeneficiario = $idCliente;
    $mov->identificacion = $clinombre;
    $mov->ced = $clicedula;
    $mov->monto = $monto;
    $mov->tasadolar = $venta->tasa;
    $mov->fecha_mov = Carbon::now('America/Caracas');
    $mov->user = Auth::user()->name;
    $mov->save();
}
 public function visorprecio(Request $request){

			$empresa=DB::table('empresa')->join('sistema','sistema.idempresa','=','empresa.idempresa')->first();
			$monedas=DB::table('monedas')->get();

     return view("ventas.venta.visorprecios",["monedas"=>$monedas,"empresa"=>$empresa]);
 }
}

