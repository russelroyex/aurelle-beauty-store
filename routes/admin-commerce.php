<?php

use Illuminate\Support\Facades\Route;

/*
| Admin screens added in 1.5: concerns, combo packages, the journal, Glow rewards and customer
| accounts. Required from routes/admin.php inside the signed-in group (the settings routes from
| inside the settings group). Every route name here is mapped to an area in config/admin-permissions.php.
*/

Route::resource('concerns', \App\Http\Controllers\Admin\Catalog\ConcernController::class)->except('show');
Route::resource('combos', \App\Http\Controllers\Admin\Catalog\ComboController::class)->except('show');
Route::get('/articles/categories', [\App\Http\Controllers\Admin\Content\ArticleCategoryController::class, 'index'])->name('article-categories.index');
Route::post('/articles/categories', [\App\Http\Controllers\Admin\Content\ArticleCategoryController::class, 'store'])->name('article-categories.store');
Route::put('/articles/categories/{category}', [\App\Http\Controllers\Admin\Content\ArticleCategoryController::class, 'update'])->name('article-categories.update');
Route::delete('/articles/categories/{category}', [\App\Http\Controllers\Admin\Content\ArticleCategoryController::class, 'destroy'])->name('article-categories.destroy');
Route::resource('articles', \App\Http\Controllers\Admin\Content\ArticleController::class)->except('show');
Route::get('/rewards', [\App\Http\Controllers\Admin\Customers\RewardsController::class, 'edit'])->name('rewards.edit');
Route::put('/rewards', [\App\Http\Controllers\Admin\Customers\RewardsController::class, 'update'])->name('rewards.update');
Route::post('/customers/{customer}/points', [\App\Http\Controllers\Admin\Customers\RewardsController::class, 'adjust'])->middleware('throttle:30,1,customer-points')->name('customers.points');
