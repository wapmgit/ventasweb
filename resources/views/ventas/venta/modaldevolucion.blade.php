
<div class="modal fade" id="modaldevolucion" >
<form action="{{route('devoluparcial')}}" id="formulario" method="POST" enctype="multipart/form-data" >         
        {{csrf_field()}}
	<div class="modal-dialog" >	
		<div class="modal-content bg-primary">
			    <div class="modal-header ">
                     <h5 class="modal-title">Devolucion Parcial</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
                 
			    </div>
			<div class="modal-body">
		
				<div class="col-lg-12 col-sm-12 col-md-12 col-xs-12">
				<label id="art"></label>
				</div>
				<div class="col-lg-12 col-sm-12 col-md-12 col-xs-12">
            		 <div class="form-group">
            			<label for="nombre">Nueva Cantidad</label>
            			<input type="number" step="any" name="cantidad" id="idcantidad" min="1"  required value="" class="form-control">
					<input type="hidden" name="cntold"  id="cntold"  value="" >
					<input type="hidden" name="idventa"  value="{{$venta->idventa}}" >
					<input type="hidden" name="tasa"  value="{{$venta->tasa}}" >
					<input type="hidden" name="idarticulo"  id="idarticulo" value >
					<input type="hidden" name="iddetalle" id="iddetalle"  value="" >
					<input type="hidden" name="plink"  value="1" >
            		</div>
            	</div>
					<div class="col-lg-12 col-sm-12 col-md-12 col-xs-12">
            		 <div class="form-group">
            			<label for="nombre">Nuevo Precio</label>
            			<input type="number" step="any" name="precio" id="idprecio" min="0.1" required value="" class="form-control">

            		</div>
            	</div>
				@if ($venta->saldo == 0)
    <div class="text-center">

<div id="opciones_devolucion_nc" style="margin-top: 6px;">
    <label style="margin-right: 12px;">
        <input type="radio" name="devolver_dinero" value="1">
        ¿Se devuelve el dinero al cliente? (Sí)
    </label><br>

    <div id="list_idpago" style="display:none; margin: 8px 0 8px 20px;">
        @foreach($recibo as $red)
            <label style="display:block; font-weight: normal;">
                <input type="radio" name="idpago" value="{{ $red->idrecibo }}_{{ $red->idpago }}"> 
                Moneda: {{ $red->idbanco }}
            </label>
        @endforeach
    </div>

    <label>
        <input type="radio" name="devolver_dinero" value="0" checked>
        No devolver dinero (Queda a favor / crédito)
    </label>
</div>
    </div>
@endif
			</div>
	
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
				<button type="button" id="pdevolu" class="btn btn-primary">Confirmar</button>
			</div>
		</div>
			

	</div>
	</form>

</div>


  @push ('scripts')
<script> 
    // Detectar cambio en los radios principales
    $(document).on('change', 'input[name="devolver_dinero"]', toggleListIdPago);
function toggleListIdPago() {
        var devolver = $('input[name="devolver_dinero"]:checked').val();

        if (devolver === '1') {
            $('#list_idpago').slideDown(150);
        } else {
            $('#list_idpago').slideUp(150);
            $('input[name="idpago"]').prop('checked', false);
        }
    }
    // Estado inicial
    toggleListIdPago();

	</script>
@endpush
	
   