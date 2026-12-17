@extends ('layouts.master')
@section ('contenido')
<?php
$fserver=date('Y-m-d');
$nivel=Auth::user()->nivel;
$fecha_a=$empresa->fechavence;
function dias_transcurridos($fecha_a,$fserver)
{
$dias = (strtotime($fecha_a)-strtotime($fserver))/86400;
//$dias = abs($dias); $dias = floor($dias);
return $dias;
}
$vencida=$cntvend=$cntcli=0;
if (dias_transcurridos($fecha_a,$fserver) < 0){
  $vencida=1;
  echo "<div class='alert alert-danger'>
      <H2>LICENCIA DE USO DE SOFTWARE VENCIDA!!!</H2> contacte su Tecnico de soporte.
      </div>";
};
$ceros=5;
function add_ceros($numero,$ceros) {
  $numero=$numero+1;
$digitos=strlen($numero);
  $recibo=" ";
  for ($i=0;$i<8-$digitos;$i++){
    $recibo=$recibo."0";
  }
return $insertar_ceros = $recibo.$numero;
};
$cntvend=count($vendedores);
$cntcli=count($personas);
$idv=0;
$count = 0;
?>  
   @foreach ($contador as $p)
		<?php  $idv=$p -> idventa; ?>
		<option style="display: none">{{$p -> idventa}} </option> 
	@endforeach
		
	<div class="row" style="background-color:#f3f4f4"> 
	@include('proveedores.pagar.modalmonedas')
		<div class="col-lg-2 col-md-2 col-sm-3 col-xs-12">
			<h3>Nueva Venta</h3><li>
    <a href="{{ route('visor') }}">
        <i class="fa fa-barcode text-green"></i> <span>Visor de Precios</span>
    </a>
</li>
			<button type="button" > <a id="calculo" href="" data-target="#modal_tasas" data-toggle="modal"> Referencia Monetaria </a></button>
			@include('ventas.venta.modal_tasas')
			@include('ventas.venta.modalcliente')
			@include('ventas.venta.modaldscto')
			<input type="hidden" value="{{$empresa->tc}}" id="valortasa" name="tc"></input>
			<input type="hidden" value="{{$empresa->peso}}" id="valortasap" name="peso"></input>
			<input type="hidden" value="{{$empresa->fl}}" id="usafl" ></input>
			<input type="hidden" value="{{$empresa->nlineas}}" id="nlineas" ></input>
			<input type="hidden" value="{{$empresa->facfiscalcredito}}" id="faccredito" ></input>
			<input type="hidden" value="{{$empresa->tasadif}}" id="tasadif" ></input>
			<input type="hidden" value="{{$rol->factsinexis}}" id="factsinexis" ></input>
			<input type="hidden" value="{{$empresa->claveauto}}" id="claveaut" ></input>
			<input type="hidden" value="{{$rol->cargarapida}}" id="cargarapida" ></input>
        </div>
			<div class="col-lg-2 col-md-2 col-sm-3 col-xs-12">
			<h4 id="nombrevendedor"></h4>
				<div class="form-group">
					<label for="tipo_precio">Vendedor</label> <?php if($cntvend==0){ echo "<span class='text-danger'>Debe Registrar Vendedor¡¡</span>";} ?> <br>
            			<select name="vpedido" id="vpedido" class="form-control">
            				@foreach ($vendedores as $cat)
            				<option value="{{$cat->id_vendedor}}_{{$cat->comision}}">{{$cat->nombre}}</option>
            				@endforeach
            			</select>            			
            	</div>
		</div>		
			<div class="col-lg-1 col-md-1 col-sm-1 col-xs-12" align="center">	<label for="tipo_precio">Saldo </label> </br>
			<span class="badge bg-yellow"><label id="cxc" style="font-size: 15px" >0</label></span>
			<input type="hidden" value="{{$cxcc}}" id="cxccli" ></input>
			</div>
		<div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">
			<div class="small-box bg-green">
				<div class="inner">
					<h1 id="muestramonto" align="center"><sup style="font-size: 25px"><?php ?>$   0.00</sup></h1>
				</div>            
            </div>
		</div>
		<div class="col-lg-4 col-md-4 col-sm-4 col-xs-6">
			<div class="small-box bg-blue">
				<div class="inner">
					<h1 id="muestramontobs" align="center"><sup style="font-size: 25px"><?php ?>Bs   0.00</sup></h1>
				</div>            
            </div>
		</div>
    </div>
	<form action="{{route('guardarventa')}}" method="POST" id="formventa" enctype="multipart/form-data" >         
        {{csrf_field()}}
            <div class="row" style="background-color:#edefef">
                <div class="col-lg-4 col-md-4 col-sm-4 col-xs-12">
                    <div class="form-group">
						<input type="hidden" value="{{$empresa->tc}}" id="valortasa" name="tc" class="form-control">
						<input type="hidden" value="{{$empresa->peso}}" id="valortasap" name="peso" class="form-control">
                    		 <input type="hidden" value="" id="nvendedor" name="nvendedor" class="form-control">
						<label for="cliente">Cliente <a href="" data-target="#modalcliente" data-toggle="modal"><span class="label label-success"> <i class="fa fa-fw  fa-user-plus "> </i></span></a></label><?php if($cntvend==0){ echo "<span class='text-danger'>Debe Registrar Cliente¡¡</span>";} ?>
                    	<select name="id_cliente" id="id_cliente" class="form-control selectpicker" data-live-search="true" autofocus>						
                           @foreach ($personas as $per)
                           <option value="{{$per -> id_cliente}}_{{$per -> tipo_precio}}_{{$per -> comision}}_{{$per -> nombrev}}_{{$per -> tipo_cliente}}_{{$per->limitecre}}_{{$per->diascredito}}">{{$per -> cedula}}-{{$per -> nombre}}</option> 
                           @endforeach
                        </select>
						<input type="hidden" value="" id="tipocli" name="tipocli">
						<input type="hidden" value="" id="limitcre" name="limitcre">
                    </div>
				
                </div>
				<div  class="col-lg-8 col-md-8 col-sm-8 col-xs-12">
					<table><tr>@php if($rol->docFiscal==1){ @endphp<td>	<div class="form-group">
						<label for="serie_comprobante">Tipo</label>
						<div class="form-group">					
            			<select name="tipo_comprobante" class="form-control">           		
            				<option value="docFiscal">Factura</option>
            				<option value="FAC">Nota</option>
            			</select>            			
						</div>
					</div></td>@php } @endphp<td>	<div class="form-group">
						<label for="serie_comprobante">Fecha Emision </label>
							<input type="date" name="fecha_emi" <?php if ($nivel=="L"){?> readonly <?php }  ?>  id="fecha_emi" value="<?php echo $fserver;?>" class="form-control control-sm">
						</div></td><td><div class="form-group">
							<label for="serie_comprobante">#Control</label>
							<input type="hidden" style="background-color:#edefef" name="serie_comprobante"  value="{{$empresa->serie}}" size="5" class="form-control"> 
							<input type="text" style="background-color:#edefef" name="control" value="00-" maxlength="10" size="8" class="form-control" placeholder="Num de Control" > 
						</div>	</td><td>	<div class="form-group">
							<label for="num_comprobante">Documento</label>
						 <input type="text" name="num_comprobante" style="background-color:#edefef"value="<?php echo add_ceros($idv,$ceros); ?>" class="form-control" placeholder="numero del comprobante" > 
						</div></td><td><div class="form-group">
							<label for="comision">Comision</label>
						 <input type="number" name="comision" style="background-color:#edefef" id="comision"  value=""  min="0" class="form-control" placeholder="%" >
							</div></td>
							<td><div class="form-group">
							<label for="comision">Credito</label>
						 <input type="number" name="credito" style="background-color:#edefef" id="credito"  value="" min="0" step="1" class="form-control" placeholder="Credito" >
							</div></td></tr>
					</table>		
				</div>	
            </div>
            <div class ="row" id="divarticulos" style="display: true">
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12">
					<div class="form-group">
						 <label>Articulos </label> <i class="fa fa-fw fa-refresh" id="refresh"></i></br>
						 <input type="text" id="buscador_articulo" class="form-control" placeholder="Escribe el nombre o código del producto..." autocomplete="off">
						
						<div id="sugerencias_articulos" class="list-group" style="position: absolute; width: 100%; z-index: 9999; max-height: 250px; overflow-y: auto; display: none;"></div>
						<div id="list_articulos"  style="display: none">
						<select name="pidarticulo"  id="pidarticulo" class="form-control selectpicker" data-live-search="true" >
						  <option value="5000" selected="selected">Seleccione Articulo..</option>
						 @foreach ($articulos as $articulo)
						 <?Php if($empresa->tasadif > 0){ $preciom=number_format(($articulo -> precio_promedio *((100-$empresa -> tasadif)/100)), 2,',','.');}else{ $preciom=$articulo -> precio2;} ?>
						  <option value="{{$articulo -> idarticulo}}_{{$articulo -> stock}}_{{$articulo -> precio_promedio}}_{{$articulo -> precio2}}_{{$articulo -> costo}}_{{$articulo -> iva}}_{{$articulo->serial}}_{{$articulo->fraccion}}_{{$articulo->precio3}}_{{$articulo->usagrupo}}">{{$articulo -> articulo}} | {{$articulo -> precio_promedio}} | {{$preciom}}</option>
						 @endforeach
						  </select>
						  </div>
                    </div>
				</div>
				<div class="col-lg-2 col-md-2 col-sm-2 col-xs-12">
                    <div class="form-group">
                        <label for="cantidad">Cantidad</label>
                        <input type="number" name="pcantidad" id="pcantidad" min="0.001"  class ="form-control" placeholder="Cantidad">
                    </div>
                </div>
				<div class="col-lg-1 col-md-1 col-sm-1 col-xs-12">
                    <div class="form-group">
                        <label for="stock">Stock</label>
                        <input type="text"  name="pstock" id="pstock"  class ="form-control" disabled placeholder="Stock">
                    </div>
				</div>
				<div class="col-lg-2 col-md-2 col-sm-2 col-xs-12">
                    <div class="form-group">
                        <label for="precio_venta">Precio venta <?php if ($rol->cambiarprecioventa==1){?><i class="fa-solid fa-money-check-dollar" style="display: none" id="changeprice"></i> <?php }else{?><i  id="changeprice"></i> <?php }  ?><span id="nprecioventa"></span></label>
                        <input type="number" name="pprecio_venta" id="pprecio_venta"  min="0.01" class ="form-control" placeholder="Precio de Venta" <?php if ($rol->cambiarprecioventa==0){?> echo "disabled" <?php }  ?> >
                    </div>
				</div>
				<div class="col-lg-2 col-md-2 col-sm-2 col-xs-12">
                    <div class="form-group">
                        <label for="descuento">Descto. %</label>
                        <input type="number" value="0" name="pdescuento" id="pdescuento" class ="form-control" placeholder="Descuento" min="0">
                        <input type="hidden" value="0" name="pcostoarticulo" id="pcostoarticulo"  class ="form-control" >
                    </div>
				</div>
				<div class="col-lg-2 col-md-2 col-sm-2 col-xs-12">
                    <div class="form-group">
						<label>&nbsp;</label>		
						@if($rol->crearventa==1)
					 	<button type="button" onmouseover="this.style.color='blue';" onmouseout="this.style.color='grey';"  id="bt_add" class="form-control" <?php if($vencida==1){?>style="display: none"<?php }?> > <i tabindex="1" class="fa fa-fw fa-plus-square"></i> </button>
						@endif
					</div>
				</div>
				<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
					<div class="table-responsive">
					  <table id="detalles" width="100%">
						  <thead style="background-color: #A9D0F5">
								<th>Supr</th>
								<th>Articulo</th>
								<th>Cantidad</th>
								<th align="center">Precio</th>
								<th>Descto.  <i <?php if ($rol->aplidescuento==1){ echo "style='display: none'"; } ?> id="vdescuento" alt="Aplicar descuento" class="fa-solid fa-percent"></i></th>
								<th>Precio Venta</th> 
								<th>SubTotal</th>
							
						  </thead>
						  <tfoot style="background-color: #A9D0F5"> 
						  <th colspan="2">Total items: <span id="item">0</span> 
						 <!--  <div class="btn-group">
                        <button type="button" class="btn btn-default btn-flat">
                         <a href="javascript:recalcularfac('3');">P1</a>
                        </button>
                        <button type="button" class="btn btn-default btn-flat">
                         <a href="javascript:recalcularfac('4');">P2</a>
                        </button>
                        <button type="button" class="btn btn-default btn-flat">
                         <a href="javascript:recalcularfac('8');">P3</a>
                        </button>
                      </div> -->
						  </th>
	
							  <th><input type="hidden" readonly  name="totalexe" id="texe"><input type="hidden" readonly  name="exe_bs" id="exe_bs"></th>
							  <th><input type="hidden"  readonly  name="total_iva" id="total_iva"><input type="hidden"  readonly  name="iva_bs" id="iva_bs"></th> 
							  <th><input type="hidden"  readonly name="totalbase" id="totalbase"><input type="hidden"  readonly name="base_bs" id="base_bs"><input type="hidden"  readonly name="total_bs" id="total_bs"></th>
							  <th colspan="2" align="right"><h4 id="total" align="right">$.  0.00</h4><input type="hidden" name="total_venta" id="total_venta"></th>
							 
							  </tfoot>
						  <tbody></tbody>
						</table>
					</div>
				</div>
					<div class="col-lg-6 col-md-6 col-sm-6 col-xs-6"  align="left">
				  <div class="form-group"></br>
	<p><b>Base Imp.:</b> <span id="vtotalbase">0 Bs.</span> <b>IVA:</b> <span id="vtotal_iva">0 Bs.</span> <b>Exento:</b> <span id="vtexe">0 Bs.</span> 
	</p>

					</div>
				</div>
				<div class="col-lg-6 col-md-6 col-sm-6 col-xs-6"  id="botones"  align="right">
				  <div class="form-group"></br>
						<button class="btn btn-primary" id="guardar" type="button" accesskey="l">Tota<u>l</u>izar</button>
						<button class="btn btn-danger" type="button"  id="btncancelar">Cancelar</button>

					</div>
				</div>
			</div> 
			@include('ventas.venta.modalseriales')			
			<div class ="row" id="divdesglose" style="display: none">
				<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
        <div style="width: 110px;" class="hidden-xs"></div>

        <h3 style="margin: 0; text-align: center; flex: 1;">
            TOTAL <input type="number" id="divtotal" value="" disabled>
            <span id="pasapago" title="haz click para hacer cobro total">RESTA</span>
            <input type="number" id="resta" disabled value="">
            <?php if ($rol->aplidescuento == 1) { ?>
                <a id="linkdscto" href="" data-target="#modaldscto" data-toggle="modal">
                    <i class="fa-solid fa-percent"></i>
                </a>
            <?php } ?>
            <input type="hidden" name="tdeuda" id="tdeuda" value="">
        </h3>
		@if($rol->ajustasaventa==1)
        <a href="#" data-target="#modalm" data-toggle="modal" class="btn btn-warning btn-xs">
            <i class="fa fa-refresh"></i> Act. Tasas
        </a>
		@endif
    </div>
</div>
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12">
					<div class="form-group">
					<select name="pidpago" id="pidpago" class="form-control">
					<option value="100" selected="selected">Selecione...</option>
					@foreach ($monedas as $m) <?php $count++; ?>
					 <option id="vm<?php echo $count; ?>" value="{{$m-> idmoneda}}_{{$m->tipo}}_{{$m->valor}}">{{$m -> nombre}}</option> 
					@endforeach
					</select>
					</div>
				</div>
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12">
					<div class="form-group">
					<input type="number" class="form-control" name="pmonto" id="pmonto" placeholder="Esperando Seleccion"  min="1" step="0.01">
					</div>
				</div>
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12">
					<div class="form-group">
					<input type="text" name="preferencia" class="form-control" id="preferencia" onchange="conMayusculas(this);" placeholder="Referencia...">
					</div>
				</div>
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12">
					<div class="form-group">
					<button type="button" id="bt_pago" class="form-control" > <i class="fa fa-fw fa-plus-square"></i> </button>
					</div>
				</div>
				<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
					<div class="table-responsive">
						<table id="det_pago" class="table table-striped table-bordered table-condensed table-hover">
						  <thead style="background-color: #54b279">
							  <th>Supr</th>
							  <th width="15%">Tipo</th>
							   <th width="15%">Monto</th>
							  <th>Monto $</th>
							  <th>Referencia</th>

						  </thead>
							<tfoot> 
							<th colspan="2"><span id="mdesapli" style="display: none"></span></th>
							   <th></th>
							  <th><h3>Total $</h3></th>
							  <th><h3 id="total_abono">$.  0.00</h3></th><input type="hidden" name="totala" id="totala" value="0.00">
							  <input type="hidden" class="form-control"  name="mdsctoventa" id="mdsctoventa">
							  </tfoot>
							<tbody></tbody>
						</table>
					</div>
				</div>
		

					<div class="col-lg-4 ol-md-4 col-sm-6 col-xs-6"  align="left" id="formato">
					<select name="formato" class="form-control">
    <option value="tcarta" <?php if($empresa->formatofac=="tcarta"){ echo "selected"; } ?>>📄 Carta</option>
    <option value="tnotabs" <?php if($empresa->formatofac=="tnotabs"){ echo "selected"; } ?>>📝 Nota Bs</option>
    <option value="tnotads" <?php if($empresa->formatofac=="tnotads"){ echo "selected"; } ?>>💵 Nota $</option>
    <option value="tnota2ds" <?php if($empresa->formatofac=="tnota2ds"){ echo "selected"; } ?>>💲 Nota2 $</option>
    <option value="recibo" <?php if($empresa->formatofac=="recibo"){ echo "selected"; } ?>>🧾 Ticket 80</option>
    <option value="recibo58" <?php if($empresa->formatofac=="recibo58"){ echo "selected"; } ?>>🧾 Ticket 58</option>
    <option value="recibobs" <?php if($empresa->formatofac=="recibobs"){ echo "selected"; } ?>>🎟️ Ticket Bs</option>
</select>					
								</div>
					<div  class="col-lg-4 ol-md-4 col-sm-6 col-xs-6" align="right" style="display: none" id="cfl">
						<?php if($empresa->fl==1){?>		¿ Forma Libre ? <input type="checkbox" id="convertir" name="convertir" />		<?php } ?>					
								</div>
						<div class="col-lg-4 ol-md-4 col-sm-12 col-xs-12" align="right">
						<button type="button" class="btn btn-danger" id="regresar" data-dismiss="modal">Cancelar</button>
						<input name="_token" value="{{ csrf_token() }}" type="hidden" ></input>
						<button type="button" id="procesa" class="btn btn-primary" ><u>P</u>rocesar</button>
						<div style="display: none" id="loading">  <img src="{{asset('img/sistema/loading30.gif')}}"></div>
				
				</div>
				</div>	
				 
				</form>
			</div>
					  
@push ('scripts')
<script>
$(document).ready(function(){
	function filtrarSubrutas() {
		var rutaSeleccionada = $('#idruta').val();
	
	// Ocultar todas las opciones excepto la opción por defecto
		$('#idsubruta option').each(function(){
		var rutaPadre = $(this).data('ruta');
	
			if (rutaPadre == rutaSeleccionada) {
					$(this).show().prop('disabled', false);
				} else if ($(this).val() !== "") {
					$(this).hide().prop('disabled', true);
				}
			});

			// Si el cliente no tiene subruta guardada o si cambió de ruta, se deselecciona la inválida
			var subrutaValida = $('#idsubruta option[value="' + $('#idsubruta').val() + '"]').is(':enabled');
			if (!subrutaValida) {
				$('#idsubruta').val("");
			}
		}

				// Ejecutar al cargar la página
		filtrarSubrutas();

		// Ejecutar cuando el usuario cambie la Ruta principal
		$('#idruta').change(function(){
			filtrarSubrutas();
		});
	$('[data-widget="pushmenu"]').PushMenu('collapse');
	$('[data-mask]').inputmask();
	
	//de la opcion de busqueda
	$('#buscador_articulo').on('keydown', function(e) {
    if (e.key === 'Enter' || e.keyCode === 13) {
        e.preventDefault(); // Evita el envío del formulario o recarga
        
        // Opcional: Si quieres que al presionar Enter seleccione automáticamente 
        // la primera sugerencia de la lista flotante:
        var primeraSugerencia = $('#sugerencias_articulos .seleccionar-sugerencia').first();
        if (primeraSugerencia.length > 0) {
            primeraSugerencia.click();
        }
    }
});
$('#buscador_articulo').on('keyup', function(e) {
    var texto = $(this).val().toLowerCase();
    var contenedor = $('#sugerencias_articulos');
    
    if (texto.length < 2) {
        contenedor.hide().empty();
        return;
    }

    var htmlSugerencias = '';
    
    // Recorremos las opciones del select oculto original
    $('#pidarticulo option').each(function() {
        var optionText = $(this).text();
        var optionVal = $(this).val(); 

        if (optionVal !== '5000' && optionText.toLowerCase().includes(texto)) {
            htmlSugerencias += '<button type="button" class="list-group-item list-group-item-action seleccionar-sugerencia" data-val="' + optionVal + '">' + optionText + '</button>';
        }
    });

    if (htmlSugerencias !== '') {
        contenedor.html(htmlSugerencias).show();
    } else {
        contenedor.hide().empty();
    }
});

// 2. Cuando el usuario hace clic en una sugerencia de la lista
$(document).on('click', '.seleccionar-sugerencia', function() {
    var valorSeleccionado = $(this).data('val');
    var textoCompleto = $(this).text();
	$('#buscador_articulo').val(textoCompleto);
    // Asignamos el valor al select oculto original
    $('#pidarticulo').val(valorSeleccionado);
    
    // Ocultamos las sugerencias y limpiamos el buscador
    $('#sugerencias_articulos').hide().empty();
    //$('#buscador_articulo').val('');

    // LLAMAMOS DIRECTAMENTE A TU FUNCIÓN AGREGAR EXISTENTE
    mostrarvalores();

});

// 3. Opcional: Cerrar las sugerencias si hace clic fuera
$(document).click(function(e) {
    if (!$(e.target).closest('#buscador_articulo, #sugerencias_articulos').length) {
        $('#sugerencias_articulos').hide();
    }
});
	//de la busqueda en input
	document.getElementById('pcantidad').addEventListener('keypress',function(e){ validar(e); });	
	document.getElementById('pprecio_venta').addEventListener('keypress',function(e){ validarno(e); });	
	document.getElementById('pdescuento').addEventListener('keypress',function(e){ validarno(e); });	

	var count =document.getElementById('id_cliente').options.length;
	if(count ==1 ){
		dato=document.getElementById('id_cliente').value.split('_');
		var comi= dato[2];
		var vendedor= dato[3];
		$("#tipocli").val(dato[4]);
		$("#limitcre").val(dato[5]);
		var ms=	$("#cxccli").val();
		$("#cxc").html("$: " + parseFloat(ms).toFixed(2));
		$("#comision").val(comi);
		$("#credito").val(dato[6]);
		
		$("#nvendedor").html("<strong>Vendedor:</strong> "+ vendedor);
		$("#nvendedor").val(vendedor);
				if ($("#tipocli").val()==1){		
		document.getElementById('procesa').style.display="none"; } 
		}else{
		
		$("#id_cliente")
		.append( '<option value="0" selected>Seleccione Cliente.</option>')
		.selectpicker('refresh');
		}
	 document.getElementById('bt_pago').style.display="none";
    $('#bt_add').click(function(){
		if($("#id_cliente").val()==0){
			  toastr.error('¡Debe seleccionar un cliente para el Documento!.');
			  limpiar();
		}else{
			agregar();
		} 
	});
	$('#vpedido').change(function(){
		dato=document.getElementById('vpedido').value.split('_');
      var comi= dato[1];
      $("#comision").val(comi);
	  $("#nvendedor").val(dato[0]);
	});
	$("#pcantidad").change(function(){		
	   datosarticulo=document.getElementById('pidarticulo').value.split('_');
	  var fraccion_art=datosarticulo[7];
	 // alert('change');
	  var cntventa=$("#pcantidad").val();
	var nf=parseFloat(fraccion_art*100);
	var ncnt=parseFloat(cntventa*100);
	  if(Number.isInteger(ncnt/nf) == false ){
		  alert('La Cantidad indicada no es divisible en la Fraccion del Articulo');
		  $("#pcantidad").val(fraccion_art);
	  }
    });
	$("#pcantidad").keydown(function(e) {
	//	alert('keydown');
    // fracción del artículo
    var datosarticulo = document.getElementById('pidarticulo').value.split('_');
    var fraccion_art = parseFloat(datosarticulo[7]);

    // Si no hay una fracción válida, no hacemos nada
    if (isNaN(fraccion_art) || fraccion_art <= 0) return;

    var valorActual = parseFloat($(this).val()) || 0;
    var tecla = e.key;
    var code = e.which || e.keyCode;

    // 2. Detectar Tecla "+" (Suma)
    if (tecla === "+" || code === 107 || code === 187) {
        e.preventDefault();
        var nuevoValor = (valorActual + fraccion_art).toFixed(2);
        $(this).val(parseFloat(nuevoValor)).trigger('change');
    }

    // 3. Detectar Tecla "-" (Resta)
    if (tecla === "-" || code === 109 || code === 189) {
        e.preventDefault();
        var nuevoValor = (valorActual - fraccion_art).toFixed(2);
        
        // Evitar que la cantidad sea menor a la fracción mínima o cero
        if (nuevoValor >= fraccion_art) {
            $(this).val(parseFloat(nuevoValor)).trigger('change');
        } else {
            $(this).val(fraccion_art).trigger('change');
        }
    }
});
	$('#pasapago').click(function(){
		datosbanco=$("#pidpago").val();
		if(datosbanco==100){
		alert('¡Debe seleccionar un tipo de Pago!');}
		else{ $("#pmonto").val($("#resta").val());
		document.getElementById('bt_pago').style.display=""; 
		$("#preferencia").focus();}
	});
	
	$("#pidpago").change(mediopago);
	$('#bt_pago').click(function(){		
		agregarpago();
	});
	$('#btncloseserial').click(function(){		
	$(".accionada").fadeOut("fast");
	});
	$('#closemodal').click(function(){		
	 $("#formulariocliente")[0].reset();
	});
    $('#procesa').click(function(){	  
		limit= $("#limitcre").val();
		cxccli= $("#cxccli").val();
		clave= $("#claveaut").val();
		abono= $("#totala").val();
        tv= $("#total_venta").val();
		rest= $("#resta").val();
		var t1=parseFloat(abono);
		if(limit==0){ limit=parseFloat(rest)+parseFloat(cxccli)+1;}
		if(rest <= 0){
		document.getElementById('loading').style.display=""; 
		document.getElementById('procesa').style.display="none"; 
		document.getElementById('regresar').style.display="none"; 
		document.getElementById('formventa').submit();
		}else{
			var valicxc=parseFloat(rest)+parseFloat(cxccli);
		if (valicxc > limit){
(async () => {
  const { value: password } = await Swal.fire({
    title: "Limite de Credito Excedido",
    input: "password",
    inputLabel: "Ingrese Clave de Autorizacion",
    inputPlaceholder: "Ingrese Clave",
    inputAttributes: {
      maxlength: "15",
      autocapitalize: "off",
      autocorrect: "off"
    }
  });
  if (password==clave) {
		document.getElementById('loading').style.display=""; 
		document.getElementById('procesa').style.display="none"; 
		document.getElementById('regresar').style.display="none"; 
		document.getElementById('formventa').submit(); 
  } else {
    Swal.fire('Clave Incorrecta');
  }
})();
		}else{
		document.getElementById('loading').style.display=""; 
		document.getElementById('procesa').style.display="none"; 
		document.getElementById('regresar').style.display="none"; 
		document.getElementById('formventa').submit(); 

		}
		}
    })
    $('#guardar').click(function(){
		limpiar();
		var auxmonto=$("#divtotal").val();
		auxmonto=parseFloat(auxmonto.replace(/,/g, ""))
                    .toFixed(2);
		$("#resta").val(auxmonto);
		$("#divtotal").val(auxmonto);
		$('#divarticulos').fadeOut("fast");
		if ($("#tipocli").val()==1){		
		document.getElementById('procesa').style.display="none"; } 
		$('#divdesglose').fadeIn("fast");
		if($("#faccredito").val()==1){
			document.getElementById('cfl').style.display="";
		}
		prepararMontosSeniat();
		$("#pidpago").focus();
    })
	$('#calculo').click(function(){
		var tventa=$("#total_venta").val(); 	//alert(tventa);
			auxtventa=parseFloat(tventa.replace(/,/g, ""))
                    .toFixed(2);
                   // .toString()
                    //.replace(/\B(?=(\d{3})+(?!\d))/g, ",");	
					//alert(auxtventa); 
					//alert(auxtventa);
		var mon_tasa=($("#valortasa").val()*auxtventa);
		var mon_tasap=($("#valortasap").val()*auxtventa);
		$("#dvb").html(auxtventa.toLocaleString('de-DE', { style: 'decimal',  decimal: '2' }));
		$("#dvd").html(mon_tasa.toLocaleString('de-DE', { style: 'decimal',  decimal: '2' }));
		$("#dvp").html(mon_tasap.toLocaleString('de-DE', { style: 'decimal',  decimal: '2' }));
	})
    $('#regresar').click(function(){	
		pagototal=0;	 $("#resta").val($("#total_venta").val());
	   $("#total_abono").text("0.0");
	   $("#tdeuda").val($("#total_venta").val());
	   $("#total").val(0);
	   $("#mdsctoventa").val(0);
	   $("#totala").val(0);
	   $("#modo").val('0');
	    $("#total_iva").val(0);
       $('#divdesglose').fadeOut("fast");
       $('#divarticulos').fadeIn("fast");
		for(var i=0;i<10;i++){
		$("#filapago" + i).remove(); acumpago[i]=0;}
		document.getElementById('linkdscto').style.display="";	
		document.getElementById('mdesapli').style.display="none";	
	})
   $('#btncancelar').click(function(){
		$('#detalles tbody').empty();   
		cont = 0;
		contl = 0;

		total = 0;
		totalbase = 0;
		totaliva = 0;
		totalexe = 0;

		base = [];
		subiva = [];
		subexe = [];
		subtotal = [];
		artventa = [];
		stcventa = [];
		var ceros = "0.00";

    // campos visibles
    $("#total").html(" $ : " + ceros);          
    $("#muestramonto").html(" $ : " + ceros);
    $("#muestramontobs").html(" Bs : " + ceros);
    
    $("#divtotal").val(ceros);
    $("#tdeuda").val(ceros);
    $("#resta").val(ceros);
    
    $("#texe").val(ceros); 
    $("#vtexe").html(ceros);
    
    $("#totalbase").val(ceros); 
    $("#vtotalbase").html(ceros);
    
    $("#total_iva").val(ceros); 
    $("#vtotal_iva").html(ceros);
    
    $("#total_venta").val(ceros);
	$("#botones").hide();


    // Opcional: un aviso visual sutil
    toastr.warning('Operación cancelada. Documento reiniciado.');
   /*
	var tabla = document.getElementById('detalles');
	var totalFilas = tabla.rows.length;
   	totalexe=0;
	totaliva=0;totalbase=0;
		total=0; 
		$("#total").html(" $  : " + total.toLocaleString('de-DE', { style: 'decimal',  decimal: '3' }));			  
	    $("#muestramonto").html(" $  : " + total.toLocaleString('de-DE', { style: 'decimal',  decimal: '3' }));
		$("#muestramontobs").html(" Bs  : " + total.toLocaleString('de-DE', { style: 'decimal',  decimal: '2' }));       
	   $("#divtotal").val(total);
	    $("#resta").val(total);
		$("#tdeuda").val(total);
		$("#totalbase").val(total); 
		$("#totalexe").val(total); 
		$("#total_iva").val(total);
        $("#total_venta").val(total);
		$("#vtotalbase").html("0 Bs."); 
		$("#vtexe").html("0 Bs.");
		$("#vtotal_iva").html("0 Bs.");
		for(var i=0;i<totalFilas;i++){
		$("#fila" + i).remove(); subtotal[i]=0; subiva[i]=0; base[i]=0; subexe[i]=0; }*/
    })
	// registro el cliente nuevo
	document.getElementById('Cenviar').style.display="none";	
	$("#Cenviar").on("click",function(){ 
	if(($("#codpais").val()!= "")&($("#telefono").val()!= "")&($("#direccion").val()!= "") ){
		document.getElementById('Cenviar').style.display="none";	
         var form1= $('#formulariocliente');
         var url1 = '{{route("almacenacliente")}}';
         var data1 = form1.serialize();
		vl=0;
		$.post(url1,data1,function(result){  
	    var resultado=result;
          console.log(resultado);	
        var id=resultado[0].id_cliente;  
        var nombre=resultado[0].nombre; 
		var ced=resultado[0].cedula; 		
        var tp=resultado[0].tipo_precio; 
		var idve=resultado[0].comision; 
		var nv=resultado[0].nombrev; 
		var tpc=resultado[0].tipo_cliente; 	
		var limit=resultado[0].limitecre; 	
		var credito=resultado[0].diascredito; 	
			$("#id_cliente")
			.append( '<option value="'+id+'_'+tp+'_'+idve+'_'+nv+'_'+tpc+'_'+limit+'_'+credito+'" selected >'+ced+'-'+nombre+'</option>')
			.selectpicker('refresh');	
			//$('.bootstrap-select .filter-option').text(ced+'-'+nombre)			
			$('select[name=id_cliente]').change();
			mostrarcomision();
			 alert('Cliente Registrado con exito');
			 $("#formulariocliente")[0].reset();
			
        });
		}else{
		alert('Completar Campos Requeridos (*).');
	}
    });
	  //fin registrar cliente
	  //valido cedula cliente nuevo
	$("#vidcedula").on("change",function(){
		var form2= $('#formulariocliente');
		var url2 = '{{route("validarcventa")}}';
		var data2 = form2.serialize();
		$.post(url2,data2,function(result2){  
			var resultado2=result2;
			console.log(resultado2); 
			rows=resultado2.length; 
			if (rows > 0){
			var nombre=resultado2[0].nombre;
			var cedula=resultado2[0].cedula; 
			var rif=resultado2[0].telefono;  
			alert ('Numero de identificacion ya existe, Nombre: '+nombre+' Cedula: '+cedula+' telefono: '+rif);   
			$("#vidcedula").val("");
			$("#vidcedula").focus();
			} else{
				$("#virif").val($("#vidcedula").val());
					document.getElementById('Cenviar').style.display="";
			}   
		});
	});
		$('#modo').change(function(){
		$("#mdsctoventa").val(0);	
		$("#mdscto").val(0);
		$("#tvcondscto").val(0);
		$("#tvdscto").val($("#divtotal").val());
		
		
	});
		$('#btn-closedscto').click(function(){
		$("#mdsctoventa").val(0);	
		$("#mdscto").val(0);
		$("#tvcondscto").val(0);
		$("#tvdscto").val(0);	
		$("#modo").val('0');	
		$("#resta").val($("#divtotal").val());		
	});
		$('#btn-dscto').click(function(){
			document.getElementById('mdesapli').style.display="";	
			$("#mdesapli").html(" Descto. $"+$("#mdsctoventa").val());
			var nmventa=$("#tvcondscto").val();
				$("#divtotal").val(nmventa);
				$("#tdeuda").val(nmventa);
				$("#resta").val(nmventa);
				$("#total_venta").val(nmventa);	
				document.getElementById('linkdscto').style.display="none";	
	});
	
	$('#mdscto').change(function(){
		var modo=$("#modo").val();
		if(modo==0){alert('Seleccione Modo de Descuento');}
		if(modo==1){
			var tvdscto=$("#tvdscto").val();
			var mdscto=$("#mdscto").val();
			pdescg=((100-mdscto)/100);

			if(mdscto>0){
		precondescg= trunc((tvdscto*pdescg),2);
		$("#total_venta").val(precondescg);
		$("#resta").val(precondescg);
		$("#tdeuda").val(precondescg);
		$("#tvcondscto").val(precondescg);
		var mdesg=trunc((parseFloat(tvdscto)-parseFloat(precondescg)),2);
		$("#mdsctoventa").val(mdesg);		
		}else{
			alert('Descuento debe ser mayor que cero!');
		}
		}
		if(modo==2){
			var tvdscto=$("#tvdscto").val();
			var mdscto=$("#mdscto").val();
			if(tvdscto>mdscto){
		precondescg=parseFloat(tvdscto)-parseFloat(mdscto);
		$("#total_venta").val(precondescg);
		$("#resta").val(precondescg);
		$("#tdeuda").val(precondescg);
		$("#tvcondscto").val(precondescg);
		$("#mdsctoventa").val(mdscto);		
			}else{
		$("#mdsctoventa").val(0);	
		$("#mdscto").val(0);
		$("#tvcondscto").val(0);
				alert('Descuento no Puede ser Mayor Total Venta')
			}
		}
	});
	// confirm
	 $("#vdescuento").click(function(){
		 let age = prompt ('¿Aplicar Descuento %?', 30);
		if (isNaN(age)){ alert('Valor Incorrecto');}else{
		 if(age){
			 ajustedescuento(age);
					let timerInterval;
					Swal.fire({
					  title: "Actualizando datos!",
					  html: "Esta Ventana se cerrara en <b></b> milliseconds.",
					  timer: 2000,
					  timerProgressBar: true,
					  didOpen: () => {
						Swal.showLoading();
						const timer = Swal.getPopup().querySelector("b");
						timerInterval = setInterval(() => {
						  timer.textContent = `${Swal.getTimerLeft()}`;
						}, 100);
					  },
					  willClose: () => {
						clearInterval(timerInterval);
					  }
					}).then((result) => {
					  /* Read more about handling dismissals below */
					  if (result.dismiss === Swal.DismissReason.timer) {
						console.log("I was closed by the timer");
					  }
					});
			
		 }else{
			 alert('ProcesoCancelado');
		 }
		}
	 })
	 $('#pmonto').on('keypress', function(e) {
        if (e.which === 13) { // Si presiona Enter
            e.preventDefault();           
            $('#bt_pago').click(); 
        }
    });
});
function trunc (x, posiciones = 0) {
  var s = x.toString()
  var l = s.length
  var decimalLength = s.indexOf('.') + 1
  if(decimalLength>0){
  var numStr = s.substr(0, decimalLength + posiciones)
  }else{
	  numStr = s
  }
  return Number(numStr)
}
	function validar(e){
		//alert('keypress');
		let tecla = (document.all) ? e.keyCode : e.which;
			if(tecla==13) { 
				agregar();
				event.preventDefault();
			}
			
			}
	function validarno(e){
		let tecla = (document.all) ? e.keyCode : e.which;
			if(tecla==13) { 
				event.preventDefault();
				} }	
	var pagototal=0;
	totalexe=0;
	var cont=0;
	var contl=0;
	var preopt="";
	total=0;
	totaliva=0;totalbase=0;
	subtotal=[];
	subiva=[];
	base=[];
	subexe=[];
	artventa=[];
	stcventa=[];
	
	$("#botones").hide();
	$("#pidarticulo").change(mostrarvalores);
	$("#id_cliente").change(mostrarcomision);

    function mostrarvalores(){ 
		optcarga= $("#cargarapida").val();
		if(optcarga==1){ 
		 tipo_precio=document.getElementById('id_cliente').value.split('_');
      tpc= tipo_precio[1];
	    if (tpc==3){  preopt="P3"; tpc=8;}
		if (tpc==2){  preopt="P2"; tpc=3;}
		if (tpc==1){  preopt="P1"; tpc=2;}	
	  $("#nprecioventa").html(preopt);	   
      datosarticulo=document.getElementById('pidarticulo').value.split('_');
      $("#pprecio_venta").val(datosarticulo[tpc]);
      $("#pstock").val(datosarticulo[1]);
	  $("#pcostoarticulo").val(datosarticulo[4]);     
	  var nuevoStep = parseFloat(datosarticulo[7]);
      $("#pcantidad").attr("min", nuevoStep); 
		$("#pcantidad").attr("step", nuevoStep);
	  $("#pcantidad").val(datosarticulo[7]);
      $("#pdescuento").val("0");	
	      $('#buscador_articulo').focus();
	  agregar();
		}else{
      tipo_precio=document.getElementById('id_cliente').value.split('_');
      tpc= tipo_precio[1];
	    if (tpc==3){  preopt="P3"; tpc=8;}
		if (tpc==2){  preopt="P2"; tpc=3;}
		if (tpc==1){  preopt="P1"; tpc=2;}	
	  $("#nprecioventa").html(preopt);	   
      datosarticulo=document.getElementById('pidarticulo').value.split('_');
      $("#pprecio_venta").val(datosarticulo[tpc]);
      $("#pstock").val(datosarticulo[1]);
	  $("#pcostoarticulo").val(datosarticulo[4]);     
	  var nuevoStep = parseFloat(datosarticulo[7]);
      $("#pcantidad").attr("min", nuevoStep); 
		$("#pcantidad").attr("step", nuevoStep);
	  $("#pcantidad").val(datosarticulo[7]);
      $("#pdescuento").val("0"); 	  
	  document.getElementById('pcantidad').focus();
    }
	}
	$("#changeprice").on("click",function(){
	  datosarticulo=document.getElementById('pidarticulo').value.split('_');
		var  p1=datosarticulo[2]; 
		var p2=datosarticulo[3]; 
		var p3=datosarticulo[8]; 
	  if(preopt==="P1"){  preopt="P2"; $("#pprecio_venta").val(p2);  }
	  else{
	  if(preopt==="P2"){  preopt="P3"; $("#pprecio_venta").val(p3);  }else{
	  if(preopt==="P3"){  preopt="P1"; $("#pprecio_venta").val(p1); }
	  }
	  }
	  $("#nprecioventa").html(preopt);
	  
	});

	function mostrarcomision(){ 
		var ms=0;	
			var formc= $('#formventa');
			var urlc = '{{route("ventacxc")}}';
			var datac = formc.serialize();
    $.post(urlc,datac,function(result){  
      var resultadoc=result;
          console.log(resultadoc);
		  		rows=resultadoc[0].length; 		
		  		rowsnd=resultadoc[1].length; 		
			if(rows>0){
				 ms=resultadoc[0][0].monto.toFixed(2);
					$("#cxc").html("$: " + ms);
					$("#cxccli").val(ms);
			}else{ $("#cxc").html("$: 0");
			}
			if(rowsnd>0){
				 ms=(parseFloat(resultadoc[1][0].montond)+parseFloat(ms));
					$("#cxc").html("$: " + ms.toFixed(2));
					$("#cxccli").val(ms.toFixed(2));
			}
            });
	   var cli=$("#id_cliente").val();
	  
      dato=document.getElementById('id_cliente').value.split('_');
      var comi= dato[2];
	  var vendedor= dato[3];
		$("#comision").val(comi);
		$("#vpedido").val(vendedor+'_'+comi);
		$("#nvendedor").val(vendedor);
		$("#tipocli").val(dato[4]);
		$("#limitcre").val(dato[5]);
		$("#credito").val(dato[6]);
		$("#nvendedor").html("Vendedor:"+vendedor);
		if ($("#tipocli").val()==1){		
		document.getElementById('procesa').style.display="none"; }else{document.getElementById('procesa').style.display=""; }
		$("#id_cliente option[value="+cli+"]").attr("selected",true);   
		document.getElementById('changeprice').style.display="";
		$('#buscador_articulo').focus();
  }
function agregar() {
    var vdolar = parseFloat($("#valortasa").val()) || 0;
    var nlineas = parseFloat($("#nlineas").val()) || 0;
    var factsinexis = parseInt($("#factsinexis").val()) || 0;
    
    var datosarticulo = document.getElementById('pidarticulo').value.split('_');
    var idarticulo = datosarticulo[0];
    var artext = $("#pidarticulo option:selected").text();
    var articulo = artext.split('|')[0].trim();
    
    var cantidad = parseFloat($("#pcantidad").val()) || 0;
    var descuento = parseFloat($("#pdescuento").val()) || 0;
    var precio = parseFloat($("#pprecio_venta").val()) || 0;
    
    // Cálculo de precio con descuento
    var pdesc = (100 - descuento) / 100;
    var precio_venta = descuento > 0 ? (precio * pdesc) : precio;
    
    var stock = factsinexis === 0 ? (parseFloat($("#pstock").val()) || 0) : cantidad;
    var costoarticulo = datosarticulo[4] || 0;
    var alicuota = parseFloat(datosarticulo[5]) || 0;
    var mserial = datosarticulo[6] || 0;
    var usag = datosarticulo[9] || 0;

    // Validaciones iniciales
    if (idarticulo === "" || cantidad <= 0 || precio_venta <= 0) {
        toastr.error('Error al ingresar el Artículo en venta, ¡Seleccionar Cliente y Revisar datos del Artículo!.');  
	   return;
    }

    if (cantidad > stock) {
        alert("Cantidad *" + cantidad + "* supera stock *" + stock + "*");
        $("#pcantidad").val(1);
        return;
    }

    // --- CÁLCULOS EN MONEDA BASE (DÓLARES) ---
    var subitem = cantidad * precio_venta;
    var baseItem = 0;
    var ivaItem = 0;
    var exeItem = 0;

    if (alicuota > 0) {
        // Producto Gravado
        var subtotalConIva = subitem;
        var baseTotal = subtotalConIva / (1 + (alicuota / 100));
        var ivaTotal = subtotalConIva - baseTotal;
        
        base[cont] = baseTotal;
        subiva[cont] = ivaTotal;
        subexe[cont] = 0;
    } else {
        // Producto Exento
        exeItem = subitem;
        subexe[cont] = exeItem;
        subiva[cont] = 0;
        base[cont] = 0;
    }

    // --- ACUMULADORES GLOBALES (EN DÓLARES) ---
    totalbase = parseFloat($("#totalbase").val()) || 0;
    totaliva = parseFloat($("#total_iva").val()) || 0;
    totalexe = parseFloat($("#texe").val()) || 0;
    var totalGeneral = parseFloat($("#total_venta").val()) || 0;

    // Acumulamos con redondeo estricto a 2 decimales por línea
    totalbase = parseFloat((totalbase + base[cont]).toFixed(2));
    totaliva = parseFloat((totaliva + subiva[cont]).toFixed(2));
    totalexe = parseFloat((totalexe + subexe[cont]).toFixed(2));
    totalGeneral = parseFloat((totalGeneral + subitem).toFixed(2));

    // --- BLINDAJE CONTRA CÉNTIMOS FANTASMAS ---
    // Si la suma de Base + IVA + Exento difiere por 0.01 del Total General debido a los redondeos, 
    // ajustamos ese céntimo directamente en el IVA acumulado para que la factura cuadre perfecta.
    var sumaFiscales = parseFloat((totalbase + totaliva + totalexe).toFixed(2));
    var diferencia = parseFloat((totalGeneral - sumaFiscales).toFixed(2));
    if (diferencia !== 0) {
        totaliva = parseFloat((totaliva + diferencia).toFixed(2));
    }

    subtotal[cont] = subitem;
    artventa[cont] = cantidad;
    stcventa[cont] = stock;

    // --- CONSTRUCCIÓN DE LA FILA HTML ---
    var fila='<tr class="selected" id="fila'+cont+'" ><td><button class="btn btn-warning btn-xs" onclick="eliminar('+cont+');">X</button></td><td><input type="hidden" id="varticulo'+cont+'" name="articulo[]" value="'+articulo+'"><input type="hidden" name="idarticulo[]" value="'+idarticulo+'">'+articulo+'</td><td><input type="number" id="vcantidad'+cont+'" name="cantidad[]" onchange="adjcnt('+cont+');" onkeydown="if(event.keyCode===13){ event.preventDefault(); event.stopPropagation(); $(\'#pidarticulo\').val(\'5000\'); $(\'#pidarticulo\').selectpicker(\'refresh\'); $(\'#pidarticulo\').selectpicker(\'toggle\'); }" style="width: 60px" value="'+cantidad+'"></td><td>'+preopt+'<input type="number" id="precio'+cont+'" name="precio[]" readonly="true" style="width: 60px" value="'+precio+'"></td><td><input type="number" id="vdescuento'+cont+'" name="descuento[]" readonly="true" style="width: 80px" value="'+descuento+'"></td><td><input type="number" readonly="true" style="width: 80px" id="pventa'+cont+'" name="precio_venta[]" value="'+precio_venta+'"></td><td><span id="subt'+cont+'">'+subtotal[cont].toFixed(2)+'</span><input type="hidden" name="costoarticulo[]" readonly="true" value="'+costoarticulo+'"><input type="hidden" name="usag[]" readonly="true" value="'+usag+'"></td></tr>';

    cont++;
    contl++;
    limpiar();

    // --- ACTUALIZACIÓN DE VALORES EN EL DOM ---
    var auxmbs = totalGeneral * vdolar;
	total=totalGeneral;
    $("#total").html(" $ : " + totalGeneral.toFixed(2));          
    $("#muestramonto").html(" $ : " + totalGeneral.toFixed(2));
    $("#muestramontobs").html(" Bs : " + auxmbs.toFixed(2));
    
    $("#divtotal").val(totalGeneral.toFixed(2));
    $("#tdeuda").val(totalGeneral.toFixed(2));
    $("#resta").val(totalGeneral.toFixed(2));
    
    $("#total_iva").val(totaliva.toFixed(2)); 
    $("#vtotal_iva").html(totaliva.toFixed(2));
    
    $("#totalbase").val(totalbase.toFixed(2)); 
    $("#vtotalbase").html(totalbase.toFixed(2));
    
    $("#texe").val(totalexe.toFixed(2)); 
    $("#vtexe").html(totalexe.toFixed(2));
    
    $("#total_venta").val(totalGeneral.toFixed(2));
    
    if (typeof evaluar === 'function') { evaluar(); }
    
    $("#item").html(contl);
    $('#detalles').prepend(fila);           
    $('#buscador_articulo').focus(); //focus al buscador
   
   /* $("#pidarticulo").val('5000');
    $("#pidarticulo").selectpicker('refresh');
    setTimeout(function() {
        $('#pidarticulo').selectpicker('toggle'); 
    }, 100); */

    // Manejo de seriales si aplica
    if (mserial == 1) {
        var data = <?php echo json_encode($seriales);?>;
        for (var i = 0; i < data.length; i++) {
            if (data[i].idarticulo == datosarticulo[0]) {
               var fila='<tr class="accionada" id="filaseriales'+i+'" ><td><div class="form-check"><input class="form-check-input" type="checkbox" name="pidserial[]" value="'+data[i].idserial+'" onclick="javascript:cntseriales('+i+');" id="defaultCheck'+i+'"><label class="form-check-label" for="defaultCheck1">Chasis -> '+data[i].chasis+' motor -> '+data[i].motor+' Placa-> '+data[i].placa+' Color-> '+data[i].color+' Año-> '+data[i].año+'</label></div></td></tr>';
                $('#lseriales').append(filaSerial);
            }
        }
        $("#modalseriales").modal("show");
    }

    if (contl >= nlineas) {
        alert('¡Límite de líneas por Documento alcanzado!');
        document.getElementById('bt_add').style.display = "none";
    }
    
    document.getElementById('vdescuento').style.display = "";
}
   function eliminar(index) {
        var nlineas = parseFloat($("#nlineas").val()) || 0;
        var vdolar = parseFloat($("#valortasa").val()) || 0;

        // 1. Obtener y asegurar los totales actuales como números puros
        var currentTotalIva = parseFloat($("#total_iva").val()) || 0;
        var currentTotalBase = parseFloat($("#totalbase").val()) || 0;
        var currentTotalExe = parseFloat($("#texe").val()) || 0;
        var currentTotalVenta = parseFloat($("#total_venta").val()) || 0;

        // 2. Obtener los valores del ítem a eliminar de forma segura
        var ivaItem = parseFloat(subiva[index]) || 0;
        var baseItem = parseFloat(base[index]) || 0;
        var exeItem = parseFloat(subexe[index]) || 0;
        var subItem = parseFloat(subtotal[index]) || 0;

        // 3. Restar los valores del ítem de forma matemática limpia
        var totaliva = currentTotalIva - ivaItem;
        var totalbase = currentTotalBase - baseItem;
        var totalexe = currentTotalExe - exeItem;
        var total = currentTotalVenta - subItem;

        // Seguridad contra números negativos por imprecisiones flotantes
        if (total < 0 || contl <= 1) {
            total = 0;
            totaliva = 0;
            totalbase = 0;
            totalexe = 0;
            alert('Sin Articulos');
            document.getElementById('vdescuento').style.display = "none";
        }

        // 4. Pintar y actualizar inputs con .toFixed(2) exclusivamente al final
        $("#total").html(total.toFixed(2));
        $("#divtotal").val(total.toFixed(2));
        $("#resta").val(total.toFixed(2));		

        $("#muestramonto").html("$ : " + total.toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $("#muestramontobs").html("Bs : " + (total * vdolar).toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

        $("#total_venta").val(total.toFixed(2));
        
        $("#total_iva").val(totaliva.toFixed(2)); 
        $("#vtotal_iva").html(totaliva.toFixed(2));

        $("#totalbase").val(totalbase.toFixed(2)); 
        $("#vtotalbase").html(totalbase.toFixed(2)); 

        $("#texe").val(totalexe.toFixed(2)); 
        $("#vtexe").html(totalexe.toFixed(2));						

        $("#tdeuda").val(total.toFixed(2));

        // 5. Remover el elemento del DOM y ajustar contadores
        $("#fila" + index).remove();
        contl--;		
        $("#item").html(contl);

        if (contl < nlineas) {
            document.getElementById('bt_add').style.display = "";
        }

        if (typeof evaluar === 'function') {
            evaluar();
        }
        
       /* $("#pidarticulo").val('5000');
        $("#pidarticulo").selectpicker('refresh');
        $("#pidarticulo").selectpicker('toggle'); */
		$('#buscador_articulo').focus();
    }
function adjcnt(index) {
    var vdolar = parseFloat($("#valortasa").val()) || 0;
    var cntant = parseFloat(artventa[index]) || 0;
    var ncntart = parseFloat($("#vcantidad" + index).val()) || 0;
    var stccant = parseFloat(stcventa[index]) || 0;

    // Validaciones de stock y cantidad
    if (ncntart <= 0) {
        alert('Cantidad Incorrecta');
        $("#vcantidad" + index).val(cntant);
        return;
    }
    if (ncntart > stccant) {
        alert('Cantidad Supera el Stock');
        $("#vcantidad" + index).val(cntant);
        return;
    }

    var subtant = parseFloat(subtotal[index]) || 0;
    var npre = parseFloat($("#precio" + index).val()) || 0;
    var descuento = parseFloat($("#vdescuento" + index).val()) || 0; // Por si usa descuento por línea

    // Recalcular precio con descuento si aplica
    var pdesc = (100 - descuento) / 100;
    var precio_venta = descuento > 0 ? (npre * pdesc) : npre;

    // Nuevo subtotal bruto del renglón
    var nsubt = ncntart * precio_venta;

    // Identificar si el ítem era gravado o exento evaluando sus valores anteriores
    var eraGravado = parseFloat(subiva[index]) > 0;

    // Variables para el nuevo cálculo de la línea
    var nuevoBaseItem = 0;
    var nuevoIvaItem = 0;
    var nuevoExeItem = 0;

    // Necesitamos saber la alícuota. Como la función agregar la sacaba del select, 
    // podemos deducirla de los valores anteriores o calcularla limpiamente:
    // Si era gravado, recalculamos la base y el IVA exactamente igual que en agregar():
    if (eraGravado) {
        // Asumiendo 16% (o puedes extraer la alícuota si la guardas en un array, ej: alicuotaArr[index])
        // O despejando de la base y subtotal anterior:
        var baseAnt = parseFloat(base[index]) || 0;
        var subAntLinea = subtant;
        // Tasa de alícuota implícita: ((Subtotal / Base) - 1) * 100
        var alicuotaEstimada = Math.round(((subAntLinea / baseAnt) - 1) * 100);
        if (alicuotaEstimada <= 0) alicuotaEstimada = 16; // Respaldó por defecto al 16%

        nuevoBaseItem = nsubt / (1 + (alicuotaEstimada / 100));
        nuevoIvaItem = nsubt - nuevoBaseItem;
    } else {
        nuevoExeItem = nsubt;
    }

    // --- REVERTIR VALORES ANTERIORES DE ESTE ÍTEM EN LOS ACUMULADORES GLOBALES ---
    var totalbase = parseFloat($("#totalbase").val()) || 0;
    var totaliva = parseFloat($("#total_iva").val()) || 0;
    var totalexe = parseFloat($("#texe").val()) || 0;
    var totalGeneral = parseFloat($("#total_venta").val()) || 0;

    totalbase = parseFloat((totalbase - (parseFloat(base[index]) || 0)).toFixed(2));
    totaliva = parseFloat((totaliva - (parseFloat(subiva[index]) || 0)).toFixed(2));
    totalexe = parseFloat((totalexe - (parseFloat(subexe[index]) || 0)).toFixed(2));
    totalGeneral = parseFloat((totalGeneral - subtant).toFixed(2));

    // --- APLICAR LOS NUEVOS VALORES DE ESTE ÍTEM ---
    base[index] = nuevoBaseItem;
    subiva[index] = nuevoIvaItem;
    subexe[index] = nuevoExeItem;

    totalbase = parseFloat((totalbase + nuevoBaseItem).toFixed(2));
    totaliva = parseFloat((totaliva + nuevoIvaItem).toFixed(2));
    totalexe = parseFloat((totalexe + nuevoExeItem).toFixed(2));
    totalGeneral = parseFloat((totalGeneral + nsubt).toFixed(2));

    // --- BLINDAJE CONTRA CÉNTIMOS FANTASMAS (Control de cuadre fiscal) ---
    var sumaFiscales = parseFloat((totalbase + totaliva + totalexe).toFixed(2));
    var diferencia = parseFloat((totalGeneral - sumaFiscales).toFixed(2));
    if (diferencia !== 0) {
        totaliva = parseFloat((totaliva + diferencia).toFixed(2));
    }

    // Actualizar arreglos de control
    artventa[index] = ncntart;
    subtotal[index] = nsubt;

    // --- ACTUALIZACIÓN DE VALORES EN EL DOM ---
    var auxmbs = totalGeneral * vdolar;

    $("#total").html(totalGeneral.toFixed(2));
    $("#divtotal").val(totalGeneral.toFixed(2));
    $("#tdeuda").val(totalGeneral.toFixed(2));
    $("#resta").val(totalGeneral.toFixed(2));

    $("#muestramonto").html("$ : " + totalGeneral.toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $("#muestramontobs").html("Bs : " + auxmbs.toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

    $("#total_venta").val(totalGeneral.toFixed(2));
    
    $("#total_iva").val(totaliva.toFixed(2)); 
    $("#vtotal_iva").html(totaliva.toFixed(2));

    $("#totalbase").val(totalbase.toFixed(2)); 
    $("#vtotalbase").html(totalbase.toFixed(2));

    $("#texe").val(totalexe.toFixed(2)); 
    $("#vtexe").html(totalexe.toFixed(2));

    $("#subt" + index).html(nsubt.toFixed(2));

    if (typeof evaluar === 'function') {
        evaluar();
    }
}
    function limpiar(){
        $("#pcantidad").val("");
        $("#pdescuento").val("");
        $("#pstock").val("");
        $("#pprecio_venta").val("");
		$('#buscador_articulo').val("");
    }

    function evaluar(){
        if(total>0){
            $("#botones").show();
        }
        else
        {
            $("#botones").hide();
        }
    }
// calculo pago
   function mediopago(){
	   	document.getElementById('bt_pago').style.display="";		
	   var pesoresta =$("#resta").val();  
       var pesototal =$("#divtotal").val();
	   var tabono=$("#totala").val();
	   var debe=(pesototal-tabono);

	     moneda= $("#pidpago").val();
		 tm=moneda.split('_');
		 var idmoneda=tipom=tm[0];
		  tipom=tm[1];
		  valort=tm[2];
		   moneda= $("#pidpago option:selected").text();
		   //alert(tipom);
		   	if (tipom==0){   
				$("#resta").val(pesototal-tabono); 		
				$("#preferencia").val(""); 				
				}  
			if (tipom==1){ 
				$("#resta").val((debe*valort).toFixed(2));  
				$("#preferencia").val('Tc: '+valort);
			}
			if (tipom==2){   
				$("#resta").val((debe/valort).toFixed(2));  
				$("#preferencia").val('Tc: '+valort); 
				}  
				$("#pmonto").attr('placeholder','Monto '+moneda);
				$("#pmonto").focus();
		t_pago=$("#pidpago").val();	   
    }
	//agrego tipo pago
	acumpago=[];var contp=0; var tresta=0;
	function agregarpago(){ 
	 
        vresta=$("#resta").val();    
		idpago=$("#pidpago").val();
        tpago= $("#pidpago option:selected").text();
        pmonto= $("#pmonto").val();
        pref= $("#preferencia").val();

		moneda= $("#pidpago").val();
		 tm=moneda.split('_');
		  tipom=tm[1];
		  valort=tm[2];
		idpago=tm[0];
		if(parseFloat(pmonto)<=parseFloat(vresta)){
			var denomina=pmonto;
			acumpago[contp]=(pmonto);
			//	alert(acumpago[contp]);
			if (tipom==1){ 
			    var pesoresta =$("#resta").val();  
					//$("#resta").val(pesoresta/valort);  
					$("#total_abono").text(pagototal/valort);
				    denomina=pmonto;
					pmonto=(pmonto/valort);		
					acumpago[contp]=(pmonto.toFixed(2)); 
			}  
				if (tipom==2){ 
			    var pesoresta =$("#resta").val();   
				$("#resta").val(pesoresta*valort);  
				$("#total_abono").text(pagototal*valort);
				    denomina=pmonto;
					pmonto=pmonto*valort;		
					acumpago[contp]=(pmonto.toFixed(2)); 
			}            
			pagototal=parseFloat(pagototal)+parseFloat(acumpago[contp]); 
			//alert(pagototal);
			tventa=$("#divtotal").val();
			tresta=(parseFloat(tventa)-parseFloat(pagototal));
            $("#resta").val(tresta.toFixed(2));
            $("#tdeuda").val(tresta.toFixed(2));	
            var fila='<tr  id="filapago'+contp+'"><td align="center"><span onclick="eliminarpago('+contp+');"><i class="fa fa-fw fa-eraser"></i></span></td><td><input type="hidden" name="tidpago[]" value="'+idpago+'"><input type="hidden" name="tidbanco[]" value="'+tpago+'">'+tpago+'</td><td><input type="hidden" name="denominacion[]" value="'+denomina+'">'+denomina+'</td><td><input type="hidden" name="tmonto[]" value="'+pmonto+'">'+pmonto.toLocaleString('de-DE', { style: 'decimal',  decimal: '2' })+'</td><td><input type="hidden" name="tref[]" value="'+pref+'">'+pref+'</td></tr>';
            contp++;
            document.getElementById('bt_pago').style.display="none";
			$("#pidpago").val('100');
			$("#pmonto").attr('placeholder','Esperando Seleccion');
			$("#total_abono").text(pagototal.toFixed(2));
			$("#totala").val(pagototal.toFixed(2));
			if($("#resta").val()== 0){ 		
			document.getElementById('procesa').style.display=""; $("#procesa").attr("accesskey","p"); }
			//  alert($("#totala").val());
           limpiarpago();		
			$("#pidpago").focus();		   
            $('#det_pago').append(fila);
			if($("#faccredito").val()==0){		
			if(($("#tdeuda").val()==0) && ($("#usafl").val()==1)){
				document.getElementById('cfl').style.display="";
				}
			}else{
					document.getElementById('cfl').style.display="";
			}
		}else { alert('¡El monto indicado no debe se mayor al saldo pendiente!');
			limpiarpago();		
			}
	}
	function limpiarpago(){
        $("#pmonto").val("");
        $("#preferencia").val("");
    }
	function eliminarpago(index){
	    $("#pidpago").val('100');
        total=acumpago[index];
		tventa=$("#divtotal").val();
        var1=$("#total_abono").text();
		resta=parseFloat(tventa)-parseFloat(var1);
        nv=(parseFloat(resta)+parseFloat(total));
        nc=(parseFloat(var1)-parseFloat(total));
        $("#resta").val(nv);   
        $("#tdeuda").val(nv);  
		$("#totala").val(nc);
        pagototal=(parseFloat(pagototal)-parseFloat(total));
        $("#filapago" + index).remove();
        $("#total_abono").text(nc.toFixed(2));
		$("#totala").val(nc.toFixed(2));
		document.getElementById('procesa').style.display="none"; 
		if($("#tdeuda").val()==0){
				document.getElementById('cfl').style.display="";
				
				}else{ 
				//	$("#convertir").attr("checked",false);
					document.getElementById('convertir').checked=false; 
					document.getElementById('cfl').style.display="none"; } 
    }
	function conMayusculas(field) {
            field.value = field.value.toUpperCase()
	}
	var cntsele=0;
		function cntseriales(id){
		var miCheckbox = document.getElementById('defaultCheck'+id);
			if(miCheckbox.checked) {
				cntsele=cntsele+1;
				} else {
				cntsele=cntsele-1;
			}
     $("#seleccionados").html("Seleccionados: "+cntsele);
    }
	function round(num){
	 var n=Number((Math.abs(num)*100).toPrecision(3));
	 return Math.round(n)/100*Math.sign(num);
	}
 	$("#refresh").on("click",function(){
			$("#pidarticulo").empty();
			var form3= $('#formulariocliente');
			var url3 = '{{route("refrescar")}}';
			var data3 = form3.serialize();
			$.post(url3,data3,function(result3){  
				var r3=result3;
				console.log(r3); 
				rows=r3.length; 
				   $("#pidarticulo")
				.append('<option value="5000" selected="selected">Seleccione..</option>');
				for (j=0;j<rows;j++){
					if($("#tasadif").val()>0){preciom=r3[j].precio_promedio*((100-$("#tasadif").val())/100);}else{preciom=r3[j].precio2;}
				$("#pidarticulo")
				.append( '<option value="'+r3[j].idarticulo+'_'+r3[j].stock+'_'+r3[j].precio_promedio+'_'+r3[j].precio2+'_'+r3[j].costo+'_'+r3[j].iva+'_'+r3[j].serial+'_'+r3[j].fraccion+'_'+r3[j].usagrupo+'">'+r3[j].articulo+' | '+r3[j].precio_promedio+' | '+trunc(preciom,2)+'</option>');
				}
				
			//	$("#pidarticulo").selectpicker('refresh');
				//$("#pidarticulo").selectpicker('toggle');
			}); 
			toastr.success('Lista de Articulos Actualizada con Exito');
			$('#buscador_articulo').val("");
			$('#buscador_articulo').focus();
	});
	function recalcularfac(tpc){ // esta no esta corriendo
			vdolar=$("#valortasa").val();		
	var sele=document.getElementById('pidarticulo');
		total=0;totalexe=0;totaliva=0;totalbase=0;
	for(var i=0;i<(cont);i++){
		item_name="";pnew=0;
		for (var pss=sele.length-1;pss>=0;pss--)
			{
			if (sele.options[pss].text == $("#varticulo"+i).val()){
			item_name=sele.options[pss].value; 				}		
			} 
		datosarticulo=item_name.split('_');
		var pnew=datosarticulo[tpc];
		precio_venta=pnew;
		alicuota=datosarticulo[5];
		$("#precio"+i).val(pnew);
		$("#pventa"+i).val(pnew);
		cantidad=$("#vcantidad"+i).val();
	if(alicuota>0){subexe[i]=0;
						base[i]=trunc(((precio_venta)/((alicuota/100)+1)), 2);	
						baseimp=trunc(((precio_venta)/((alicuota/100)+1)), 2);	
						auxc=parseFloat((base[i]*vdolar));
							if(Number.isInteger(auxc)==true){
								auxb=auxc;
								base[i]=(cantidad*auxb);	
								totalbase=(totalbase+base[i]);							
								}else{
									auxc=parseFloat((base[i]*cantidad));
									auxb=trunc(auxc,2);															
									base[i]=trunc((vdolar*auxb),2);	
									totalbase=trunc((totalbase+base[i]),2);
							}; 
						baseimp=((precio_venta-baseimp)*cantidad);	
						baseimp=trunc(baseimp,2);
						calciva=trunc((baseimp*vdolar),2);
						subiva[i]=calciva;											
						subiva[i]=trunc(subiva[i],2);
						}else{					
							auxd=(precio_venta*vdolar);
							if(Number.isInteger(auxd)==true){
							subexe[i]=(precio_venta*vdolar*cantidad);
							}else{
								auxd=trunc((precio_venta*cantidad).toFixed(2),2);
								subexe[i]=trunc((auxd*vdolar),2);}
							subiva[i]=0; base[i]=0; 
						}	
			totaliva=trunc((totaliva+subiva[i]),2);
			totalexe=parseFloat(totalexe)+parseFloat(subexe[i]);
			subtotal[i]=((cantidad*precio_venta));
			total=parseFloat(total)+parseFloat(subtotal[i].toFixed(2));
		$("#subt"+i).html(subtotal[i]);
		 var auxmbs=(parseFloat(total)*parseFloat(vdolar));
				$("#total").html(" $  : " + total.toFixed(2));			  
				$("#muestramonto").html(" $  : " + total.toFixed(2));
				$("#muestramontobs").html(" Bs  : " + auxmbs.toFixed(2));
				$("#divtotal").val(total);
				$("#tdeuda").val(total);
				$("#resta").val(total);
				$("#total_iva").val(totaliva);
				$("#totalbase").val(totalbase);
				$("#texe").val(totalexe.toFixed(2));
				$("#total_venta").val(total);
		}
		alert('Cambio de precio Realizado.');
	}
	function ajustedescuento(desc) {
    var vdolar = parseFloat($("#valortasa").val()) || 0;
    var sele = document.getElementById('pidarticulo');
    
    var total = 0;
    var totalexe = 0;
    var totaliva = 0;
    var totalbase = 0;

    // Recorrer todas las líneas activas de la tabla
    for (var i = 0; i < cont; i++) {
        var precioInput = $("#precio" + i);
        if (precioInput.length === 0 || precioInput.val() === undefined) {
            continue; // Si la fila fue eliminada, saltarla
        }

        var precio = parseFloat(precioInput.val()) || 0;
        var articuloNombre = $("#varticulo" + i).val();
        var item_name = "";

        // Buscar el value original en el select para sacar la alícuota
        for (var pss = sele.length - 1; pss >= 0; pss--) {
            if (sele.options[pss].text === articuloNombre) {
                item_name = sele.options[pss].value;
                break;
            }
        }

        var datosarticulo = item_name.split('_');
        var alicuota = parseFloat(datosarticulo[5]) || 0;
        var cantidad = parseFloat($("#vcantidad" + i).val()) || 0;

        // Calcular nuevo precio con el descuento global
        var porcentajeDesc = desc > 0 ? ((100 - desc) / 100) : 1;
        var precio_venta = parseFloat((precio * porcentajeDesc).toFixed(2));
        var descuentoAplicar = desc > 0 ? desc : 0;

        // Actualizar inputs visuales de la fila
        $("#pventa" + i).val(precio_venta.toFixed(2));
        $("#vdescuento" + i).val(descuentoAplicar);

        var subitem = cantidad * precio_venta;
        var baseItem = 0;
        var ivaItem = 0;
        var exeItem = 0;

        // Cálculo fiscal limpio en Dólares (siguiendo la misma lógica de agregar)
        if (alicuota > 0) {
            var subtotalConIva = subitem;
            baseItem = subtotalConIva / (1 + (alicuota / 100));
            ivaItem = subtotalConIva - baseItem;

            base[i] = baseItem;
            subiva[i] = ivaItem;
            subexe[i] = 0;
        } else {
            exeItem = subitem;
            subexe[i] = exeItem;
            subiva[i] = 0;
            base[i] = 0;
        }

        // Acumular con redondeo estricto a 2 decimales por línea
        totalbase = parseFloat((totalbase + base[i]).toFixed(2));
        totaliva = parseFloat((totaliva + subiva[i]).toFixed(2));
        totalexe = parseFloat((totalexe + subexe[i]).toFixed(2));
        total = parseFloat((total + subitem).toFixed(2));

        subtotal[i] = subitem;
        $("#subt" + i).html(subitem.toFixed(2));
    }

    // --- BLINDAJE CONTRA CÉNTIMOS FANTASMAS (Control de cuadre fiscal) ---
    var sumaFiscales = parseFloat((totalbase + totaliva + totalexe).toFixed(2));
    var diferencia = parseFloat((total - sumaFiscales).toFixed(2));
    if (diferencia !== 0) {
        totaliva = parseFloat((totaliva + diferencia).toFixed(2));
    }

    // --- ACTUALIZACIÓN DE VALORES GENERALES EN EL DOM ---
    var auxmbs = total * vdolar;

    $("#total").html(" $ : " + total.toFixed(2));          
    $("#muestramonto").html(" $ : " + total.toFixed(2));
    $("#muestramontobs").html(" Bs : " + auxmbs.toFixed(2));
    
    $("#divtotal").val(total.toFixed(2));
    $("#tdeuda").val(total.toFixed(2));
    $("#resta").val(total.toFixed(2));
    
    $("#total_iva").val(totaliva.toFixed(2));
    $("#vtotal_iva").html(totaliva.toFixed(2));
    
    $("#totalbase").val(totalbase.toFixed(2));
    $("#vtotalbase").html(totalbase.toFixed(2));
    
    $("#texe").val(totalexe.toFixed(2));
    $("#vtexe").html(totalexe.toFixed(2));
    
    $("#total_venta").val(total.toFixed(2));
}
function prepararMontosSeniat() {
    var vdolar = parseFloat($("#valortasa").val()) || 0;
    if (vdolar <= 0) {
        alert("La tasa del dólar no puede ser cero.");
        return false;
    }

    // 1. Tomamos los totales limpios que ya tienes en dólares
    var totalBaseUSD  = parseFloat($("#totalbase").val()) || 0;
    var totalIvaUSD   = parseFloat($("#total_iva").val()) || 0;
    var totalExeUSD   = parseFloat($("#texe").val()) || 0;
    var totalVentaUSD = parseFloat($("#total_venta").val()) || 0;

    // 2. Los convertimos exactamente a Bolívares multiplicando una sola vez por la tasa
    var totalBaseBs  = (totalBaseUSD * vdolar).toFixed(2);
    var totalIvaBs   = (totalIvaUSD * vdolar).toFixed(2);
    var totalExeBs   = (totalExeUSD * vdolar).toFixed(2);
    var totalVentaBs = (totalVentaUSD * vdolar).toFixed(2);

    // 3. Los asignas a los inputs que viajan por POST hacia PHP (para el SENIAT / Base de datos)
    // (Asegúrate de tener estos inputs ocultos en tu formulario)
    $("#base_bs").val(totalBaseBs);
    $("#iva_bs").val(totalIvaBs);
    $("#exe_bs").val(totalExeBs);
    $("#total_bs").val(totalVentaBs);

    return true; // Todo listo para enviar el formulario con éxito
}
function actmonedas(aux, id, t){
    var dato = $("#vm" + aux).val();
    var nv = $("#valor" + aux).val();
    var ndato = id + '_' + t + '_' + nv;
    $("#vm" + aux).val(ndato);
    $("#vmm" + aux).val(ndato);
    $("#vmpt" + aux).val(ndato);
    alert('Monto Actualizado.');
}
</script>
@endpush
@endsection
