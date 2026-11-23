<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FilosofiLogoController extends Controller
{
    /**
     * Menampilkan halaman Filosofi Logo SIPENDAMPING
     */
    public function index()
    {
        return view('filosofi_logo');
    }
}
