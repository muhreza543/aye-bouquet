<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqService
{
    protected ?string $apiKey;
    protected string $model;
    protected string $baseUrl = 'https://api.groq.com/openai/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = env('GROQ_API_KEY', config('services.groq.key'));
        $this->model = env('GROQ_MODEL', 'qwen/qwen3.8-27b');
    }

    /**
     * Cek apakah API Key Groq sudah terpasang
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey) && str_starts_with($this->apiKey, 'gsk_');
    }

    /**
     * Membuat deskripsi produk buket otomatis yang estetik & memikat
     */
    public function generateProductDescription(string $productName, ?string $category = null, ?string $tags = null, ?int $price = null): string
    {
        if (!$this->isConfigured()) {
            return $this->fallbackProductDescription($productName, $category);
        }

        $instruction = <<<PROMPT
Kamu adalah copywriter profesional dan perangkai bunga berpengalaman dari toko "AYE Bouquet & Gift Pati", toko buket kado estetik di Sukoharjo Ngulaan, Wedarijaksa, Pati, Jawa Tengah.
Tuliskan 1 paragraf deskripsi produk buket yang estetik, hangat, memikat, dan bernilai jual tinggi (sekitar 50-70 kata).
Jelaskan pengerjaan tangan (100% handmade artisanal), bahan berkualitas, sudah gratis kartu ucapan (free greeting card), dan cocok untuk momen spesial (wisuda, ulang tahun, dll). Jangan gunakan format markdown tebal (**) berlebihan.
PROMPT;

        $userPrompt = "{$instruction}\n\nData Buket:\n- Nama Produk: {$productName}";
        if ($category) $userPrompt .= "\n- Kategori: {$category}";
        if ($tags) $userPrompt .= "\n- Nuansa / Tag: {$tags}";
        if ($price) $userPrompt .= "\n- Harga Jual: Rp " . number_format($price, 0, ',', '.');

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(12)
                ->post($this->baseUrl, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 300,
                ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                if ($content) {
                    return trim($content);
                }
            }

            Log::warning('Groq API response error: ' . $response->body());
        } catch (\Throwable $e) {
            Log::error('Groq API Exception: ' . $e->getMessage());
        }

        return $this->fallbackProductDescription($productName, $category);
    }

    /**
     * Membuat saran konsultasi AI cerdas untuk pembeli di halaman Rekomendasi AI
     */
    public function generateConsultationAdvice(int $budget, string $moment, ?string $category, array $matchedProductNames = []): string
    {
        if (!$this->isConfigured()) {
            return "Koleksi buket pilihan kami siap menyemarakkan momen " . ucwords(str_replace('_', ' ', $moment)) . " Anda dengan budget Rp " . number_format($budget, 0, ',', '.') . " di Pati.";
        }

        $instruction = <<<PROMPT
Kamu adalah asisten florist ramah dari "AYE Bouquet & Gift Pati". Berikan 2 kalimat saran singkat dan hangat kepada calon pembeli yang sedang mencari buket sesuai budget dan momen spesial mereka. Sapa dengan ramah ("Halo Kak!"), jelaskan mengapa pilihan buket ini sangat pas, dan sebutkan bahwa sudah include kartu ucapan gratis. Maksimal 35 kata.
PROMPT;

        $userPrompt = "{$instruction}\n\nBudget pembeli: Rp " . number_format($budget, 0, ',', '.') . "\nMomen: {$moment}";
        if ($category) $userPrompt .= "\nKategori: {$category}";
        if (!empty($matchedProductNames)) {
            $userPrompt .= "\nBuket yang cocok: " . implode(', ', array_slice($matchedProductNames, 0, 3));
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(8)
                ->post($this->baseUrl, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.6,
                    'max_tokens' => 150,
                ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                if ($content) {
                    return trim($content);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Groq AI Consultation Error: ' . $e->getMessage());
        }

        return "Koleksi buket istimewa pilihan AYE Bouquet Pati siap menyemarakkan momen berharga Anda!";
    }

    /**
     * Fallback template jika API Key belum terpasang atau sedang offline
     */
    protected function fallbackProductDescription(string $productName, ?string $category = null): string
    {
        return "Rangkaian buket istimewa {$productName} persembahan toko AYE Bouquet Pati. Dibuat dengan ketelitian tangan (100% handmade artisanal) menggunakan bahan berkualitas bermutu tinggi yang rapi dan memikat. Sangat cocok sebagai kado berkesan untuk momen wisuda, ulang tahun, maupun perayaan spesial orang tercinta. Sudah termasuk fasilitas cetak kartu ucapan (free greeting card) dan bebas request warna pita.";
    }
}
