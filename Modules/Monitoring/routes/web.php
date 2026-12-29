<?php

use Illuminate\Support\Facades\Route;
use Modules\Monitoring\Http\Controllers\MonitoringController;

Route::resource('monitorings', MonitoringController::class)->only('index')->names('monitoring');
