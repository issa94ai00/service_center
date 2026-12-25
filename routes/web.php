<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/admin/sso', function (Request $request) {
    $token = $request->query('token');
    if (! $token || ! cache()->has('damatech_sso_'.$token)) {
        abort(403, 'رابط الدخول المباشر غير صالح أو منتهي الصلاحية.');
    }

    $adminId = cache()->pull('damatech_sso_'.$token);
    Auth::guard('admin')->loginUsingId($adminId);
    if ($request->hasSession()) {
        $request->session()->regenerate();
    }

    return redirect('/');
});

Route::get('/{any}', fn () => view('app'))->where('any', '.*');
