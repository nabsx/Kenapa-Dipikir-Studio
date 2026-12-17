<?php

namespace Database\Seeders;

use App\Enums\ChecklistType;
use App\Models\QcChecklistTemplate;
use Illuminate\Database\Seeder;

class QcChecklistSeeder extends Seeder
{
    public function run(): void
    {
        // Aman dijalankan ulang; item yang sudah diubah Owner tidak ditimpa.
        if (QcChecklistTemplate::exists()) {
            return;
        }

        $items = [
            ChecklistType::Technical->value => [
                'Format video MP4',
                'Resolusi sesuai standar',
                'Rasio 9:16',
                'Audio jelas',
                'Subtitle tidak terpotong',
                'Tidak ada frame rusak',
                'Tidak ada glitch visual',
                'Durasi sesuai target',
                'Tidak ada watermark yang tidak diinginkan',
            ],
            ChecklistType::Creative->value => [
                'Hook menarik',
                'Storytelling mudah diikuti',
                'Naskah sesuai visual',
                'Fakta sudah dicek',
                'Perhitungan benar',
                'Karakter konsisten',
                'Sesuai Visual Style Bible',
                'Transisi nyaman',
                'Backsound tidak mengganggu',
                'Punchline kuat',
                'Tidak ada masalah hak cipta yang diketahui',
            ],
        ];

        foreach ($items as $type => $list) {
            foreach ($list as $index => $item) {
                QcChecklistTemplate::create(['type' => $type, 'item' => $item, 'sort_order' => $index + 1, 'is_active' => true]);
            }
        }
    }
}
