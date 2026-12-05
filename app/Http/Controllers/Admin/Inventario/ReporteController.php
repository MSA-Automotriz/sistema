<?php

namespace App\Http\Controllers\Admin\Inventario;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.inventario.index');
    }

    public function kardex()
    {
        return redirect()->route('admin.inventario.kardex.form');
    }

    public function inventario()
    {
        return redirect()->route('admin.inventario.index');
    }
}
