<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentParsing;

Route::get('/dashboard', [DocumentParsing::class, 'showForm'])->name('docx.upload');
Route::post('/parse-doc', [DocumentParsing::class, 'sendDocToChatGPT'])->name('docx.parse');




Route::get('/test-openai', function () {
    $response = Http::withToken(env('OPENAI_API_KEY'))
        ->timeout(60)
        ->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                ['role' => 'user', 'content' => 'Say hello!']
            ],
        ]);

    return $response->json();
});
