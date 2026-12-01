<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            'Wisuda' => ['#88393e', 'school'],
            'Ulang Tahun' => ['#d97706', 'cake'],
            'Valentine' => ['#e11d48', 'favorite'],
            'Hari Ibu' => ['#db2777', 'diversity_1'],
            'Pernikahan' => ['#9333ea', 'favorite'],
            'Sempro' => ['#2563eb', 'history_edu'],
            'Aesthetic' => ['#059669', 'palette'],
            'Best Seller' => ['#ca8a04', 'star'],
            'Buket Uang' => ['#16a34a', 'payments'],
            'Buket Snack' => ['#ea580c', 'cookie'],
            'Buket Kupu-kupu' => ['#7c3aed', 'auto_awesome'],
            'Buket Artificial' => ['#0284c7', 'local_florist'],
            'Buket Satin' => ['#be185d', 'spa'],
        ];

        foreach ($tags as $name => $meta) {
            Tag::firstOrCreate(
                ['name' => $name],
                [
                    'slug' => Str::slug($name),
                    'color' => $meta[0],
                    'icon' => $meta[1],
                ]
            );
        }
    }
}
