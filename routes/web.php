<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Dashboard language switch (spec 7.1): saved on the user, or in the session on the login page.
Route::get('admin/locale/{locale}', function (string $locale) {
    session(['admin_locale' => $locale]);
    request()->user()?->forceFill(['locale' => $locale])->save();

    return redirect()->back(fallback: url(env('ADMIN_PATH', 'admin')));
})->whereIn('locale', ['ar', 'en'])->name('admin.locale');
