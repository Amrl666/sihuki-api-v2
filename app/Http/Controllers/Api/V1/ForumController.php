<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ForumThreadResource;
use App\Http\Resources\ForumPostResource;
use App\Models\ForumPost;
use App\Models\ForumThread;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function hot()
    {
        $threads = ForumThread::orderByDesc('likes')->orderByDesc('views')->limit(10)->get();
        return ForumThreadResource::collection($threads);
    }

    public function index(Request $request)
    {
        $q = $request->string('q')->toString();
        $query = ForumThread::query();
        if ($q !== '') {
            $query->where('title', 'like', "%$q%")
                ->orWhere('body', 'like', "%$q%");
        }
        return ForumThreadResource::collection($query->orderByDesc('created_at')->paginate(10));
    }

    public function search(Request $request)
    {
        $q = $request->string('q')->toString();
        $query = ForumThread::query();
        if ($q !== '') {
            $query->where('title', 'like', "%$q%")
                ->orWhere('body', 'like', "%$q%");
        }
        return ForumThreadResource::collection($query->orderByDesc('created_at')->paginate(10));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);
        $thread = ForumThread::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
        ]);
        return new ForumThreadResource($thread);
    }

    public function like(ForumThread $thread)
    {
        $thread->increment('likes');
        return new ForumThreadResource($thread);
    }

    public function comment(Request $request, ForumThread $thread)
    {
        $validated = $request->validate([
            'body' => ['required', 'string'],
        ]);
        $post = ForumPost::create([
            'thread_id' => $thread->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);
        return new ForumPostResource($post);
    }
}



