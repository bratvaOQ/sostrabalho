<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Vaga;

class HomeController extends Controller
{
    public function home()
    {
        $categorias = Categoria::all();

        return view('home', compact('categorias'));
    }
}
