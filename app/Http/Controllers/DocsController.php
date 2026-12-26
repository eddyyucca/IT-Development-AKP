<?php

namespace App\Http\Controllers;

use App\Support\ApiDocs;

/** Halaman dokumentasi untuk developer: panduan cepat, port & link, endpoint (REST), dan teknologi. */
class DocsController extends Controller
{
    public function index()
    {
        return view('docs.index', ['groups' => ApiDocs::groups(), 'auth' => ApiDocs::AUTH, 'curl' => ApiDocs::CURL, 'ports' => ApiDocs::ports(), 'tech' => ApiDocs::tech()]);
    }
}
