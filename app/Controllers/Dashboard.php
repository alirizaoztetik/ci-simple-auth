<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $user = session('user');

        return view('dashboard', [
            'user'     => $user,
            // Negative after the license has expired
            'daysLeft' => $user['license_end_date'] === null
                ? null
                : (int) date_create('today')->diff(date_create($user['license_end_date']))->format('%r%a'),
        ]);
    }
}
