<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\WhatsAppMessage;

class WhatsAppController extends Controller
{

     public function WhatsApp()
    {
        return view('WhatsApp.Send'); // see blade below
    }
    public function sendMessage(Request $request)
    {
        $request->validate([
            'to' => 'required|string',
            'message' => 'required|string',
        ]);

        $token = config('services.whatsapp.token');
        $phoneId = config('services.whatsapp.phone_id');

        $response = Http::withToken($token)
            ->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $request->to,
                'type' => 'text',
                'text' => [
                    'body' => $request->message,
                ],
            ]);

        // Save message record
        WhatsAppMessage::create([
            'to' => $request->to,
            'message' => $request->message,
            'status' => $response->successful() ? 'sent' : 'failed',
            'response' => $response->body(),
        ]);

        if ($response->successful()) {
            return back()->with('success', 'WhatsApp message sent!');
        }

        return back()->with('error', 'Failed: ' . $response->body());
    }
}
