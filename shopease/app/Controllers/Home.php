<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        $data = ['title' => 'Shopease Online Store'];
        return view('frontend/home', $data);
    }
}
