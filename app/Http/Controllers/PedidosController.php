<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Client;
use App\Models\Pedidos;
use App\Models\Ventas;
use App\Models\DetalleVentas;
use App\Models\DetallesPedidos;
use App\Models\Kardex;
use App\Models\Articulos;
use App\Models\Agrupados;
use App\Models\Devolucion;
use App\Models\Detalledevolucion;
use App\Models\Clientes;
use App\Models\Recibos;
use App\Models\Rutas;
use App\Models\Monedas;
use App\Models\MovBancos;
use Carbon\Carbon;
use DB;
use Auth;
class PedidosController extends Controller
{
	
   public function __construct()
	{
		$this->middleware('auth');
	}
	 public function index(Request $request)
    {
		//dd($request);
        if ($request)
        {
			$rol=DB::table('roles')-> select('crearpedido','anularpedido','web')->where('iduser','=',$request->user()->id)->first();
			   $empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
            $query=trim($request->get('searchText'));
            $ventas=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
			->join('vendedores as ve','ve.id_vendedor','=','v.idvendedor')
            -> join ('detalle_pedido as dv','v.idpedido','=','dv.idpedido')
            -> select ('v.idpedido','v.fecha_hora','v.pweb','p.nombre','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.devolu','v.estado','v.total_venta','ve.nombre as user')
            -> where ('v.impor','=',0)
            -> where ('v.devolu','=',0)
			-> where ('p.nombre','LIKE','%'.$query.'%')
            -> orderBy('v.idpedido','desc')
            -> groupBy('v.idpedido')
            ->paginate(20);
     
     return view ('pedidos.pedido.index',["rol"=>$rol,"ventas"=>$ventas,"searchText"=>$query,"empresa"=>$empresa]);
        }
    }
	public function create(Request $request){
		$rol=DB::table('roles')-> select('crearpedido','factsinexis')->where('iduser','=',$request->user()->id)->first();	
		if ($rol->crearpedido==1){
		$monedas=DB::table('monedas')->get();
		$vendedor=DB::table('vendedores')->get();
		$categoria=DB::table('categoriaclientes')->get();	
		$rutas=DB::table('rutas')->get();
        $empresa=DB::table('empresa')->join('sistema','sistema.idempresa','=','empresa.idempresa')->first();
		 if ($empresa->orderart==1){$order="nombre";}else{$order="idarticulo";}
        $personas=DB::table('clientes')->join('vendedores','vendedores.id_vendedor','=','clientes.vendedor')->select('clientes.id_cliente','clientes.tipo_precio','clientes.tipo_cliente','clientes.nombre','clientes.cedula','vendedores.comision','vendedores.id_vendedor as nombrev')-> where('clientes.status','=','A')->groupby('clientes.id_cliente')->get();
         $contador=DB::table('pedidos')->select('idpedido')->limit('1')->orderby('idpedido','desc')->get();
      //dd($contador);
$q2=DB::table('articulos as art')
		->join('agrupados as pre','pre.idarticulo','=','art.idarticulo')
        -> select('art.nombre',DB::raw('CONCAT(art.codigo," ",art.nombre," ",pre.descripcion) as articulo'),'art.idarticulo',DB::raw('(art.stock/pre.cantidad) as stock'),DB::raw('(art.costo*pre.cantidad) as costo'),'pre.precio1 as precio_promedio','pre.precio2 as precio2','art.iva','art.serial','pre.fraccion','pre.precio2 as precio3','pre.id as usagrupo')
        -> where('art.estado','=','Activo')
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
        -> select('art.nombre',DB::raw('CONCAT(art.codigo," ",art.nombre) as articulo'),'art.idarticulo',DB::raw('(art.stock-art.apartado) as stock'),'art.costo','art.precio1 as precio_promedio','art.precio2 as precio2','art.iva','art.serial','art.fraccion','art.precio3',DB::raw('(space(1)*0) as usagrupo'))
        -> where('art.estado','=','Activo')   
        ->groupby('art.idarticulo');

		$articulos= $q2->union($q3)->orderBy($order, 'asc')->get();
		//dd($articulos);
		   $seriales =DB::table('seriales')->where('estatus','=',0)->get();
     if ($contador==""){$contador=0;}
      return view("pedidos.pedido.create",["categoria"=>$categoria,"rutas"=>$rutas,"seriales"=>$seriales,"rol"=>$rol,"personas"=>$personas,"articulos"=>$articulos,"monedas"=>$monedas,"contador"=>$contador,"empresa"=>$empresa,"vendedores"=>$vendedor]);
    } else { 
	return view("reportes.mensajes.noautorizado");
	}
	}	
	public function store(Request $request){
	
	//dd($request);
		$user=Auth::user()->name;
 //try{
  //DB::beginTransaction(); 
   $contador=DB::table('pedidos')->select('idpedido')->limit('1')->orderby('idpedido','desc')->first();
   if ($contador==NULL){$numero=0;}else{$numero=$contador->idpedido;}

//registra la venta
    $venta=new Pedidos;
	$idcliente=explode("_",$request->get('id_cliente'));
    $venta->idcliente=$idcliente[0];
    $venta->tipo_comprobante=$request->get('tipo_comprobante');
    $venta->idvendedor=$request->get('nvendedor');
    $venta->serie_comprobante=$request->get('serie_comprobante');
    $venta->num_comprobante=($numero+1);
    $venta->total_venta=$request->get('total_venta');
    $mytime=Carbon::now('America/Caracas');
    $venta->fecha_hora=$mytime->toDateTimeString();
	$venta->fecha_emi=$request->get('fecha_emi');
    $venta->impuesto='16';
	$venta->saldo=$request->get('total_venta');
    $venta->estado='Credito';
    $venta->devolu='0';
    $venta->comision=$request->get('comision');
	$venta->montocomision=($request->get('total_venta')*($request->get('comision')/100));
	$venta->user=$user;
   $venta-> save();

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
            $detalle=new DetallesPedidos();
            $detalle->idpedido=$venta->idpedido;
            $detalle->idarticulo=$idarticulo[$cont];
            $detalle->costoarticulo=$costoarticulo[$cont];
            $detalle->cantidad=$cantidad[$cont];
			$detalle->unidad=$unidad;
            $detalle->cntgrp=$cntgrp;
            $detalle->descuento=$descuento[$cont];
            $detalle->precio_venta=$precio_venta[$cont];
            $detalle->precio=$precio[$cont];
			 $detalle->fecha_emi=$mytime->toDateTimeString();	
            $detalle->save();
            $cont=$cont+1;
            }
/*	DB::commit();
}
catch(\Exception $e)
{
    DB::rollback();
}*/
  return Redirect::to('pedidos');
}
public function show(Request $request,$id){

	$rol=DB::table('roles')-> select('importarpedido','editpedido','cambiarprecioventa')->where('iduser','=',$request->user()->id)->first();	
    $user=Auth::user()->name;
    $empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			 if ($empresa->orderart==1){$order="nombre";}else{$order="idarticulo";}
    $venta=DB::table('pedidos as pe')
    -> join ('clientes as p','pe.idcliente','=','p.id_cliente')
	->join('vendedores as v','v.id_vendedor','=','pe.idvendedor')
    -> select ('pe.descuento','v.nombre as nombrev','pe.idcliente','pe.idpedido','pe.fecha_hora','p.nombre',DB::raw('CONCAT(p.codpais,p.telefono) as telefono'),'p.cedula','p.direccion','p.tipo_precio','pe.tipo_comprobante','p.limitecre','pe.serie_comprobante','pe.num_comprobante','pe.impuesto','pe.estado','pe.total_venta','pe.devolu')
    ->where ('pe.idpedido','=',$id)
    -> first();

    $detalles=DB::table('detalle_pedido as dv')
    -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
    -> select('a.nombre as articulo','dv.cantidad','dv.unidad','dv.cntgrp','dv.descuento','dv.iddetalle_pedido','a.idarticulo','a.iva','dv.precio_venta','dv.precio','a.costo',DB::raw('(a.stock-a.apartado) as stock'),'a.peso')
    -> where ('dv.idpedido','=',$id)
    ->get();
	$q2=DB::table('articulos as art')
		->join('agrupados as pre','pre.idarticulo','=','art.idarticulo')
        -> select('art.nombre',DB::raw('CONCAT(art.codigo," ",art.nombre," ",pre.descripcion) as articulo'),'art.idarticulo',DB::raw('(art.stock/pre.cantidad) as stock'),DB::raw('(art.costo*pre.cantidad) as costo'),'pre.precio1 as precio_promedio','pre.precio2 as precio2','art.iva','art.serial','pre.fraccion','pre.precio2 as precio3','pre.id as usagrupo')
        -> where('art.estado','=','Activo')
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
        -> select('art.nombre',DB::raw('CONCAT(art.codigo," ",art.nombre) as articulo'),'art.idarticulo',DB::raw('(art.stock-art.apartado) as stock'),'art.costo','art.precio1 as precio_promedio','art.precio2 as precio2','art.iva','art.serial','art.fraccion','art.precio3',DB::raw('(space(1)*0) as usagrupo'))
        -> where('art.estado','=','Activo')   
        ->groupby('art.idarticulo');

		$articulos= $q2->union($q3)->orderBy($order, 'asc')->get();
	  $cxc=DB::table('venta as v')
        ->select(DB::raw('SUM(v.saldo) as monto' ),'v.idcliente')
        ->where('v.idcliente','=',$venta->idcliente)
         ->groupby('v.idcliente')
        -> first();
		
	$personas=DB::table('clientes')->join('vendedores','vendedores.id_vendedor','=','clientes.vendedor')->select('clientes.id_cliente','clientes.tipo_precio','clientes.tipo_cliente','clientes.nombre','clientes.cedula','vendedores.comision','vendedores.id_vendedor as nombrev','limitecre')-> where('clientes.status','=','A')->groupby('clientes.id_cliente')->get();
	$monedas=DB::table('monedas')->get();

    return view("pedidos.pedido.show",["cxc"=>$cxc,"monedas"=>$monedas,"personas"=>$personas,"rol"=>$rol,"venta"=>$venta,"empresa"=>$empresa,"detalles"=>$detalles,"articulos"=>$articulos]);
}
	public function ajuste(Request $request){	
	try{
	DB::beginTransaction();
	$user=Auth::user()->name;
    $detalleventa=Detallespedidos::findOrFail($request->iddetalle);
	$aux= $detalleventa->cantidad*$detalleventa->precio_venta;
	$aux2=$request -> get('cantidad')*$request -> get('precio');	
	$costo=$detalleventa->costoarticulo;

		$venta=Pedidos::findOrFail($request -> get('idventa'));
			if($venta->total_venta>0){
		  	 $descuento=($venta->descuento);
			 $venta->total_venta=(($venta->total_venta-($aux+$descuento))+$aux2);
			$venta->total_pagar=0;	 
			 $venta->saldo=(($venta->total_venta-($aux+$descuento))+$aux2);
			$venta->montocomision=($venta->total_venta*($venta->comision/100));
			$venta->update();	}
	$detalleventa->cantidad=$request -> get('cantidad');
	$detalleventa->precio_venta=$request -> get('precio');
	$detalleventa->update();

	 DB::commit();
	}
	catch(\Exception $e)
	{
		DB::rollback();
	}
	return Redirect::to('showpedido/'.$request -> get('idventa'));
	}
	function facturar(Request $request){
		//dd($request);
		$mcomi=0;
		$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		$user=Auth::user()->name;
		//correlativo de ventas
		  $contador=DB::table('venta')->select('idventa')->limit('1')->orderby('idventa','desc')->first();
		if ($contador==NULL){$numero=0;}else{$numero=$contador->idventa;}
		//busco el pedido
		$dpedido=Pedidos::findOrFail($request -> get('idventa'));
		$dpedido->impor=1;
		$dpedido->update();
			
		//registro la venta
		$venta=new Ventas;
		$idcliente=explode("_",$request->get('id_cliente'));
		$venta->idcliente=$idcliente[0];
		$datacli=Clientes::findOrFail($idcliente[0]);
		$venta->tipo_comprobante="FAC";
		$venta->serie_comprobante=$dpedido->serie_comprobante;
		$venta->control=$request->get('control');
		$venta->num_comprobante=($numero+1);
		$venta->total_venta=$dpedido->total_venta;
		$venta->total_ventabs=$request->get('total_base')+$request->get('texe')+$request->get('total_iva');
		$venta->tasa=$request->get('tasa');
		$venta->base=$request->get('total_base');
		$venta->base_us=$request->get('total_base_us');
		$venta->iva_us=$request->get('total_iva_us');
		$venta->exe_us=$request->get('texe_us');
		$venta->total_iva=$request->get('total_iva');
		$venta->texe=$request->get('texe');
		$venta->idvendedor=$dpedido->idvendedor;
		$mytime=Carbon::now('America/Caracas');
		$venta->fecha_hora=$mytime->toDateTimeString();
		$venta->fecha_emi=$request->get('fecha_emi');
		$venta->lastrecargo=$request->get('fecha_emi');
		$venta->impuesto='16';
		if(($request->get('convertir')=="on")){
			$venta->flibre=1;
			}
		if($request->get('totala') == 0){  $venta->saldo=$dpedido->total_venta;}
		else {  $venta->saldo=$request->get('tdeuda'); }
		if ($venta->saldo > 0){
		$venta->estado='Credito';} else { $venta->estado='Contado';}
		$venta->devolu='0';
		$venta->comision=$dpedido->comision;
		$venta->montocomision=$dpedido->montocomision;
		$venta->diascre=$datacli->diascredito;
		$venta->user=$user;
		$venta-> save();
   if(($request->get('convertir')=="on")){
			$pnro=DB::table('formalibre')
			->select(DB::raw('MAX(idforma) as pnum'))
			->first();				
			$fl=new Formalibre;
			$fl->idventa=$venta->idventa;
			$fl->nrocontrol=($pnro->pnum+1);
			$fl->save();
		}
   //de la venta
   // inserta el recibo
          $idpago=$request->get('tidpago');
           $idbanco=$request->get('tidbanco');
		   $denomina=$request->get('denominacion');
           $tmonto=$request->get('tmonto');
           $tref=$request->get('tref');		 
           $contp=0;
		   if($request->get('totala')>0){
              while($contp < count($idpago)){
				$recibo=new Recibos;
				$recibo->idventa=$venta->idventa;
				if($request->get('tdeuda')>0){
				$recibo->tiporecibo='A'; }else{$recibo->tiporecibo='P'; }
				$recibo->monto=$request->get('total_venta');
				$pago=explode("_",$idbanco[$contp]);
				$recibo->idpago=$idpago[$contp]; // bbanco
				$recibo->idnota=0;
				$recibo->id_banco=0;
				$recibo->idbanco=$idbanco[$contp]; 
				$recibo->recibido=$denomina[$contp];			
				$recibo->monto=$tmonto[$contp]; 
				$recibo->referencia=$tref[$contp];
				$recibo->tasap=$request->get('peso');
				$recibo->tasab=$request->get('tc');
				$recibo->aux=$request->get('tdeuda');
				$recibo->fecha=$mytime->toDateTimeString();		
				$recibo->fecharecibo=$mytime->toDateTimeString();		
				$recibo->usuario=$user;					
				$recibo->save();
						$mon=Monedas::findOrFail($idpago[$contp]);
							if($mon->idbanco>0){
								    $mov=new MovBancos;
									$mov->idbanco=$mon->idbanco;
									$mov->clasificador=1;
									$mov->tipodoc="FAC";
									$mov->docrelacion=$venta->idventa;
									$mov->iddocumento=$recibo->idrecibo;
									$mov->tipo_mov="N/C";
									$mov->numero="FAC-".$recibo->idventa." Rec-".$recibo->idrecibo;
									$mov->concepto="Ventas";
									$mov->moneda=$idbanco[$contp];
									$mov->idbeneficiario=$idcliente[0];	
									$mov->identificacion="";
									$mov->ced="";
									$mov->tipo_per="C";
									$mov->monto=$denomina[$contp];
									$mov->tasadolar=$request->get('tc');
									$mytime=Carbon::now('America/Caracas');
									$mov->fecha_mov=$mytime->toDateTimeString();	
									$mov->user=Auth::user()->name;
									$mov->save();
							}			
				 $contp=$contp+1;
			  }  
		   }
		    
    $idarticulo = $request -> get('idarticulo');
    $cantidad = $request -> get('cantidad');
    $precio = $request -> get('precio');
    $precio_venta = $request -> get('precio');
    $costoarticulo = $request -> get('costo');
    $descuento = $request -> get('descuento');
	 $fecha_emi = $request->get('fecha_emi');
	 $serie = $request->get('serie_comprobante');
	 $usag = $request->get('cntgrp');
	 $unidad = $request->get('unidad');
    $mytime=Carbon::now('America/Caracas');
    $cont = 0;
        while($cont < count($idarticulo)){
			if($cantidad[$cont]>0){
				$articulo=Articulos::findOrFail($idarticulo[$cont]);
							
				if($articulo->comi){ $pcomiarti=$articulo->pcomision;
					$mcomiarti=(($cantidad[$cont]*$precio_venta[$cont])*($articulo->pcomision/100));
					$mcomi=$mcomi+$mcomiarti; }else{
					$pcomiarti=$dpedido->comision;
					$mcomiarti=(($cantidad[$cont]*$precio_venta[$cont])*($dpedido->comision/100));
					$mcomi=$mcomi+$mcomiarti; }
					
        $detalle=new DetalleVentas();
        $detalle->idventa=$venta->idventa;
        $detalle->idarticulo=$idarticulo[$cont];
        $detalle->costoarticulo=$costoarticulo[$cont]*(($articulo->iva/100)+1);
        $detalle->iva=$articulo->iva;;
        $detalle->cantidad=$cantidad[$cont];
		$detalle->precio=$precio[$cont];
		$detalle->unidad=$unidad[$cont];
		$detalle->cntgrp=$usag[$cont];
		$detalle->precioriginal=$articulo->precio1;
        $detalle->descuento=$descuento[$cont];
        $detalle->precio_venta=$precio_venta[$cont];
		$detalle->pcomiarti=$pcomiarti;
		$detalle->mcomiarti=$mcomiarti;
		$detalle->fecha=$mytime->toDateTimeString();	
		$detalle->fecha_emi=$fecha_emi;	
        $detalle->save();
            $kar=new Kardex;
    $kar->fecha=$mytime->toDateTimeString();
    $kar->documento="VENT-".$venta->idventa;
    $kar->idarticulo=$idarticulo[$cont];
    $kar->cantidad=$cantidad[$cont]*$usag[$cont];
    $kar->costo=$costoarticulo[$cont];
    $kar->tipo=2; 
    $kar->user=$user;
     $kar->save();  
                  //actualizo stock   
    $articulo->stock=$articulo->stock-($cantidad[$cont]*$usag[$cont]);
    $articulo->update();    
        } 
		$cont=$cont+1;
		}
		$cli=Clientes::findOrFail($idcliente[0]);
        $cli->lastfact=$mytime->toDateTimeString();
        $cli->update();
        if($request->get('convertir')=="on"){
	  return Redirect::to('fbsp/'.$venta->idventa);
	}
	if($empresa->tikect==1){
		  return Redirect::to($request->get('formato').'/'.$venta->idventa);
	}else{
	return Redirect::to($request->get('formato').'/'.$venta->idventa);
	}
	}
	public function destroy(Request $request){
		
			$user=Auth::user()->name;
			 $venta=Pedidos::findOrFail($request->get('id'));
			 $venta->devolu=1;
			 $venta->userdevolu=$user;
			 $mytime=Carbon::now('America/Caracas');
			$venta->fechadevolu=$mytime->toDateTimeString();
             $venta->update();
			 return Redirect::to('pedidos');
	}
	public function reporte(Request $request){
		$rol=DB::table('roles')-> select('editpedido')->where('iduser','=',$request->user()->id)->first();
		$rutas=DB::table('rutas')->get();
	$ruta=$request->get('ruta');
	if($ruta==0){ $c=">"; $idr=0; $nombreruta="Todas las Rutas";}else{
		$datoruta=Rutas::findOrFail($ruta); $nombreruta=$datoruta->nombre;
		$c="="; $idr=$ruta;}
	if ($request->get('idvendedor'))
        {		
		$query=trim($request->get('idvendedor'));
		$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		$vendedor=DB::table('vendedores')->get();
		$detalles=DB::table('detalle_pedido as dv')
		->join('pedidos as ve','ve.idpedido','=','dv.idpedido')
		->join('clientes as cli','cli.id_cliente','=','ve.idcliente')
		-> join('articulos as a','dv.idarticulo','=','a.idarticulo')
		-> select(DB::raw('sum(dv.cantidad) as cantidad'),DB::raw('sum(dv.cantidad*a.peso) as pesot'),DB::raw('sum(dv.precio_venta*dv.cantidad) as mventa'),'ve.idvendedor as vendedor','a.nombre as articulo','a.stock','a.idarticulo')
		->where('ve.tipo_comprobante','=',"PED")
		->where('ve.idvendedor','=',$query)
		->where('cli.ruta',$c,$idr)
		->where('ve.devolu','=',0)
		->where('ve.impor','=',0)
		->groupby('dv.idarticulo','ve.idvendedor')
		->get();
		$ven=DB::table('vendedores')-> where('id_vendedor','=',$query)->first();
		$query=$ven->nombre;
		$valida=1;
		}else{
		$query=trim($request->get('idvendedor'));
		$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		$vendedor=DB::table('vendedores')->get();
		$detalles=DB::table('detalle_pedido as dv')
		->join('pedidos as ve','ve.idpedido','=','dv.idpedido')
		->join('clientes as cli','cli.id_cliente','=','ve.idcliente')
		-> join('articulos as a','dv.idarticulo','=','a.idarticulo')
		-> select(DB::raw('sum(dv.cantidad) as cantidad'),DB::raw('sum(dv.cantidad*a.peso) as pesot'),DB::raw('sum(dv.precio_venta*dv.cantidad) as mventa'),'a.nombre as articulo','a.stock','a.idarticulo')
		->where('ve.devolu','=',0)
		->where('ve.impor','=',0)
		->where('cli.ruta',$c,$idr)
		->groupby('dv.idarticulo')
		->get();		
		$query="Todos Vendedores";
		$valida=0;
			}
		return view("reportes.pedido.index",["nombreruta"=>$nombreruta,"rol"=>$rol,"rutas"=>$rutas,"valida"=>$valida,"vendedor"=>$vendedor,"ventas"=>$detalles,"searchText"=>$query,"empresa"=>$empresa]);
	}
	public function ajustepv(Request $request, $id){
	
		$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
  	$var=explode("_",$id);
	//dd($var);
	$detalles=DB::table('pedidos as ve')
	->join('detalle_pedido as dv','dv.idpedido','=','ve.idpedido')
	->join('clientes as cl','ve.idcliente','=','cl.id_cliente')
    -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
    -> select('ve.idpedido','cl.nombre','a.nombre as articulo','a.stock','dv.cantidad','cl.vendedor','dv.iddetalle_pedido','dv.idarticulo')
	->where('ve.idvendedor','=',$var[1])
	->where('ve.devolu','=',0)
	->where('ve.impor','=',0)
	->where('dv.idarticulo','=',$var[0])
    ->get();	
	//dd($detalles);
	return view ('reportes.pedido.ajuste',["detalles"=>$detalles,"empresa"=>$empresa]);
	}
	public function devolucionpedido(Request $request){
	//dd($request);
	try{
	DB::beginTransaction();
	$user=Auth::user()->name;
    $detalleventa=Detallespedidos::findOrFail($request->iddetalle);
	$aux= $detalleventa->cantidad*$detalleventa->precio_venta;
	$aux2=$request->cantidad*$detalleventa->precio_venta;
	$costo=$detalleventa->costoarticulo;
		$venta=Pedidos::findOrFail($request->idventa);
			if($venta->total_venta>0){
		  	  $descuento=($venta->descuento);
			  $venta->total_venta=($venta->total_venta-($aux2+$descuento));
			  $venta->total_pagar=0;	  
	  }else{
	  $venta->total_venta=($venta->total_venta-($aux2));
	  $venta->total_pagar=($venta->total_pagar-($aux2));}
	  $venta->saldo=($venta->saldo-($aux2));
	  $venta->montocomision=($venta->total_venta*($venta->comision/100));
	  $venta->update();	
	$detalleventa->cantidad=($detalleventa->cantidad-$request->cantidad);
	$detalleventa->update();
	 DB::commit();
	}
	catch(\Exception $e)
	{
		DB::rollback();
	}
	return Redirect::to('ajustepv/'.$request->idarticulo."_".$request->vendedor);
	}
	public function addart(Request $request){
		$unidad="UND"; $cntgrp=1;
			if($request->usag>0){
				$opgrupo=Agrupados::findOrFail($request->usag);
				$unidad=$opgrupo->descripcion;	
				$cntgrp=$opgrupo->cantidad;		
				}
			$mytime=Carbon::now('America/Caracas');
			$detalle=new DetallesPedidos();
            $detalle->idpedido=$request->idpedido;
            $detalle->idarticulo=$request->idarticulo;
            $detalle->costoarticulo=$request->pcostoarticulo;
            $detalle->cantidad=$request->pcantidad;
            $detalle->descuento=0;
			$detalle->unidad=$unidad;
            $detalle->cntgrp=$cntgrp;
            $detalle->precio_venta=$request->pprecio_venta;
			 $detalle->fecha_emi=$mytime->toDateTimeString();	
            $detalle->save();
		$nvv=($request->pcantidad*$request->pprecio_venta);
		$venta=Pedidos::findOrFail($request->idpedido);
		$venta->total_venta=($venta->total_venta+$nvv);
		$venta->saldo=($venta->total_venta);
		$venta->montocomision=($venta->total_venta*($venta->comision/100));
		$venta->update();
		return Redirect::to('showpedido/'.$request->idpedido);
	}
		public function descargados(Request $request)
    { 		
			$rol=DB::table('roles')-> select('importarpedido','web')->where('iduser','=',$request->user()->id)->first();	
			//dd($rol);
	 if ($rol->web==1){
		 try {	
		
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			$client = new Client();	
			$response = $client->request('POST', 'http://creciven.com/api/pedidos-descargados?limite=50&empresa='.$empresa->codigo);		
			$datos= $response->getBody();
			$datos2=  json_decode($datos,false);          		 
			$datos3=$datos2->data;
			//dd($datos3);
			if(count($datos3)>0){
				foreach($datos3 as $art){	
					$cliente=DB::table('clientes')->select('nombre','id_cliente')-> where('id_cliente','=',$art->cliente_id)->first();							
					$arraynombre[] = $cliente->nombre;
				}
			}else{ $arraynombre[]=0; }
			
		} catch (Exception $e) {
           return Redirect::to('sininternet');
        }
		
		return view ('pedidos.descargados.index',["rol"=>$rol,"empresa"=>$empresa,"datos3"=>$datos3,"nombresc"=>$arraynombre]);
    } else { 
	return view("reportes.mensajes.noautorizado");
	}
	}
		public function bajarpedido($id)
	 {
		$user=Auth::user()->name;
      //  try {
		$client = new Client();	
		$response = $client->request('POST', 'http://pedidos.nks-sistemas.net/api/descargar-pedido?id='.$id);		
		$datos= $response->getBody();
		$datos2=  json_decode($datos,false);          		 
		$datos3=$datos2->data;
		//dd($datos2);
		$longitud = count($datos3);	
		$array = array();
			foreach($datos3 as $t){
			$arraycliente[] 	= $t->cliente_id;
			$arrayvend[] 		= $t->vendedor;
			$arraymonto[] 		= $t->total_pedido;
			$arraydiascre[] 	= $t->dias_credito;
			$arraycomi[] 		= $t->comision;
			$arrayarticulos[] 	= $t->articulos;	
			}
			

			for ($i=0;$i<$longitud;$i++){
				$venta=new Pedidos;
				$venta->idcliente=$arraycliente[$i];
				$venta->tipo_comprobante="PED";
				$venta->serie_comprobante="NE00";
					$contador=DB::table('pedidos')->select('idpedido')->limit('1')->orderby('idpedido','desc')->first();
					  if ($contador==""){$numero=0;}else{$numero=$contador->idpedido;}
					
				$venta->num_comprobante=($numero+1);
				$venta->total_venta=$arraymonto[$i];
				$mytime=Carbon::now('America/Caracas');
				$venta->fecha_hora=$mytime->toDateTimeString();
				$venta->fecha_emi=$mytime->toDateTimeString();
				$venta->impuesto='16';
				$venta->saldo=$arraymonto[$i];
				$venta->estado='Credito';	
				$venta->devolu='0';
				$venta->idvendedor=$arrayvend[$i];
				$venta->diascre=$arraydiascre[$i];
				$venta->comision=$arraycomi[$i];
				$venta->montocomision=(($arraymonto[$i])*($arraycomi[$i]/100));
				$venta->user=$user;
				$venta->pweb=1;
				$venta-> save();
				//del registro de articulo del pedido
				//$longart = count($arrayarticulos);
				
				$arr=json_decode( $arrayarticulos[$i],TRUE);  
				$longart=count($arr);
					//
							for ($j=0;$j<$longart;$j++){
						            $detalle=new DetallesPedidos();
									$articulos=Articulos::find($arr[$j]['idarticulo']);
									$detalle->idpedido=$venta->idpedido;
									$detalle->idarticulo=$arr[$j]['idarticulo']; 		
									$detalle->costoarticulo=(float)$arr[$j]['costo'];
									$detalle->cantidad=$arr[$j]['cantidad'];
									$detalle->unidad=$articulos->unidad;
									$detalle->cntgrp=1;
									$detalle->descuento=0;
									$detalle->precio_venta=$arr[$j]['precio'];
									$detalle->fecha=$mytime->toDateTimeString();	
									$detalle->fecha_emi=$mytime->toDateTimeString();	
									$detalle->save();
							}   						
			}

			  return Redirect::to('pedidos');
	}
	public function recibo($id){
	
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.tasa','v.idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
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

            return view("pedidos.pedido.recibo",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}	
public function recibo58pventa($id){
	
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.tasa','v.idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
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

            return view("pedidos.pedido.recibo58pventa",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
	public function recibo58p($id){
	
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.idpedido as idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idpedido','=',$id)
            -> first();
              $detalles=DB::table('detalle_pedido as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.nombre as articulo','a.iva','dv.cantidad','dv.descuento','dv.cntgrp','dv.precio_venta','a.unidad','a.peso')
            -> where ('dv.idpedido','=',$id)
              ->OrderBy($order,'asc')
			->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("pedidos.pedido.recibo58",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function recibopedido($id){
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			if ($empresa->orderart==1){$order="a.nombre";}else{$order="a.idarticulo";}
			$venta=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.idpedido as idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idpedido','=',$id)
            -> first();
            $detalles=DB::table('detalle_pedido as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.nombre as articulo','a.iva','dv.cantidad','dv.descuento','dv.cntgrp','dv.precio_venta','a.unidad','a.peso')
            -> where ('dv.idpedido','=',$id)
              ->OrderBy($order,'asc')
			->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("pedidos.pedido.recibopedido",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function recibobs($id){
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.tasa','v.idventa','v.fecha_hora','p.nombre','p.cedula','p.direccion','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.nombre as articulo','a.iva','dv.cantidad','dv.descuento','dv.precio_venta')
            -> where ('dv.idventa','=',$id)
            ->get();
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("pedidos.pedido.recibobs",["venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function tcartap(Request $request, $id){

			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();

			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.idventa','v.tasa','v.fecha_hora','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.idarticulo','a.nombre as articulo','a.iva','dv.unidad','dv.cantidad','dv.descuento','dv.precio','dv.precio_venta')
            -> where ('dv.idventa','=',$id)
            ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			$retencion=DB::table('retencionventas')-> where ('idFactura','=',$id)
            ->first();
			
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("pedidos.pedido.showp",["retencion"=>$retencion,"seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function fbs($id){
	//dd($id);
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			$venta=DB::table('venta as v')
			->join('formalibre as fl','fl.idventa','v.idventa')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.idventa','fl.idforma','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			//dd($venta);
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.unidad','a.codigo','a.iva','dv.cantidad','dv.descuento','dv.precio','dv.precio_venta')
            -> where ('dv.idventa','=',$id)
            ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("pedidos.pedido.formatobs",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function notabs($id){

			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.idventa','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			//dd($venta);
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.unidad','a.codigo','a.iva','dv.cantidad','dv.descuento','dv.precio_venta','dv.precio')
            -> where ('dv.idventa','=',$id)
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
			$venta=DB::table('venta as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
            -> select ('v.idventa','v.fecha_hora','v.fecha_emi','v.tasa','v.tasa','v.texe','v.base','v.total_iva','p.nombre','p.cedula','p.telefono','p.direccion','v.control','v.tipo_comprobante','v.serie_comprobante','v.num_comprobante','v.impuesto','v.estado','v.total_venta','v.devolu')
            ->where ('v.idventa','=',$id)
            -> first();
			//dd($venta);
            $detalles=DB::table('detalle_venta as dv')
            -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
            -> select('a.idarticulo','dv.idarticulo','a.nombre as articulo','dv.unidad','a.codigo','a.iva','dv.cantidad','dv.descuento','dv.precio_venta','dv.precio')
            -> where ('dv.idventa','=',$id)
            ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("pedidos.pedido.notads",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
public function repedidos(Request $request){

		$vendedor=DB::table('vendedores')->get();
		$rutas=DB::table('rutas')->get();
			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		$query=trim($request->get('vendedor'));
		if ($request->get('vendedor')){	
		$ruta=$request->get('ruta');
			if($ruta==0){ $c=">"; $idr=0; 
			$filtroruta="Todas Las Rutas";
			}else{$c="="; $idr=$ruta;
			$rut=DB::table('rutas')-> where('idruta','=',$idr)->first();
			$filtroruta=$rut->nombre;
			}
			$pedidos=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
			->join('vendedores as ve','ve.id_vendedor','=','v.idvendedor')
            -> select ('v.idpedido','v.fecha_hora','v.pweb','p.nombre','p.cedula','p.direccion','v.fecha_emi','v.num_comprobante','v.impuesto','v.devolu','v.estado','v.total_venta','ve.nombre as user')
            -> where ('v.idvendedor','=',$query)
            -> where ('p.ruta',$c,$idr)
			-> where ('v.impor','=',0)            
            -> where ('v.devolu','=',0)
            -> orderBy('v.idpedido','desc')
			->get();
			$ven=DB::table('vendedores')-> where('id_vendedor','=',$query)->first();
			$filtro=$ven->nombre;
			
				$valida=0;
		}
		else{
		
			$pedidos=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
			->join('vendedores as ve','ve.id_vendedor','=','v.idvendedor')
            -> select ('v.idpedido','v.fecha_hora','v.pweb','p.nombre','p.cedula','p.direccion','v.fecha_emi','v.serie_comprobante','v.num_comprobante','v.impuesto','v.devolu','v.estado','v.total_venta','ve.nombre as user')
            -> where ('v.impor','=',0)
           -> where ('v.devolu','=',0)
            -> orderBy('v.idpedido','desc')
			->get();		
			$filtro="Todos Vendedores";
			$filtroruta="Todas Las Rutas";
			$valida=0;
		}
		//
	     return view ('reportes.pedido.pedidoruta.index',["filtroruta"=>$filtroruta,"filtro"=>$filtro,"rutas"=>$rutas,"valida"=>$valida,"vendedor"=>$vendedor,"ventas"=>$pedidos,"searchText"=>$query,"empresa"=>$empresa]);
}
public function revisionpedidos(Request $request){

		$rol=DB::table('roles')-> select('revisionpedido')->where('iduser','=',$request->user()->id)->first();	
		if ($rol->revisionpedido==1){
		$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
		$vendedores=DB::table('vendedores')->get(); 
		$corteHoy = date("Y-m-d");
		  $query=trim($request->get('searchText'));
		  if (($query)==""){$query=$corteHoy; }
             $query2=trim($request->get('searchText2'));
            $query2 = date_create($query2);  
	
            date_add($query2, date_interval_create_from_date_string('1 day'));
            $query2=date_format($query2, 'Y-m-d');
			
		if ($request->get('vendedor')){	
		if($request->get('vendedor')==0){ $c=">";$v=0;	$filtro="Todos los Vendedores"; }
			else{ $c="=";$v=$request->get('vendedor'); $ven=DB::table('vendedores')-> where('id_vendedor','=',$query)->first();
			$filtro=$ven->nombre;	}
			$pedidos=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
			->join('vendedores as ve','ve.id_vendedor','=','v.idvendedor')
            -> select ('v.fechadevolu','v.userdevolu','v.idpedido','v.fecha_hora','v.pweb','p.nombre','p.cedula','p.direccion','v.fecha_emi','v.num_comprobante','v.impuesto','v.devolu','v.estado','v.total_venta','ve.nombre as user')
            -> where ('v.idvendedor',$c,$v)
			 -> whereBetween('v.fecha_emi', [$query, $query2])           
            -> where ('v.devolu','=',1)
            -> orderBy('v.idpedido','desc')
			->get();
									
		}
		else{		
			$pedidos=DB::table('pedidos as v')
            -> join ('clientes as p','v.idcliente','=','p.id_cliente')
			->join('vendedores as ve','ve.id_vendedor','=','v.idvendedor')
            -> select ('v.fechadevolu','v.userdevolu','v.idpedido','v.fecha_hora','v.pweb','p.nombre','p.cedula','p.direccion','v.fecha_emi','v.serie_comprobante','v.num_comprobante','v.impuesto','v.devolu','v.estado','v.total_venta','ve.nombre as user')
          -> whereBetween('v.fecha_emi', [$query, $query2])
           -> where ('v.devolu','=',1)
            -> orderBy('v.idpedido','desc')
			->get();		
			$filtro="Todos Vendedores";		
		}
		//
	     return view ('reportes.pedido.revision.index',["filtro"=>$filtro,"vendedor"=>$vendedores,"ventas"=>$pedidos,"searchText"=>$query,"searchText2"=>$query2,"empresa"=>$empresa]);
		}
		else { 
	return view("reportes.mensajes.noautorizado");
	}
		 }
public function pedidoanul($id){

			$empresa=DB::table('empresa')-> where('idempresa','=','1')->first();
			    $venta=DB::table('pedidos as pe')
    -> join ('clientes as p','pe.idcliente','=','p.id_cliente')
	->join('vendedores as v','v.id_vendedor','=','pe.idvendedor')
    -> select ('pe.descuento','v.nombre as nombrev','pe.idcliente','pe.idpedido','pe.fecha_hora','p.nombre',DB::raw('CONCAT(p.codpais,p.telefono) as telefono'),'p.cedula','p.direccion','p.tipo_precio','pe.tipo_comprobante','p.limitecre','pe.serie_comprobante','pe.num_comprobante','pe.impuesto','pe.estado','pe.total_venta','pe.devolu')
    ->where ('pe.idpedido','=',$id)
    -> first();
			//dd($venta);
         $detalles=DB::table('detalle_pedido as dv')
    -> join('articulos as a','dv.idarticulo','=','a.idarticulo')
    -> select('a.nombre as articulo','dv.cantidad','dv.unidad','dv.cntgrp','dv.descuento','dv.iddetalle_pedido','a.idarticulo','a.iva','dv.precio_venta','dv.precio','a.costo',DB::raw('(a.stock-a.apartado) as stock'),'a.peso')
    -> where ('dv.idpedido','=',$id)
    ->get();
			
			$recibo=DB::table('recibos as r')-> where ('r.idventa','=',$id)
            ->get();
			$seriales=DB::table('seriales as se')-> where ('se.idventa','=',$id)
            ->get();
			//dd($seriales);
			$recibonc=DB::table('mov_notas as mov')-> where ('mov.iddoc','=',$id)-> where ('mov.tipodoc','=',"FAC")
            ->get();

            return view("reportes.pedido.revision.show",["seriales"=>$seriales,"venta"=>$venta,"recibos"=>$recibo,"recibonc"=>$recibonc,"empresa"=>$empresa,"detalles"=>$detalles]);
}
}
