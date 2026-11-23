<?php

use App\Events\TestReverbEvent;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Local dev helper: page that loads Vite + Echo, so you can test Reverb in browser console.
Route::get('/reverb-test', function () {
    return view('reverb-test');
});

// Fire TestReverbEvent (public channel `test-reverb`) — only in local, so production never exposes this.
Route::get('/reverb-test/dispatch', function () {
    if (! app()->environment('local')) {
        abort(404);
    }

    event(new TestReverbEvent(0, 'Hello from Reverb (local dispatch test)!'));

    return response()->json(['ok' => true, 'message' => 'TestReverbEvent dispatched. Check the browser console on /reverb-test.']);
});
