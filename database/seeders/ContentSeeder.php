<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // Articles
        foreach ([
            ['Judul Dasar HAKI', 'Konten pengantar HAKI...', 'article'],
            ['Webinar: Merek Dagang 101', 'Live webinar materi merek dagang...', 'webinar'],
        ] as $i => $row) {
            [$title, $content, $type] = $row;
            Article::updateOrCreate([
                'slug' => Str::slug($title),
            ], [
                'title' => $title,
                'excerpt' => Str::limit($content, 100),
                'content' => $content,
                'type' => $type,
                'published_at' => now(),
            ]);
        }

        // Templates
        foreach ([
            ['Perjanjian Kerja Sama', 'templates/perjanjian-kerja-sama.pdf'],
            ['Surat Kuasa', 'templates/surat-kuasa.pdf'],
        ] as $row) {
            [$title, $path] = $row;
            DocumentTemplate::updateOrCreate([
                'slug' => Str::slug($title),
            ], [
                'title' => $title,
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'file_size' => 0,
            ]);
        }
    }
}






