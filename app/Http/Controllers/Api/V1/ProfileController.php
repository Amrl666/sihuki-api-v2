<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Consultation;
use App\Models\DocumentTemplate;
use App\Models\ForumPost;
use App\Models\ForumThread;
use App\Models\LegalCase;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        $stats = [
            'consultations' => Consultation::where('user_id', $user->id)->count(),
            'articles_read' => Article::count(), // placeholder
            'forum_posts' => ForumPost::where('user_id', $user->id)->count(),
        ];

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'status_badges' => $this->getStatusBadges($user),
            ],
            'stats' => $stats,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'unique:users,email,' . $request->user()->id],
        ]);

        $request->user()->update($validated);

        return response()->json([
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
                'greeting' => 'Selamat datang, ' . $request->user()->name,
            ],
        ]);
    }

    public function stats(Request $request)
    {
        $user = $request->user();

        $stats = [
            'consultations' => Consultation::where('user_id', $user->id)->count(),
            'articles_read' => Article::count(), // placeholder
            'forum_posts' => ForumPost::where('user_id', $user->id)->count(),
            'legal_cases' => LegalCase::where('user_id', $user->id)->count(),
        ];

        return response()->json(['stats' => $stats]);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $lastCase = LegalCase::where('user_id', $user->id)->orderByDesc('created_at')->first();
        $recentActivities = [
            // Simplified; in production aggregate real events
            'consultations' => Consultation::where('user_id', $user->id)->orderByDesc('created_at')->limit(5)->get(['id','status','created_at']),
            'threads' => ForumThread::where('user_id', $user->id)->orderByDesc('created_at')->limit(5)->get(['id','title','created_at']),
        ];

        return response()->json([
            'greeting' => 'Selamat datang, ' . $user->name,
            'menu' => [
                ['key' => 'consultation', 'label' => 'Konsultasi Hukum'],
                ['key' => 'forum', 'label' => 'Forum Komunitas'],
                ['key' => 'education', 'label' => 'Edukasi & Template'],
                ['key' => 'cases', 'label' => 'Lacak Pengaduan'],
            ],
            'last_case' => $lastCase ? [
                'case_number' => $lastCase->case_number,
                'status' => $lastCase->status,
                'progress' => $lastCase->progress,
            ] : null,
            'recent_activities' => $recentActivities,
        ]);
    }

    public function downloadedTemplates(Request $request)
    {
        $user = $request->user();
        
        // For now, return empty collection since downloads table doesn't exist yet
        // In production, this would query a downloaded_templates table
        $downloadedTemplates = collect();
        
        return response()->json([
            'downloaded_templates' => $downloadedTemplates->map(function($template) {
                return [
                    'id' => $template->id,
                    'title' => $template->title,
                    'description' => $template->description,
                    'downloaded_at' => now()->subDays(rand(1, 30)), // Placeholder
                    'file_size' => $template->file_size ?? 'N/A',
                ];
            })
        ]);
    }

    private function getStatusBadges($user): array
    {
        $badges = [];
        if ($user->email_verified_at) {
            $badges[] = 'VERIFIED';
        }
        if ($user->role === 'provider' || $user->role === 'admin') {
            $badges[] = 'PRO_USER';
        }
        
        // Add more badges based on user activity
        $consultationCount = Consultation::where('user_id', $user->id)->count();
        if ($consultationCount >= 5) {
            $badges[] = 'ACTIVE_USER';
        }
        if ($consultationCount >= 20) {
            $badges[] = 'POWER_USER';
        }
        
        $forumPosts = ForumPost::where('user_id', $user->id)->count();
        if ($forumPosts >= 10) {
            $badges[] = 'COMMUNITY_HELPER';
        }
        
        return $badges;
    }
}

