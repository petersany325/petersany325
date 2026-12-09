<?php

use Illuminate\Support\Facades\Route;
use Plugins\Studio\src\Http\Controllers\Admin\StudioAgentsController;
use Plugins\Studio\src\Http\Controllers\Admin\StudioChatAdminController;
use Plugins\Studio\src\Http\Controllers\Admin\StudioHomeController;
use Plugins\Studio\src\Http\Controllers\Admin\StudioOpsController;
use Plugins\Studio\src\Http\Controllers\Admin\StudioSmsController;
use Plugins\ThemeBuilder\src\Http\Controllers\Admin\PageBuilderController;

Route::get('studio-home', [StudioHomeController::class, 'edit'])->name('studio-home');
Route::post('studio-home', [StudioHomeController::class, 'update'])->name('studio-home.save');
Route::get('studio-agents', [StudioAgentsController::class, 'edit'])->name('studio-agents');
Route::post('studio-agents', [StudioAgentsController::class, 'update'])->name('studio-agents.save');
Route::get('studio-ops', [StudioOpsController::class, 'edit'])->name('studio-ops');
Route::post('studio-ops/approve', [StudioOpsController::class, 'approve'])->name('studio-ops.approve');
Route::post('studio-ops/install', [StudioOpsController::class, 'install'])->name('studio-ops.install');
Route::get('studio-sms', [StudioSmsController::class, 'edit'])->name('studio-sms');
Route::post('studio-sms', [StudioSmsController::class, 'update'])->name('studio-sms.save');
Route::get('studio-chat', [StudioChatAdminController::class, 'edit'])->name('studio-chat');
Route::post('studio-chat', [StudioChatAdminController::class, 'update'])->name('studio-chat.save');
Route::get('page-builder', [PageBuilderController::class, 'index'])->name('page-builder');
Route::post('page-builder', [PageBuilderController::class, 'save'])->name('page-builder.save');
Route::post('page-builder/upload', [PageBuilderController::class, 'upload'])->name('page-builder.upload');
