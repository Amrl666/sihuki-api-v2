<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\Consultation;
use App\Models\Message;
use Illuminate\Http\Request;
use App\Events\MessageSent;

class ChatController extends Controller
{
    public function history(Request $request, Consultation $consultation)
    {
        $this->authorize('view', $consultation);
        $messages = Message::where('consultation_id', $consultation->id)->orderBy('created_at')->get();
        return MessageResource::collection($messages);
    }

    public function send(Request $request, Consultation $consultation)
    {
        $this->authorize('update', $consultation);
        $validated = $request->validate([
            'content' => ['required', 'string']
        ]);
        $message = Message::create([
            'consultation_id' => $consultation->id,
            'sender_id' => $request->user()->id,
            'content' => $validated['content'],
        ]);

        MessageSent::dispatch($message);

        return new MessageResource($message);
    }
}


