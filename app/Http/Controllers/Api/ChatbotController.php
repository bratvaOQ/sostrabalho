<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DialogflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class ChatbotController extends Controller
{
    public function message(Request $request, DialogflowService $dialogflow)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
            'session_id' => ['nullable', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        try {
            $result = $dialogflow->detectIntent(trim($data['message']), $data['session_id'] ?? (string) Str::uuid());
            return response()->json([
                'ok' => true,
                'reply' => $result['reply'] !== '' ? $result['reply'] : 'Não consegui formular uma resposta. Pode explicar de outra forma?',
                'intent' => $result['intent'],
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'ok' => false,
                'message' => 'O assistente está temporariamente indisponível. Tente novamente ou fale com ajuda@sostrabalho.com.',
            ], 503);
        }
    }
}
