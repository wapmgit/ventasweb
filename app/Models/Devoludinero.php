<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Devoludinero extends Model
{
      use HasFactory;
	protected $table='devoludinero';

    protected $primaryKey='idrecibo';

    public $timestamps=false;

    protected $fillable =[
    	
    	'idventa',
		'documento',
		'iddocumento',
    	'monto',
    	'idbanco',
    	'recibido',
    	'tasab',
    	'tasap',
		'referencia',
    	'fecha',
		'usuario'
    ];

    protected $guarded =[

    ];
}
