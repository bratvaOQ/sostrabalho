<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function home()
    {
        // Todas as categorias do banco
        $categorias = DB::table('categorias')->orderBy('titulo')->get();

        return view('home', compact('categorias'));
    }
}
