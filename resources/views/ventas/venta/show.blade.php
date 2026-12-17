@extends ('layouts.master')
@section ('contenido')
<?php
$acum = 0;
$ceros = 5;
$acumnc = 0;

function add_ceros($numero, $ceros)
{
    $numero = $numero;
    $digitos = strlen($numero);
    $recibo = " ";
    for ($i = 0; $i < 8 - $digitos; $i++) {
        $recibo = $recibo . "0";
    }
    return $insertar_ceros = $recibo . $numero;
}

$cntser = 0;
$cntline = $cntser = 0;
$acumpeso = 0;
$tasa = floatval($venta->tasa) > 0 ? floatval($venta->tasa) : 1;
$totalBs = floatval($venta->total_venta) * $tasa;
$totalUsd = floatval($venta->total_venta);
?>

<style>
    .venta-invoice-card {
        background: #ffffff;
        border: 1px solid #dfe5ec;
        border-radius: 8px;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.05);
        padding: 20px;
        margin-bottom: 20px;
        position: relative;
    }
    .venta-top-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        border-bottom: 2px solid #e9eef5;
        padding-bottom: 12px;
        margin-bottom: 16px;
    }
    .venta-doc-badge {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 14px;
    }
    .cliente-info-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .cliente-info-row {
        margin-bottom: 6px;
        font-size: 13.5px;
        color: #1e293b;
    }
    .cliente-info-row:last-child {
        margin-bottom: 0;
    }
    .bimoneda-resumen-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    .bimoneda-card {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 14px;
        background: #ffffff;
    }
    .bimoneda-card.primary-bs {
        background: #f0fdf4;
        border-color: #86efac;
    }
    .bimoneda-card.ref-usd {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .bimoneda-label {
        font-size: 11.5px;
        text-transform: uppercase;
        font-weight: 700;
        color: #475569;
        letter-spacing: 0.4px;
    }
    .bimoneda-value {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
    }
    .bimoneda-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }
    #detalles thead th {
        background-color: #1e40af !important;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        padding: 8px 6px;
        border: 1px solid #1e3a8a;
    }
    #detalles tbody td {
        padding: 6px;
        font-size: 12.5px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    #detalles tbody tr:hover {
        background-color: #f8fafc;
    }
    .serial-row td {
        background-color: #f1f5f9;
        color: #334155;
        font-size: 12px;
        padding: 5px 10px !important;
    }
    .subtabla-card {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 12px;
        margin-top: 16px;
        background: #ffffff;
    }
    .subtabla-title {
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 10px;
        font-size: 14px;
        border-bottom: 1px solid #edf2f7;
        padding-bottom: 6px;
    }
    .subtabla-card thead th {
        background-color: #2563eb !important;
        color: #ffffff;
        font-size: 12px;
        padding: 6px;
    }
    .subtabla-card td, .subtabla-card th {
        font-size: 12px;
        padding: 6px;
    }
    .acciones-venta-bar {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 20px;
        padding-top: 14px;
        border-top: 1px solid #e2e8f0;
    }
    @media print {
        .no-print, .acciones-venta-bar {
            display: none !important;
        }
        .venta-invoice-card {
            box-shadow: none;
            border: none;
            padding: 0;
        }
    }
</style>

<div class="invoice p-3 mb-3 venta-invoice-card">
    {{-- Encabezado del sistema y número de documento --}}
    <div class="venta-top-bar">
        <h4 style="margin: 0; font-weight: 700; color: #0f172a;">
            <img src="{{ asset('dist/img/iconosistema.png') }}" title="NKS" style="height: 28px; margin-right: 6px;">
            SysVent@s
        </h4>
        <div class="venta-doc-badge">
            DOCUMENTO: <?php $idv = $venta->idventa; echo "NOT" . add_ceros($idv, $ceros); ?>
            &nbsp;|&nbsp; EMISIÓN: <?php echo date("d-m-Y", strtotime($venta->fecha_emi)); ?>
            &nbsp;|&nbsp; CONDICIÓN: {{ $venta->estado }}
        </div>
    </div>

    {{-- Datos de empresa --}}
    <div class="row invoice-info" style="margin-bottom: 14px;">
        @include('ventas.venta.empresa')
    </div>

    {{-- Datos del cliente --}}
    <div class="cliente-info-box">
        <div class="cliente-info-row">
            <strong>NOMBRE Y APELLIDO O RAZÓN SOCIAL:</strong> {{ $venta->nombre }}
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>RIF / CÉDULA:</strong> {{ $venta->cedula }}
        </div>
        <div class="cliente-info-row">
            <strong>DOMICILIO FISCAL:</strong> {{ $venta->direccion }}
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>TELF:</strong> {{ $venta->telefono }}
        </div>
    </div>

    {{-- Resumen bimoneda destacado (Bs y $) --}}


    {{-- Tabla principal de artículos --}}
    <div class="row">
        <div class="col-md-12">
            <div class="table-responsive">
                <table id="detalles" class="table table-bordered table-condensed" width="100%">
                    <thead>
                        <tr>
                            <th width="8%">Código</th>
                            <th width="6%" class="text-center">Ref ($)</th>
                            <th>Artículo</th>
                            <th width="5%" class="text-right">Cant.</th>
                            <th width="7%">Unidad</th>
                            <th width="10%" class="text-right">Precio (Bs)</th>
                            <th width="8%" class="text-right">Dscto.</th>
                            <th width="10%" class="text-right">P. Venta (Bs)</th>
                            <th width="13%" class="text-right">Subtotal (Bs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($detalles as $det)
                            <?php
                            if ($det->cantidad > 0) {
                                $cntline++;
                                $acumpeso = $acumpeso + (($det->cantidad * $det->cntgrp) * $det->peso);
                                $subLineaBs = (($det->cantidad * $det->precio_venta)) * $tasa;
                            ?>
                            <tr>
                                <td><?php echo $det->codigo; ?></td>
                                <td class="text-center"><?php echo number_format($det->precio, 2, ',', '.'); ?></td>
                                <td>
                                    <strong>{{ $det->articulo }}</strong>
                                    <span>
                                        <?php if ($det->iva > 0) { echo "(G)"; } else { echo "(E)"; } ?>
                                    </span>
                                </td>
                                <td class="text-right">{{ $det->cantidad }}</td>
                                <td>{{ $det->unidad }}</td>
                                <td class="text-right"><?php echo number_format($det->precio * $tasa, 2, ',', '.'); ?></td>
                                <td class="text-right">{{ $det->descuento }}%</td>
                                <td class="text-right"><?php echo number_format($det->precio_venta * $tasa, 2, ',', '.'); ?></td>
                                <td class="text-right"><strong><?php echo number_format($subLineaBs, 2, ',', '.'); ?></strong></td>
                            </tr>

                            <?php if ($seriales <> NULL) { ?>
                                @foreach($seriales as $ser)
                                    <?php if ($det->idarticulo == $ser->idarticulo) { $cntser++; ?>
                                    <tr class="serial-row">
                                        <td colspan="9">
                                            &nbsp;&nbsp;&nbsp;&nbsp;
                                            <strong>Chasis:</strong> {{ $ser->chasis }} &nbsp;|&nbsp;
                                            <strong>Motor:</strong> {{ $ser->motor }} &nbsp;|&nbsp;
                                            <strong>Color:</strong> {{ $ser->color }} &nbsp;|&nbsp;
                                            <strong>Placa:</strong> {{ $ser->placa }} &nbsp;|&nbsp;
                                            <strong>Año:</strong> {{ $ser->año }}
                                        </td>
                                    </tr>
                                    <?php } ?>
                                @endforeach
                            <?php } ?>
                            <?php } ?>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <?php if ($empresa->printpeso == 1) { ?>
                        <tr>
                            <td colspan="9" style="background-color: #f1f5f9;">
                                <strong>Items:</strong> <?php echo $cntline; ?> &nbsp;|&nbsp;
                                <strong>Peso Total:</strong> <?php echo $acumpeso; ?> Kg.
                            </td>
                        </tr>
                        <?php } ?>
						<tr style="background-color: #f8fafc;">
                            <th colspan="9">
                          <div class="bimoneda-resumen-grid" align="center">
						          <div class="bimoneda-card ref-usd">
									<div class="bimoneda-label">Referencia en Dólares ($)</div>
									<div class="bimoneda-value">$ <?php echo number_format($totalUsd, 2, ',', '.'); ?></div>
									<div class="bimoneda-sub">Tasa aplicada: <?php echo number_format($tasa, 2, ',', '.'); ?> Bs/$</div>
								</div>
								<div class="bimoneda-card primary-bs" align="center">
									<div class="bimoneda-label">Total en Bolívares</div>
									<div class="bimoneda-value">Bs <?php echo number_format($totalBs, 2, ',', '.'); ?></div>
									<div class="bimoneda-sub">
										<?php if ($venta->descuento > 0) {
											echo "Descuento: " . number_format(($venta->descuento * $tasa), 2, ',', '.') . " Bs";
										} else {
											echo "Sin descuento global";
										} ?>
									</div>
								</div>


						</div>
						</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Desglose de pagos --}}
        <?php if (count($recibos) > 0) { ?>
        <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
            <div class="subtabla-card">
                <div class="subtabla-title"><i class="fa fa-credit-card"></i> Desglose de Pago</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" width="100%">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th class="text-right">Monto</th>
                                <th class="text-right">Tasa</th>
                                <th class="text-right">Monto $</th>
                                <th class="text-right">Monto Bs</th>
                                <th>Ref.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recibos as $re)
                                <?php
                                $acum = $acum + $re->monto;
                                $montoReciboBs = floatval($re->monto) * $tasa;
                                ?>
                                <tr>
                                    <td>{{ $re->idbanco }}</td>
                                    <td class="text-right"><?php echo number_format($re->recibido, 2, ',', '.'); ?></td>
                                    <td class="text-right">
                                        <?php
                                        if ($re->idpago == 2) { echo number_format($re->tasap, 2, ',', '.'); }
                                        if ($re->idpago == 3) { echo number_format($re->tasab, 2, ',', '.'); }
                                        ?>
                                    </td>
                                    <td class="text-right"><?php echo number_format($re->monto, 2, ',', '.'); ?></td>
                                    <td class="text-right"><?php echo number_format($montoReciboBs, 2, ',', '.'); ?></td>
                                    <td>{{ $re->referencia }}</td>
                                </tr>
                            @endforeach

                            <?php if ($retencion != NULL) {
                                $acum = $acum + $retencion->mretd;
                                $retBs = floatval($retencion->mretd) * $tasa;
                            ?>
                                <tr>
                                    <td>RET</td>
                                    <td class="text-right"><?php echo number_format($retencion->mretd, 2, ',', '.'); ?></td>
                                    <td></td>
                                    <td class="text-right"><?php echo number_format($retencion->mretd, 2, ',', '.'); ?></td>
                                    <td class="text-right"><?php echo number_format($retBs, 2, ',', '.'); ?></td>
                                    <td></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr style="background-color: #f8fafc;">
                                <th colspan="3">Total Pagado</th>
                                <th class="text-right"><?php echo "$ " . number_format($acum, 2, ',', '.'); ?></th>
                                <th class="text-right"><?php echo "Bs " . number_format($acum * $tasa, 2, ',', '.'); ?></th>
                                <th><span id="total"><b></b></span></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <?php } ?>

        {{-- Notas de crédito aplicadas --}}
        <?php if (count($recibonc) > 0) { ?>
        <div class="col-lg-6 col-md-6 col-sm-12 col-xs-12">
            <div class="subtabla-card">
                <div class="subtabla-title"><i class="fa fa-file-o"></i> Nota de Crédito Aplicada</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" width="100%">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Usuario</th>
                                <th class="text-right">Monto $</th>
                                <th class="text-right">Monto Bs</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recibonc as $renc)
                                <?php
                                $acumnc = $acumnc + $renc->monto;
                                $ncBs = floatval($renc->monto) * $tasa;
                                ?>
                                <tr>
                                    <td>{{ $renc->fecha }}</td>
                                    <td>{{ $renc->user }}</td>
                                    <td class="text-right"><?php echo number_format($renc->monto, 2, ',', '.'); ?></td>
                                    <td class="text-right"><?php echo number_format($ncBs, 2, ',', '.'); ?></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background-color: #f8fafc;">
                                <th colspan="2">Total NC</th>
                                <th class="text-right"><?php echo "$ " . number_format($acumnc, 2, ',', '.'); ?></th>
                                <th class="text-right"><?php echo "Bs " . number_format($acumnc * $tasa, 2, ',', '.'); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <?php } ?>

        {{-- Fecha y hora de registro --}}
        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12" style="margin-top: 12px;">
            <p style="margin: 0; color: #475569; font-size: 13px;">
                <label for="num_comprobante" style="margin-bottom: 0;">Fecha de registro:</label>
                <?php echo " " . date("d-m-Y h:i:s a", strtotime($venta->fecha_hora)); ?>
            </p>
        </div>

        <input type="hidden" name="ruta" id="ruta" value="{{ $ruta }}">

        {{-- Botones de acción --}}
        @if(Auth::user()->nivel == "A")
            <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                <div class="acciones-venta-bar">
                    <button type="button" id="regresar" class="btn btn-danger btn-sm" data-dismiss="modal" title="Presione Alt+flecha izq. para regresar">
                        <i class="fa fa-arrow-left"></i> Regresar
                    </button>
                    <button type="button" id="nventa" class="btn btn-info btn-sm" data-dismiss="modal">
                        <i class="fa fa-plus"></i> Facturar
                    </button>
                    <button type="button" id="imprimir" class="btn btn-primary btn-sm" data-dismiss="modal">
                        <i class="fa fa-print"></i> Imprimir
                    </button>
                </div>
            </div>
        @else
            <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
                <div class="acciones-venta-bar">
                    <button type="button" id="regresarvc" class="btn btn-danger btn-sm" data-dismiss="modal" title="Presione Alt+flecha izq. para regresar">
                        <i class="fa fa-arrow-left"></i> Regresar
                    </button>
                    <button type="button" id="imprimirvc" class="btn btn-primary btn-sm" data-dismiss="modal">
                        <i class="fa fa-print"></i> Imprimir
                    </button>
                    <button type="button" id="nventavc" class="btn btn-info btn-sm" data-dismiss="modal">
                        <i class="fa fa-plus"></i> Facturar
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>

@push ('scripts')
<script src="{{ asset('dist/js/jspdf.min.js') }}"></script>
<script>
$(document).ready(function(){
    $('#imprimir').click(function(){
        document.getElementById('imprimir').style.display = "none";
        document.getElementById('regresar').style.display = "none";
        document.getElementById('nventa').style.display = "none";
        if (document.getElementById('footerp')) {
            document.getElementById('footerp').style.display = "none";
        }
        window.print();
        window.location.href = "/{{$ruta}}";
    });

    $('#regresar').on("click", function(){
        window.location.href = "/{{$ruta}}";
    });

    $('#imprimirvc').click(function(){
        document.getElementById('imprimirvc').style.display = "none";
        document.getElementById('regresarvc').style.display = "none";
        document.getElementById('nventavc').style.display = "none";
        if (document.getElementById('footerp')) {
            document.getElementById('footerp').style.display = "none";
        }
        window.print();
        window.location.href = "/{{$ruta}}";
    });

    $('#regresarvc').on("click", function(){
        window.location.href = "/{{$ruta}}";
    });

    $('#nventavc').on("click", function(){
        window.location.href = "/newventa";
    });

    $('#nventa').on("click", function(){
        window.location.href = "/newventa";
    });
});
</script>
@endpush
@endsection