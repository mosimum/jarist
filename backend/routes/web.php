<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Jarist API',
        'status' => 'ok',
        'app' => config('app.url'),
    ]);
});

if (app()->environment('local')) {
    Route::get('/dev/login/{user}', function (string $user) {
        $model = \App\Models\User::findOrFail($user);
        Auth::login($model);
        request()->session()->regenerate();

        return redirect('/admin');
    });
}
