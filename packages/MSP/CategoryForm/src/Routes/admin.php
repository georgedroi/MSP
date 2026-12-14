<?php

use Illuminate\Support\Facades\Route;
use MSP\CategoryForm\Http\Controllers\CategoryFormController;

/*
 | Same URLs and route names as the original pages, so menu links, permissions
 | and the Save (store / update) actions are unchanged.
 */
Route::controller(CategoryFormController::class)->prefix('catalog/categories')->group(function () {
    Route::get('create', 'create')->name('admin.catalog.categories.create');

    Route::get('edit/{id}', 'edit')->name('admin.catalog.categories.edit');
});
