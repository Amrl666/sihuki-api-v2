<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\DocumentTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminContentController extends Controller
{
    // Articles
    public function listArticles()
    {
        return Article::orderByDesc('id')->paginate(20);
    }

    public function showArticle(Article $article)
    {
        return $article;
    }

    public function createArticle(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|integer',
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'type' => 'nullable|string',
            'published_at' => 'nullable|date',
        ]);
        $data['user_id'] = $request->user()->id;
        $data['slug'] = Str::slug($data['title']).'-'.Str::random(6);
        $article = Article::create($data);
        return response()->json($article, 201);
    }

    public function updateArticle(Request $request, Article $article)
    {
        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|integer|nullable',
            'excerpt' => 'sometimes|string|nullable',
            'content' => 'sometimes|string',
            'type' => 'sometimes|string|nullable',
            'published_at' => 'sometimes|date|nullable',
        ]);
        if (isset($data['title'])) {
            $data['slug'] = Str::slug($data['title']).'-'.Str::random(6);
        }
        $article->update($data);
        return $article;
    }

    public function deleteArticle(Article $article)
    {
        $article->delete();
        return response()->json(['deleted' => true]);
    }

    // Document Templates
    public function listTemplates()
    {
        return DocumentTemplate::orderByDesc('id')->paginate(20);
    }

    public function showTemplate(DocumentTemplate $template)
    {
        return $template;
    }

    public function createTemplate(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'file_path' => 'required|string',
            'mime_type' => 'nullable|string',
            'file_size' => 'nullable|integer',
        ]);
        $data['slug'] = Str::slug($data['title']).'-'.Str::random(6);
        $template = DocumentTemplate::create($data);
        return response()->json($template, 201);
    }

    public function updateTemplate(Request $request, DocumentTemplate $template)
    {
        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'file_path' => 'sometimes|string',
            'mime_type' => 'sometimes|string|nullable',
            'file_size' => 'sometimes|integer|nullable',
        ]);
        if (isset($data['title'])) {
            $data['slug'] = Str::slug($data['title']).'-'.Str::random(6);
        }
        $template->update($data);
        return $template;
    }

    public function deleteTemplate(DocumentTemplate $template)
    {
        $template->delete();
        return response()->json(['deleted' => true]);
    }
}




