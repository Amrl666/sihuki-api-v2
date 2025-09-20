<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Http\Resources\DocumentTemplateResource;
use App\Models\Article;
use App\Models\DocumentTemplate;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function articles(Request $request)
    {
        $query = Article::query();
        
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        
        // Filter trending articles (based on views and recent activity)
        if ($request->boolean('trending')) {
            $query->where('published_at', '>=', now()->subDays(7))
                  ->orderByDesc('view_count')
                  ->orderByDesc('published_at');
        } else {
            $query->orderByDesc('published_at');
        }
        
        return ArticleResource::collection($query->paginate(10));
    }

    public function templates()
    {
        return DocumentTemplateResource::collection(DocumentTemplate::orderBy('title')->get());
    }

    public function download(DocumentTemplate $template)
    {
        // In production, use Storage facade and proper file headers
        return response()->json([
            'file' => [
                'url' => url('/storage/'.$template->file_path),
                'mime_type' => $template->mime_type,
            ],
        ]);
    }

    public function save(Request $request, Article $article)
    {
        // For now, just return success. In production, create a saved_articles table
        return response()->json(['message' => 'Artikel disimpan']);
    }

    public function search(Request $request)
    {
        $q = $request->string('q')->toString();
        $query = Article::query();
        if ($q !== '') {
            $query->where('title', 'like', "%$q%")
                ->orWhere('content', 'like', "%$q%");
        }
        return ArticleResource::collection($query->orderByDesc('published_at')->paginate(10));
    }
}



