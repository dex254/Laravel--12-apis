<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ChatMessage;
use App\Services\OpenAIService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class AiChatController extends Controller
{
    protected OpenAIService $ai;

    public function __construct(OpenAIService $ai)
    {
        $this->ai = $ai;
    }

    /**
     * List previous chat messages for the authenticated API user.
     */
    public function index(Request $request)
    {
        $user = Auth::guard('api')->user(); // get API user

        $messages = ChatMessage::where('user_id', $user->id)
            ->latest()
            ->take(50)
            ->get()
            ->reverse(); // oldest first

        return view('AI.Chat', compact('messages'));
    }

    /**
     * Handle AI question submission
     */
    public function ask(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:4000',
            'file'   => 'nullable|file|max:5120', // max 5MB
            'audio'  => 'nullable|file|mimes:mp3,wav,ogg,webm|max:10240', // 10MB
        ]);

        $user = Auth::guard('api')->user();

        // Rate limit: 20 requests per minute per user
        $key = 'ask-' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response()->json(['error' => 'Rate limit exceeded. Try later.'], 429);
        }
        RateLimiter::hit($key, 60);

        // Save file uploads if any
        $filePath = null;
        $audioPath = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('chat_files', 'public');
        }

        if ($request->hasFile('audio')) {
            $audioPath = $request->file('audio')->store('chat_audio', 'public');
        }

        // Create pending record in DB
        $chat = ChatMessage::create([
            'user_id'     => $user->id,
            'user_prompt' => $request->prompt,
            'status'      => 'pending',
            'file_path'   => $filePath,
            'audio_path'  => $audioPath,
        ]);

        // Call AI service (only text prompt goes to AI)
        $result = $this->ai->chat($request->prompt);

        if (!$result['success']) {
            $chat->status = 'failed';
            $chat->ai_response = null;
            $chat->raw_response = ['error' => $result['body'] ?? 'unknown'];
            $chat->save();

            return response()->json(['error' => 'AI error', 'details' => $result], 500);
        }

        // Update record with AI response
        $chat->status = 'completed';
        $chat->ai_response = $result['answer'] ?? '';
        $chat->model = $result['model'] ?? null;
        $chat->tokens_used = $result['tokens'] ?? null;
        $chat->raw_response = $result['raw'] ?? null;
        $chat->save();

        return response()->json([
            'success' => true,
            'id'      => $chat->id,
            'answer'  => $chat->ai_response,
            'model'   => $chat->model,
            'file'    => $filePath ? Storage::url($filePath) : null,
            'audio'   => $audioPath ? Storage::url($audioPath) : null,
        ]);
    }
}
