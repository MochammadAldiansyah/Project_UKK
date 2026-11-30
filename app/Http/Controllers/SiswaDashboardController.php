<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SiswaDashboardController extends Controller
{
    public function index()
    {
        return view('dashboard.siswa.index');
    }

    public function absensi()
    {
        return view('dashboard.siswa.absensi');
    }

    public function jurnal()
    {
        return view('dashboard.siswa.jurnal');
    }
}
