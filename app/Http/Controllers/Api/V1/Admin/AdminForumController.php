<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ForumThread;
use App\Models\ForumPost;

class AdminForumController extends Controller
{
    public function deleteThread(ForumThread $thread)
    {
        $thread->delete();
        return response()->json(['deleted' => true]);
    }

    public function deletePost(ForumPost $post)
    {
        $post->delete();
        return response()->json(['deleted' => true]);
    }
}




