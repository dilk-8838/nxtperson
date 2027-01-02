<?php

namespace App\Http\Controllers;

use App\Services\ChatAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    /** Nothing is stored: the browser sends the last few messages with each question. */
    public function reply(Request $request, ChatAssistant $assistant): JsonResponse
    {
        $turns = $request->validate([
            'messages' => ['required', 'array', 'list', 'max:9'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:1500'],
        ])['messages'];
        abort_unless(end($turns)['role'] === 'user' && mb_strlen(end($turns)['content']) <= 500, 422);

        return response()->json($assistant->reply($turns));
    }
}
