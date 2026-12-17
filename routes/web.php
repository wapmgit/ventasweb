<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ArticulosController;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\ProveedoresController;
use App\Http\Controllers\VendedoresController;
use App\Http\Controllers\ComprasController;
use App\Http\Controllers\VentasController;
use App\Http\Controllers\ApartadoController;
use App\Http\Controllers\PedidosController;
use App\Http\Controllers\GastosController;
use App\Http\Controllers\TgastoController;
use App\Http\Controllers\AjustesController;
use App\Http\Controllers\CxcobrarController;
use App\Http\Controllers\CxpagarController;
use App\Http\Controllers\ReportesventasController;
use App\Http\Controllers\ReportescomprasController;
use App\Http\Controllers\ReportesarticulosController;
use App\Http\Controllers\ComisionesController;
use App\Http\Controllers\SistemaController;
use App\Http\Controllers\BancoController;
use App\Http\Controllers\CtasconController;
use App\Http\Controllers\MonedasController;
use App\Http\Controllers\RutasController;
use App\Http\Controllers\PedidoSheinController;
use App\Http\Controllers\CampanaController;
use App\Http\Controllers\FiscalController;
use App\Http\Controllers\TelegramBotController;


Route::get('/', function () {
    return view('auth/login');
});


Auth::routes();
Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
//categorias
Route::get('icategoria', [CategoriaController::class, 'index'])->name('icategoria');
Route::get('newcategoria', [CategoriaController::class, 'create'])->name('newcategoria');
Route::post('guardarcategoria', [CategoriaController::class, 'store'])->name('guardarcategoria');
Route::get('editcategoria/{id}', [CategoriaController::class, 'edit'])->name('editcategoria');
Route::post('updatecategoria', [CategoriaController::class, 'update'])->name('updatecategoria');
Route::post('recalcularcategoria', [CategoriaController::class, 'recalcular'])->name('recalcularcategoria');
Route::get('showcategoria/{id}', [CategoriaController::class, 'show'])->name('showcategoria');
//articulos
Route::get('articulos', [ArticulosController::class, 'index'])->name('articulos');
Route::get('newarticulo', [ArticulosController::class, 'create'])->name('newarticulo');
Route::post('guardararticulo', [ArticulosController::class, 'store'])->name('guardararticulo');
Route::post('altaarticulo', [ArticulosController::class, 'destroy'])->name('altaarticulo');
Route::get('editarticulo/{id}', [ArticulosController::class, 'edit'])->name('editarticulo');
Route::get('kardexarticulo/{id}', [ArticulosController::class, 'kardex'])->name('kardexarticulo');
Route::get('etiquetarticulo/{id}', [ArticulosController::class, 'etiquetarticulo'])->name('etiquetarticulo');
Route::get('detalleventa/{id}', [ArticulosController::class, 'detalleventa'])->name('detalleventa');
Route::get('detalleajuste/{id}', [ArticulosController::class, 'detalleajuste'])->name('detalleajuste');
Route::get('detallecompra/{id}', [ArticulosController::class, 'detallecompra'])->name('detallecompra');
Route::get('showarticulo/{id}', [ArticulosController::class, 'show'])->name('showarticulo');
Route::post('updatearticulo', [ArticulosController::class, 'update'])->name('updatearticulo');
Route::post('validart', [ArticulosController::class, 'validar'])->name('validart');
Route::get('reporteetiquetas', [ArticulosController::class, 'reporteetiquetas'])->name('reporteetiquetas');
Route::get('aggnuevogrupo', [ArticulosController::class, 'aggnuevogrupo'])->name('aggnuevogrupo');
Route::get('deletegrupo', [ArticulosController::class, 'deletegrupo'])->name('deletegrupo');
Route::get('migrar-imagenes-articulos', [ArticulosController::class, 'migrarNombresImagenes'])->name('migrarNombresImagenes');


Route::get('clientes', [ClientesController::class, 'index'])->name('clientes');
Route::get('newcliente', [ClientesController::class, 'create'])->name('newcliente');
Route::post('guardarcliente', [ClientesController::class, 'store'])->name('guardarcliente');
Route::get('editcliente/{id}', [ClientesController::class, 'edit'])->name('editcliente');
Route::post('updatecliente', [ClientesController::class, 'update'])->name('updatecliente');
Route::get('notasadm', [ClientesController::class, 'notas'])->name('notasadm');
Route::get('edocuenta/{id}', [ClientesController::class, 'show'])->name('edocuenta');
 Route::get('aclientes', [ClientesController::class, 'reporteclientes'])->name('aclientes');
 Route::post('validarcliente', [ClientesController::class, 'validar'])->name('validarcliente');
 Route::post('recibodocumento', [ClientesController::class, 'detallerecibos'])->name('recibodocumento');
 Route::post('detallenc', [ClientesController::class, 'detallenc'])->name('detallenc');
 Route::post('loadclientescsv', [ClientesController::class, 'loadcsv'])->name('loadclientescsv');
  Route::get('repclientes', [ClientesController::class, 'repclientes'])->name('repclientes');
//proveedores
Route::get('proveedores', [ProveedoresController::class, 'index'])->name('proveedores');
Route::get('newproveedor', [ProveedoresController::class, 'create'])->name('newproveedor');
Route::post('guardarproveedor', [ProveedoresController::class, 'store'])->name('guardarproveedor');
Route::get('notasadmp', [ProveedoresController::class, 'notas'])->name('notasadmp');
Route::get('editproveedor/{id}', [ProveedoresController::class, 'edit'])->name('editproveedor');
Route::get('historico/{id}', [ProveedoresController::class, 'historico'])->name('historico');
Route::get('repproveedores', [ProveedoresController::class, 'repproveedores'])->name('repproveedores');
Route::post('updateproveedor', [ProveedoresController::class, 'update'])->name('updateproveedor');
Route::post('validarif', [ProveedoresController::class, 'validar'])->name('validarif');
//vendedores
Route::get('updatevendedor', [VendedoresController::class, 'update'])->name('updatevendedor');
Route::get('vendedores', [VendedoresController::class, 'index'])->name('vendedores');
Route::get('newvendedor', [VendedoresController::class, 'create'])->name('newvendedor');
Route::post('guardarvendedor', [VendedoresController::class, 'store'])->name('guardarvendedor');
Route::get('editarvendedor/{id}', [VendedoresController::class, 'edit'])->name('editarvendedor');
Route::get('clientesvendedor/{id}', [VendedoresController::class, 'show'])->name('clientesvendedor');
//rutas
Route::get('iruta', [RutasController::class, 'index'])->name('iruta');
Route::get('newruta', [RutasController::class, 'create'])->name('newruta');
Route::post('saveruta', [RutasController::class, 'store'])->name('saveruta');
Route::get('editruta/{id}', [RutasController::class, 'edit'])->name('editruta');
Route::post('updateruta', [RutasController::class, 'update'])->name('updateruta');
Route::get('showruta/{id}', [RutasController::class, 'show'])->name('showruta');
//compras 
Route::get('compras', [ComprasController::class, 'index'])->name('compras');
Route::get('newcompra', [ComprasController::class, 'create'])->name('newcompra');
Route::post('guardarcompra', [ComprasController::class, 'store'])->name('guardarcompra');
Route::get('showcompra/{id}', [ComprasController::class, 'show'])->name('showcompra');
Route::get('faccompra/{id}', [ComprasController::class, 'facturar'])->name('faccompra');
Route::get('etiquetascompra/{id}', [ComprasController::class, 'etiquetas'])->name('etiquetascompra');
Route::get('importarne/{id}', [ComprasController::class, 'importarne'])->name('importarne');
Route::post('anularcompra', [ComprasController::class, 'destroy'])->name('anularcompra');
Route::post('almacenaproveedor', [ComprasController::class, 'almacena'])->name('almacenaproveedor');
Route::post('almacenaarticulo', [ComprasController::class, 'almacenaart'])->name('almacenaarticulo');
Route::post('validarif', [ComprasController::class, 'validar'])->name('validarif');
Route::post('validarcodigo', [ComprasController::class, 'validarcod'])->name('validarcodigo');
Route::post('anulareciboc', [ComprasController::class, 'anular'])->name('anulareciboc');
Route::post('almacenanota', [ComprasController::class, 'almacenanota'])->name('almacenanota');
Route::post('actuartic', [ComprasController::class, 'actuartic'])->name('actuartic');
Route::get('ajustecompra', [ComprasController::class, 'ajustec'])->name('ajustecompra');
Route::post('actpreciocompra', [ComprasController::class, 'actpreciocompra'])->name('actpreciocompra');
//ventas
Route::get('ventas', [VentasController::class, 'index'])->name('ventas');
Route::get('newventa', [VentasController::class, 'create'])->name('newventa');
Route::post('guardarventa', [VentasController::class, 'store'])->name('guardarventa');
Route::post('almacenacliente', [VentasController::class, 'almacena'])->name('almacenacliente');
Route::get('showdevolucion/{id}', [VentasController::class, 'showdevolucion'])->name('showdevolucion');
Route::post('ajusfechafac', [VentasController::class, 'ajusfechafac'])->name('ajusfechafac');
Route::post('devoluparcial', [VentasController::class, 'devoluparcial'])->name('devoluparcial');
Route::get('facventa/{id}', [VentasController::class, 'facturar'])->name('facventa');
Route::post('devolucion', [VentasController::class, 'devolucion'])->name('devolucion');
Route::post('refrescar', [VentasController::class, 'refrescar'])->name('refrescar');
Route::get('recibo/{id}', [ventasController::class, 'recibo'])->name('recibo');
Route::get('recibo58/{id}', [ventasController::class, 'recibo58'])->name('recibo58');
Route::get('recibobs/{id}', [ventasController::class, 'recibobs'])->name('recibobs');
Route::get('tnotabs/{id}', [ventasController::class, 'notabs'])->name('tnotabs');
Route::get('tnotads/{id}', [ventasController::class, 'notads'])->name('tnotads');
Route::get('tnota2ds/{id}', [ventasController::class, 'nota2ds'])->name('tnota2ds');
Route::get('tcarta/{id}', [ventasController::class, 'show'])->name('tcarta');
Route::get('fbs/{id}', [ventasController::class, 'fbs'])->name('fbs');
Route::post('anulforma', [ventasController::class, 'anulforma'])->name('anulforma');
Route::post('anularecibo', [ventasController::class, 'anular'])->name('anularecibo');
Route::post('validarcventa', [ventasController::class, 'validar'])->name('validarcventa');
Route::post('ventacxc', [ventasController::class, 'vcxc'])->name('ventacxc');
Route::get('visor', [ventasController::class, 'visorprecio'])->name('visor');


//gastos
Route::get('gastos', [GastosController::class, 'index'])->name('gastos');
Route::get('newgasto', [GastosController::class, 'create'])->name('newgasto');
Route::post('guardargasto', [GastosController::class, 'store'])->name('guardargasto');
Route::post('anulargasto/{id}', [GastosController::class, 'destroy'])->name('anulargasto');
Route::get('showgasto/{id}', [GastosController::class, 'show'])->name('showgasto');
//tipogasto
Route::get('itgasto', [TgastoController::class, 'index'])->name('itgasto');
Route::get('newtgasto', [TgastoController::class, 'create'])->name('newtgasto');
Route::post('savetgasto', [TgastoController::class, 'store'])->name('savetgasto');
Route::get('edittgasto/{id}', [TgastoController::class, 'edit'])->name('edittgasto');
Route::post('updatetgasto', [TgastoController::class, 'update'])->name('updatetgasto');
//pedidos
Route::get('pedidos', [PedidosController::class, 'index'])->name('pedidos');
Route::get('newpedido', [PedidosController::class, 'create'])->name('newpedido');
Route::post('guardarpedido', [PedidosController::class, 'store'])->name('guardarpedido');
Route::get('showpedido/{id}', [PedidosController::class, 'show'])->name('showpedido');
Route::get('ajustepv/{id}', [PedidosController::class, 'ajustepv'])->name('ajustepv');
Route::get('ajustepedido', [PedidosController::class, 'ajuste'])->name('ajustepedido');
Route::post('facpedido', [PedidosController::class, 'facturar'])->name('facpedido');
Route::post('anularpedido', [PedidosController::class, 'destroy'])->name('anularpedido');
Route::get('reportepedido', [PedidosController::class, 'reporte'])->name('reportepedido');
Route::get('pedidoruta', [PedidosController::class, 'repedidos'])->name('pedidoruta');
Route::post('devolucionpedido', [PedidosController::class, 'devolucionpedido'])->name('devolucionpedido');
Route::post('addarticulo', [PedidosController::class, 'addart'])->name('addarticulo');
Route::get('pdescargados', [PedidosController::class, 'descargados'])->name('pdescargados');
Route::get('bajarpedido/{id}', [PedidosController::class, 'bajarpedido'])->name('bajarpedido');
Route::get('recibop/{id}', [PedidosController::class, 'recibo'])->name('recibop');
Route::get('recibo58pventa/{id}', [PedidosController::class, 'recibo58pventa'])->name('recibo58pventa');
Route::get('recibo58p/{id}', [PedidosController::class, 'recibo58p'])->name('recibo58p');
Route::get('recibopedido/{id}', [PedidosController::class, 'recibopedido'])->name('recibopedido');
Route::get('recibobsp/{id}', [PedidosController::class, 'recibobs'])->name('recibobsp');
Route::get('tnotabsp/{id}', [PedidosController::class, 'notabs'])->name('tnotabsp');
Route::get('tnotadsp/{id}', [PedidosController::class, 'notads'])->name('tnotadsp');
Route::get('tcartap/{id}', [PedidosController::class, 'tcartap'])->name('tcartap');
Route::get('fbsp/{id}', [PedidosController::class, 'fbs'])->name('fbsp');
Route::get('revisionpedidos', [PedidosController::class, 'revisionpedidos'])->name('revisionpedidos');
Route::get('pedidoanul/{id}', [PedidosController::class, 'pedidoanul'])->name('pedidoanul');

// apartados
Route::get('apartado', [ApartadoController::class, 'index'])->name('apartado');
Route::get('newapartado', [ApartadoController::class, 'create'])->name('newapartado');
Route::post('guardarapartado', [ApartadoController::class, 'store'])->name('guardarapartado');
Route::get('reciboapar/{id}', [ApartadoController::class, 'recibo'])->name('reciboapar');
Route::get('tcartaapar/{id}', [ApartadoController::class, 'show'])->name('tcartaapar');
Route::get('tcartaimpor/{id}', [ApartadoController::class, 'showimportado'])->name('tcartaimpor');
Route::post('anularapartado', [ApartadoController::class, 'destroy'])->name('anularapartado');
Route::get('abonoapartado/{id}', [ApartadoController::class, 'abonoapartado'])->name('abonoapartado');
Route::post('saveabono', [ApartadoController::class, 'saveabono'])->name('saveabono');
Route::get('reciboapartado/{id}', [ApartadoController::class, 'reciboapartado'])->name('reciboapartado');
Route::post('facapartado', [ApartadoController::class, 'facturar'])->name('facapartado');
Route::post('recargoapartado', [ApartadoController::class, 'recargo'])->name('recargoapartado');
//reporte apartado
Route::get('reporteapartados', [ApartadoController::class, 'reporteapartados'])->name('reporteapartados');
Route::get('apartadosresumen', [ApartadoController::class, 'apartadosresumen'])->name('apartadosresumen');
//ajuste
Route::get('ajustes', [AjustesController::class, 'index'])->name('ajustes');
Route::get('newajuste', [AjustesController::class, 'create'])->name('newajuste');
Route::post('guardaajuste', [AjustesController::class, 'store'])->name('guardaajuste');
Route::post('anulaajuste', [AjustesController::class, 'anulaajuste'])->name('anulaajuste');
Route::get('showajuste/{id}', [AjustesController::class, 'show'])->name('showajuste');
Route::post('loadcsv', [AjustesController::class, 'loadcsv'])->name('loadcsv');
Route::get('etiquetasajuste/{id}', [AjustesController::class, 'etiquetas'])->name('etiquetasajuste');
//cxc
Route::get('cxc', [CxcobrarController::class, 'index'])->name('cxc');
Route::get('showcxc/{id}', [CxcobrarController::class, 'show'])->name('showcxc');
Route::get('shownd/{id}', [CxcobrarController::class, 'shownd'])->name('shownd');
Route::get('showret/{id}', [CxcobrarController::class, 'showret'])->name('showret');
Route::get('showdetalle/{id}', [CxcobrarController::class, 'detalle'])->name('showdetalle');
Route::post('abonarcxc', [CxcobrarController::class, 'store'])->name('abonarcxc');
Route::post('abonarnc', [CxcobrarController::class, 'aplicanc'])->name('abonarnc');
Route::get('pagocxc', [CxcobrarController::class, 'pagocxc'])->name('pagocxc');
Route::get('pagocxcnd', [CxcobrarController::class, 'pagond'])->name('pagocxcnd');
Route::get('pasarfl', [CxcobrarController::class, 'pasarfl'])->name('pasarfl');
Route::get('apliret', [CxcobrarController::class, 'apliret'])->name('apliret');
Route::get('multiplecxc', [CxcobrarController::class, 'multiple'])->name('multiplecxc');
Route::post('anularnotadm', [CxcobrarController::class, 'anularnotadm'])->name('anularnotadm');
Route::post('saverecargo', [CxcobrarController::class, 'saverecargo'])->name('saverecargo');
//cxp
Route::get('cxp', [CxpagarController::class, 'index'])->name('cxp');
Route::get('showcxp/{id}', [CxpagarController::class, 'show'])->name('showcxp');
Route::get('shownota/{id}', [CxpagarController::class, 'shownota'])->name('shownota');
Route::post('abonarncp', [CxpagarController::class, 'aplicanc'])->name('abonarncp');
Route::get('showdetallecompra/{id}', [CxpagarController::class, 'detalle'])->name('showdetallecompra');
Route::get('showdetallegasto/{id}', [CxpagarController::class, 'detallegasto'])->name('showdetallegasto');
Route::post('abonarcxp', [CxpagarController::class, 'store'])->name('abonarcxp');
Route::get('retcompra', [CxpagarController::class, 'retencion'])->name('retcompra');
Route::get('retgasto', [CxpagarController::class, 'retenciongasto'])->name('retgasto');
Route::get('pagocxp', [CxpagarController::class, 'pago'])->name('pagocxp');
Route::get('multiplecxp', [CxpagarController::class, 'multiple'])->name('multiplecxp');
Route::post('anularnotadmproveedor', [CxpagarController::class, 'anularnotadmproveedor'])->name('anularnotadmproveedor');

//informes de ventas
Route::get('resumenventas', [ReportesventasController::class, 'ventas'])->name('resumenventas');
Route::get('cortecaja', [ReportesventasController::class, 'corte'])->name('cortecaja');
Route::get('detalleingresos', [ReportesventasController::class, 'cobranza'])->name('detalleingresos');
Route::get('reportecxc', [ReportesventasController::class, 'cuentascobrar'])->name('reportecxc');
Route::get('reportecxcv', [ReportesventasController::class, 'cuentascobrarv'])->name('reportecxcv');
Route::get('utilidadventas', [ReportesventasController::class, 'utilidad'])->name('utilidadventas');
Route::get('ventasarticulo', [ReportesventasController::class, 'ventasarticulo'])->name('ventasarticulo');
Route::get('cajaventas', [ReportesventasController::class, 'cajaventas'])->name('cajaventas');
Route::get('ventacaja', [ReportesventasController::class, 'ventacaja'])->name('ventacaja');
Route::get('libroventas', [ReportesventasController::class, 'librov'])->name('libroventas');
Route::get('correlativof', [ReportesventasController::class, 'correlativo'])->name('correlativof');
Route::get('ventasdivisas', [ReportesventasController::class, 'ventasdivisas'])->name('ventasdivisas');
Route::get('reportecxcvencida', [ReportesventasController::class, 'reportecxcvencida'])->name('reportecxcvencida');
Route::get('resumendiario', [ReportesventasController::class, 'resumendiario'])->name('resumendiario');
Route::get('ventasproveedor', [ReportesventasController::class, 'ventasproveedor'])->name('ventasproveedor');
Route::get('repnotadmc', [ReportesventasController::class, 'repnotadmc'])->name('repnotadmc');


//informes compras
Route::get('resumencompras', [ReportescomprasController::class, 'compras'])->name('resumencompras');
Route::get('resumengastos', [ReportescomprasController::class, 'gastos'])->name('resumengastos');
Route::get('retenciones', [ReportescomprasController::class, 'listaretenciones'])->name('retenciones');
Route::post('editretencion', [ReportescomprasController::class, 'ajustecorre'])->name('editretencion');
Route::post('anularetencion', [ReportescomprasController::class, 'destroyretencion'])->name('anularetencion');
Route::get('printretencion/{id}', [ReportescomprasController::class, 'verretencion'])->name('printretencion');
Route::get('certificado/{id}', [ReportescomprasController::class, 'certificado'])->name('certificado');
Route::get('reportecxp', [ReportescomprasController::class, 'cuentaspagar'])->name('reportecxp');
Route::get('detallegresos', [ReportescomprasController::class, 'pagos'])->name('detallegresos');
Route::get('comprasarticulo', [ReportescomprasController::class, 'comprasarticulo'])->name('comprasarticulo');
Route::get('reportecxpvencida', [ReportescomprasController::class, 'reportecxpvencida'])->name('reportecxpvencida');
Route::get('comprasproveedor', [ReportescomprasController::class, 'comprasproveedor'])->name('comprasproveedor');
Route::get('librocompras', [ReportescomprasController::class, 'libroc'])->name('librocompras');
Route::get('repseriales', [ReportescomprasController::class, 'seriales'])->name('repseriales');
Route::get('editserial', [ReportescomprasController::class, 'editserial'])->name('editserial');
Route::get('reportevence', [ReportescomprasController::class, 'reportevence'])->name('reportevence');
Route::get('repnotadmp', [ReportescomprasController::class, 'repnotadmp'])->name('repnotadmp');

// informes articulos
Route::get('reportearticulos', [ReportesarticulosController::class, 'articulos'])->name('reportearticulos');
Route::get('valorizado', [ReportesarticulosController::class, 'valorizado'])->name('valorizado');
Route::get('listaprecios', [ReportesarticulosController::class, 'listaprecio'])->name('listaprecios');
Route::get('listapreciosdesc', [ReportesarticulosController::class, 'listapreciosdesc'])->name('listapreciosdesc');
Route::get('tomainventario', [ReportesarticulosController::class, 'tomainventario'])->name('tomainventario');
Route::get('actstock', [ReportesarticulosController::class, 'actstockinv'])->name('actstock');
Route::get('stockcero', [ReportesarticulosController::class, 'cero'])->name('stockcero');
Route::get('catalogo', [ReportesarticulosController::class, 'catalogo'])->name('catalogo');
Route::get('resumen', [ReportesarticulosController::class, 'resumen'])->name('resumen');
Route::get('inventariofecha', [ReportesarticulosController::class, 'inventariofecha'])->name('inventariofecha');
Route::get('catalogo.pdf', [ReportesarticulosController::class, 'descargarPdf'])->name('catalogo.pdf');
//banco
Route::get('bancos', [BancoController::class, 'index'])->name('bancos');
Route::get('editbanco/{id}', [BancoController::class, 'edit'])->name('editbanco');
Route::get('updatebanco', [BancoController::class, 'update'])->name('updatebanco');
Route::post('almacenarbanco', [BancoController::class, 'store'])->name('almacenarbanco');
Route::post('adddebito', [BancoController::class, 'adddebito'])->name('adddebito');
Route::post('addcredito', [BancoController::class, 'addcredito'])->name('addcredito');
Route::post('addtraspaso', [BancoController::class, 'addtraspaso'])->name('addtraspaso');
Route::post('movimientos', [BancoController::class, 'movimientos'])->name('movimientos');
Route::post('movcuentas', [BancoController::class, 'cuentas'])->name('movcuentas');
Route::get('showbanco/{id}', [BancoController::class, 'show'])->name('showbanco');
Route::get('detallebanco/{id}', [BancoController::class, 'detalle'])->name('detallebanco');
Route::get('consultaban/{id}', [BancoController::class, 'consulta'])->name('consultaban');
Route::get('showrecibo/{id}', [BancoController::class, 'recibo'])->name('showrecibo');
Route::post('delmov', [BancoController::class, 'delete'])->name('delmov');
Route::get('resumenbancos', [BancoController::class, 'resumen'])->name('resumenbancos');
Route::get('saldobancos', [BancoController::class, 'saldo'])->name('saldobancos');

//cuentasclasificaion
Route::get('ctascon', [CtasconController::class, 'index'])->name('ctascon');
Route::get('newcta', [CtasconController::class, 'create'])->name('newcta');
Route::post('addcta', [CtasconController::class, 'store'])->name('addcta');
Route::get('editca/{id}', [CtasconController::class, 'edit'])->name('editca');
Route::post('updatecta', [CtasconController::class, 'update'])->name('updatecta');
 //comisiones
Route::get('comisiones', [ComisionesController::class, 'index'])->name('comisiones');
Route::get('detallecomision/{id}', [ComisionesController::class, 'detalle'])->name('detallecomision');
Route::get('vercomisiondetallada/{id}', [ComisionesController::class, 'vercomisiondetallada'])->name('vercomisiondetallada');
Route::get('detallecomisionp/{id}', [ComisionesController::class, 'detallepagadas'])->name('detallecomisionp');
Route::get('showcomision/{id}', [ComisionesController::class, 'show'])->name('showcomision');
Route::post('guardarcomision', [ComisionesController::class, 'store'])->name('guardarcomision');
Route::get('comisionxp', [ComisionesController::class, 'comixpagar'])->name('comisionxp');
Route::post('pagarcomision', [ComisionesController::class, 'pagar'])->name('pagarcomision');
Route::get('recibocomision/{id}', [ComisionesController::class, 'recibo'])->name('recibocomision');
Route::get('listarecibos/{id}', [ComisionesController::class, 'lista'])->name('listarecibos');
Route::get('comisionespagadas', [ComisionesController::class, 'pagadas'])->name('comisionespagadas');
Route::get('detallecomisionfiltro', [ComisionesController::class, 'detallecomisionfiltro'])->name('detallecomisionfiltro');
Route::get('ajustaregla', [ComisionesController::class, 'ajustaregla'])->name('ajustaregla');
//campañas
Route::get('campana', [CampanaController::class, 'index'])->name('campana');
Route::get('newcampana', [CampanaController::class, 'create'])->name('newcampana');
Route::post('guardarcampana', [CampanaController::class, 'store'])->name('guardarcampana');
Route::get('showcampana/{id}', [CampanaController::class, 'show'])->name('showcampana');
Route::post('cerrarcampana', [CampanaController::class, 'cerrarcampana'])->name('cerrarcampana'); 
Route::get('comicampana/{id}', [CampanaController::class, 'comicampana'])->name('comicampana');
Route::post('generarcomisionshein', [CampanaController::class, 'generarcomisionshein'])->name('generarcomisionshein');
Route::get('comisionvendedorshein', [CampanaController::class, 'comisionvendedorshein'])->name('comisionvendedorshein');
Route::get('showcomishein/{id}', [CampanaController::class, 'showcomishein'])->name('showcomishein');
Route::post('saveabonocomishein', [CampanaController::class, 'saveabonocomishein'])->name('saveabonocomishein');
Route::post('estatuscampana', [CampanaController::class, 'estatuscampana'])->name('estatuscampana'); 

//pedido shein
Route::get('pedidoshein', [PedidoSheinController::class, 'index'])->name('pedidoshein');
Route::get('newpedidoshein', [PedidoSheinController::class, 'create'])->name('newpedidoshein');
Route::post('guardarpedidoshein', [PedidoSheinController::class, 'store'])->name('guardarpedidoshein');
Route::get('showpedidoshein/{id}', [PedidoSheinController::class, 'show'])->name('showpedidoshein');
Route::post('addarticuloshein', [PedidoSheinController::class, 'addart'])->name('addarticuloshein');
Route::get('ajustepedidoshein', [PedidoSheinController::class, 'ajuste'])->name('ajustepedidoshein');
Route::get('abonopedidoshein/{id}', [PedidoSheinController::class, 'abonopedido'])->name('abonopedidoshein');
Route::post('saveabonoshein', [PedidoSheinController::class, 'saveabono'])->name('saveabonoshein');
Route::post('anularpedidoshein', [PedidoSheinController::class, 'destroy'])->name('anularpedidoshein');
Route::get('recibopedidoshein/{id}', [PedidoSheinController::class, 'recibopedido'])->name('recibopedidoshein');
Route::get('reportecxcshein', [PedidoSheinController::class, 'cobrarshein'])->name('reportecxcshein');
Route::get('detalleingresoshein', [PedidoSheinController::class, 'cobranza'])->name('detalleingresoshein');
Route::post('ventacxcshein', [PedidoSheinController::class, 'vcxcshein'])->name('ventacxcshein');
Route::post('anulareciboshein', [PedidoSheinController::class, 'anularecibo'])->name('anulareciboshein');
// sistema
Route::get('tasas', [SistemaController::class, 'acttasas'])->name('tasas');
Route::post('updatetasas', [SistemaController::class, 'update'])->name('updatetasas');
Route::post('updateuser', [SistemaController::class, 'updtuser'])->name('updateuser');
Route::post('updatepass', [SistemaController::class, 'updatepass'])->name('updatepass');
Route::get('showusuarios', [SistemaController::class, 'usuarios'])->name('showusuarios');
Route::post('newuser', [SistemaController::class, 'newuser'])->name('newuser');
Route::get('ayuda', [SistemaController::class, 'ayuda'])->name('ayuda');
Route::get('logs', [SistemaController::class, 'logs'])->name('logs');
Route::get('calc', [SistemaController::class, 'calculador'])->name('calc');
Route::get('bloc', [SistemaController::class, 'blocn'])->name('bloc');
Route::get('acercade', [SistemaController::class, 'info'])->name('acercade');
Route::get('sininternet', [SistemaController::class, 'sininternet'])->name('sininternet');
Route::get('empresa', [SistemaController::class, 'empresa'])->name('empresa');
Route::post('updatempresa', [SistemaController::class, 'updatempresa'])->name('updatempresa');
Route::get('balance', [SistemaController::class, 'balance'])->name('balance');
Route::post('actualizartema', [SistemaController::class, 'actualizarTema'])->name('actualizartema');
Route::get('vertasas', [SistemaController::class, 'vertasas'])->name('vertasas');
// monedas
Route::get('monedas', [MonedasController::class, 'index'])->name('monedas');
Route::get('newmoneda', [MonedasController::class, 'create'])->name('newmoneda');
Route::post('savemoneda', [MonedasController::class, 'store'])->name('savemoneda');
Route::get('editmoneda/{id}', [MonedasController::class, 'edit'])->name('editmoneda');
Route::post('updatemoneda', [MonedasController::class, 'update'])->name('updatemoneda');
//de la fiscal
Route::get('/test-fiscal', [FiscalController::class, 'probarImpresora']);
Route::get('/test-serial', [FiscalController::class, 'consultarSerial']);
Route::get('/test-status', [FiscalController::class, 'consultarStatus']);
Route::get('/test-factura', [FiscalController::class, 'probarFactura']);
//de telegram
Route::post('/telegram/webhook', [TelegramBotController::class, 'webhook']);
