<?php

use App\Http\Controllers\Api\TopicController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'Magento Interview Academy API is working!',
    ]);
});

Route::post('/generate-topic', [TopicController::class, 'generate'])
    ->middleware('throttle:10,1');