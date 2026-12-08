@extends ('layouts.master')
@section ('contenido')
<style>
.seniat-btn-compact {
    background-color: #003876; /* Azul */
    color: #ffffff;
    border: 1px solid #002855;
    border-top: 2px solid #ffcc00;    /* Amarillo arriba */
    border-bottom: 2px solid #cf142b; /* Rojo abajo */
    display: inline-flex;
    align-items: center;
    padding: 2px 7px;
    border-radius: 3px;
    transition: all 0.2s ease;
}

.seniat-btn-compact:hover,
.seniat-btn-compact:focus {
    background-color: #004c9e;
    color: #ffffff;
}

.seniat-btn-compact i {
    color: #ffcc00; /* Ícono amarillo */
    font-size: 11px;
}

.seniat-btn-compact span {
    font-size: 9px;
    font-weight: 700;
    margin-left: 3px;
    letter-spacing: 0.4px;
}
</style>
		<div class="row">			
		<h3>Nuevo Proveedor</h3>
		<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
			<form action="{{route('guardarproveedor')}}" id="formulario" method="POST" enctype="multipart/form-data" >         
			{{csrf_field()}}
            <div class="form-group">
            	<label for="nombre">Nombre o Razon Social</label>
            	<input type="text" name="nombre" id="nombre" onchange="conMayusculas(this)" value="{{old('nombre')}}" class="form-control" placeholder="Nombre...">
				@if($errors->first('nombre'))<P class='text-danger'>{{$errors->first('nombre')}}</p>@endif
            </div>
		</div>
		<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">			
            <div class="form-group">
            	<label for="descripcion">Rif</label>  <button
    type="button"
    class="btn btn-xs seniat-btn-compact"
    title="Validar en SENIAT"
    onclick="abrirModalSeniat('#rif', '#nombre');">
    <i class="fa fa-check-circle"></i>
    <span>SENIAT</span>
</button>
            	<input type="text" name="rif"  class="form-control" value="{{old('rif')}}" onchange="conMayusculas(this)" maxlength="12" id="rif" placeholder="V00000000X">
				@if($errors->first('rif'))<P class='text-danger'>{{$errors->first('rif')}}</p>@endif
            </div>
		</div>
		<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">			
            <div class="form-group">
            	<label for="descripcion">Telefono</label>
				<div class="input-group">
                    <div class="input-group-prepend">
                      <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    </div>
                    <input type="text" value="{{old('telefono')}}" name="telefono" class="form-control" data-inputmask='"mask": "(999) 999-9999"' data-mask>
                  </div>
            </div>
		</div>
		<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">			
             <div class="form-group">
             <label for="imagen">Direccion</label>
            <input type="text" name="direccion" value="{{old('direccion')}}" class="form-control" placeholder="Direccion...">
           </div>
		</div>
		<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">			
		    <div class="form-group">
             <label for="imagen">Contacto</label>
            <input type="text" name="contacto" class="form-control" value="{{old('contacto')}}" placeholder="Contacto...">
           </div>
		</div>
		<div class="col-lg-6 col-md-6 col-sm-6 col-xs-12">			
		   		    <div class="form-group">
             <label for="imagen">Persona</label>
				<select name="tpersona" class="form-control">
            				<option value="1">Juridica Domiciliada</option>
            				<option value="2">Juridica No Domiciliada</option>
            				<option value="3">Natural Residenciada</option>
            				<option value="4">Natural No Residenciada</option>
            	</select>
           </div>
		</div>
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">	
		         <div class="form-group">
            <label for="direccion">Banco Pago</label>
                <input type="text" name="bancopago" class="form-control" value="{{old('bancopago')}}" placeholder="Banco...">
           </div>
	</div>
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-6">	
		         <div class="form-group">
            <label for="direccion">N° de Cuenta/Pago Movil</label>
                <input type="text" name="numerocuenta" class="form-control" value="{{old('numerocuenta')}}" placeholder="Cuenta...">
           </div>
	</div>
			<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12" align="center">	
            <div class="form-group">
            	       <button class="btn btn-danger btn-sm" type="reset" id="btncancelar">Cancelar</button>
						<button class="btn btn-primary btn-sm" type="button" id="btnguardar">Guardar</button>
					   <div style="display: none" id="loading">  <img src="{{asset('img/sistema/loading30.gif')}}"></div>
            </div>
	</form>        
</div>	
		</div>
				<div class="modal fade" id="modalSeniat" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa fa-id-card-o"></i> Validación Fiscal SENIAT</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="seniat_dato_actual"> RIF ingresado:</label>
                    <div class="input-group">
                        <input type="text" id="seniat_dato_actual" class="form-control" readonly>
                        <span class="input-group-btn">
                            <button type="button" class="btn btn-default" onclick="copiarDatoSeniat();" title="Copiar dato">
                                <i class="fa fa-copy"></i> Copiar
                            </button>
                        </span>
                    </div>
                </div>

                <p class="text-muted" style="font-size: 13px; margin-bottom: 10px;">
                    1. Abre el portal del SENIAT y completa la verificación.<br>
                    2. Copia el rif y nombre o razón social resultante(Una sola seleccion).<br>
                    3. Pégalo abajo para pasar el dato a tu formulario.
                </p>

                <button type="button" class="btn btn-outline-primary btn-block" onclick="abrirPortalSeniat();">
                    <i class="fa fa-external-link"></i> Abrir BuscaRif SENIAT
                </button>

                <hr>

                <div class="form-group" style="margin-bottom: 0;">
				<label for="texto_pegar_seniat">
					<strong>Pegado rápido (pega aquí y se pasa solo):</strong>
				</label>
				<input
					type="text"
					id="texto_pegar_seniat"
					class="form-control"
					placeholder="Pega aquí con Ctrl + V..."
					autocomplete="off"
				>
				<small class="text-muted">Al pegar, se limpia el texto, se llena el campo y se cierra la ventana.</br>
				Completara los campo Nombre y Rif en el formulario de Registro.
				</small>
			</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
	</div>

@endsection
 @push('scripts')
 <script>
	$(document).ready(function(){
			// Captura el pegado directo en el input del modal
$(document).on('paste', '#texto_pegar_seniat', function (e) {
    var clipboardData = (e.originalEvent && e.originalEvent.clipboardData) || window.clipboardData;
    var textoPegado = clipboardData ? clipboardData.getData('text') : '';

    if (textoPegado) {
        e.preventDefault();
        aplicarTextoSeniat(textoPegado);
    }
});

// Respaldo por si el navegador pega vía input/change sin disparar bien paste
$(document).on('input', '#texto_pegar_seniat', function () {
    var val = $(this).val();
    if (val && val.trim().length > 1) {
        aplicarTextoSeniat(val);
    }
});
		$('#modalSeniat').one('shown.bs.modal', function () {
    $('#texto_pegar_seniat').val('').focus();
});
	$('[data-mask]').inputmask();
		      $("#rif").on("change",function(){
         var form2= $('#formulario');
        var url2 = '{{route("validarif")}}';
        var data2 = form2.serialize();
    $.post(url2,data2,function(result2){  
      var resultado2=result2;
         console.log(resultado2); 
         rows=resultado2.length; 
      if (rows > 0){
            var nombre=resultado2[0].nombre;
          var rif=resultado2[0].rif; 
          var telefono=resultado2[0].telefono;   
          alert ('Rif ya existe!!, Nombre: '+nombre+' Rif: '+rif+' Telefono: '+telefono);   
           $("#rif").val("");
           $("#rif").focus();
}    
          });
     });
		 $('#btnguardar').click(function(){   
		document.getElementById('loading').style.display=""; 
		document.getElementById('btnguardar').style.display="none"; 
		document.getElementById('btncancelar').style.display="none"; 
		document.getElementById('formulario').submit(); 
		})
	});
	//validacion seniat 
	function limpiarNombreSeniat(texto) {
    if (!texto) {
        return { rif: '', nombre: '' };
    }

    var limpio = texto
        .replace(/[\r\n]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    var matchRif = limpio.match(/^(?:rif\s*:?\s*)?([VEJGPC])[\s\-]*(\d{7,10})(?:[\s\-]*(\d))?\b[\s:\-\–—]*(.*)$/i);

    if (matchRif) {
        var rifExtraido = (matchRif[1] + matchRif[2] + (matchRif[3] || '')).toUpperCase();
        var nombreExtraido = (matchRif[4] || '')
            .replace(/^(raz[oó]n\s*social|nombre\s*(o\s*raz[oó]n\s*social)?)\s*:?\s*/i, '')
            .replace(/^[\s:\-\–—]+/, '')
            .trim();

        return {
            rif: rifExtraido,
            nombre: nombreExtraido
        };
    }

    var soloNombre = limpio
        .replace(/^(raz[oó]n\s*social|nombre\s*(o\s*raz[oó]n\s*social)?)\s*:?\s*/i, '')
        .replace(/^[\s:\-\–—]+/, '')
        .trim();

    return {
        rif: '',
        nombre: soloNombre
    };
}

function aplicarTextoSeniat(textoCrudo) {
    var datos = limpiarNombreSeniat(textoCrudo);
    if (!datos.nombre && !datos.rif) return;

    if (datos.rif && $(seniatOrigenSelector).length) {
        $(seniatOrigenSelector).val(datos.rif).trigger('change');
    }

    if (datos.nombre && $(seniatDestinoSelector).length) {
        $(seniatDestinoSelector).val(datos.nombre).trigger('change');
    }

    $('#texto_pegar_seniat').val('');
    $('#modalSeniat').modal('hide');

    if (typeof toastr !== 'undefined') {
        toastr.success(datos.rif ? 'RIF y nombre cargados.' : 'Dato cargado: ' + datos.nombre);
    }
}
var seniatOrigenSelector = '#rif';
var seniatDestinoSelector = '#nombre';


function abrirModalSeniat(selectorOrigen, selectorDestino) {
    seniatOrigenSelector = selectorOrigen || '#rif';
    seniatDestinoSelector = selectorDestino || '#nombre';


    var valorActual = ($(seniatOrigenSelector).val() || '')
        .replace(/[^a-zA-Z0-9]/g, '')
        .toUpperCase();

    if (!valorActual) {
        if (typeof toastr !== 'undefined') {
            toastr.warning('Primero ingresa una cédula o RIF.');
        } else {
            alert('Primero ingresa una cédula o RIF.');
        }
        $(seniatOrigenSelector).focus();
        return;
    }

    $(seniatOrigenSelector).val(valorActual);
    $('#seniat_dato_actual').val(valorActual);
    $('#texto_pegar_seniat').val('');

    $('#modalSeniat').modal('show');
    setTimeout(function () {
        $('#texto_pegar_seniat').focus();
    }, 300);
}

function copiarDatoSeniat() {
    var dato = $('#seniat_dato_actual').val();
    if (!dato) return;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(dato);
    } else {
        var temp = document.getElementById('seniat_dato_actual');
        temp.select();
        document.execCommand('copy');
    }

    if (typeof toastr !== 'undefined') {
        toastr.info('Copiado: ' + dato);
    }
}

function abrirPortalSeniat() {
    var url = 'https://contribuyente.seniat.gob.ve/BuscaRif/BuscaRif.jsp';
    var width = 640;
    var height = 540;
    var left = (screen.width / 2) - (width / 2);
    var top = (screen.height / 2) - (height / 2);

    window.open(
        url,
        'SeniatConsulta',
        'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=' + width + ',height=' + height + ',top=' + top + ',left=' + left
    );
}

function autocompletarDesdeSeniat(e) {
    var clipboardData = e.clipboardData || window.clipboardData;
    var textoPegado = clipboardData ? clipboardData.getData('text') : '';

    if (textoPegado) {
        e.preventDefault();
        aplicarTextoSeniat(textoPegado);
    }
}

 function conMayusculas(field) {
            field.value = field.value.toUpperCase()
}
				</script>
			@endpush
    