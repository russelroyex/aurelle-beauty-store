<?php

use App\Http\Controllers\Admin\Settings\DemoDataController;
use Illuminate\Support\Facades\Route;

/*
| Settings → Demo data. Loaded from inside the settings group in routes/admin.php, so these are
| admin.settings.demo-data.* (Owner only, like all of Settings). Not on a public demo.
*/
Route::get('/demo-data', [DemoDataController::class, 'edit'])->name('demo-data.edit');
// Each limit has its own name (the third argument): unnamed limits share one counter per visitor,
// so the page's many /step calls would otherwise use up the 6 starts and refuse an import
// straight after a removal.
Route::post('/demo-data/remove', [DemoDataController::class, 'remove'])->middleware('throttle:6,1,demo-data-start')->name('demo-data.remove');
Route::post('/demo-data/import', [DemoDataController::class, 'import'])->middleware('throttle:6,1,demo-data-start')->name('demo-data.import');
Route::post('/demo-data/step', [DemoDataController::class, 'step'])->middleware('throttle:240,1,demo-data-step')->name('demo-data.step');
