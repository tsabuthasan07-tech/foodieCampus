<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LegalPageController extends Controller
{
    public function caraKerja()
    {
        return view('legal.cara-kerja');
    }

    public function syaratKetentuan()
    {
        return view('legal.syarat-ketentuan');
    }

    public function kebijakanPrivasi()
    {
        return view('legal.kebijakan-privasi');
    }
}
