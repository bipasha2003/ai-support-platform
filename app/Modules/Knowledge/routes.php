<?php

use App\Modules\Tenancy\Http\Middleware\SetCurrentOrganization;
use Illuminate\Support\Facades\Route;

Route::prefix('o/{organization}/articles')
    ->middleware(['auth', 'verified', SetCurrentOrganization::class])
    ->group(function () {
        Route::livewire('/', 'pages::knowledge.articles')->name('articles.index');
        Route::livewire('new', 'pages::knowledge.edit-article')->name('articles.create');
        Route::livewire('{articleId}', 'pages::knowledge.edit-article')->where('articleId', '[1-9][0-9]{0,17}')->name('articles.edit');
    });
