<?php

namespace App\Http\Controllers;

use App\Services\GroqService;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    protected GroqService $groqService;

    public function __construct(GroqService $groqService)
    {
        $this->groqService = $groqService;
    }

    /**
     * Endpoint Admin: Membuat deskripsi buket otomatis
     */
    public function generateProductDescription(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string',
            'tags' => 'nullable|string',
            'price' => 'nullable|numeric',
        ]);

        $description = $this->groqService->generateProductDescription(
            $request->name,
            $request->category,
            $request->tags,
            $request->price ? (int)$request->price : null
        );

        return response()->json([
            'success' => true,
            'is_groq' => $this->groqService->isConfigured(),
            'description' => $description,
        ]);
    }

    /**
     * Endpoint Publik: Membuat saran konsultasi AI untuk Rekomendasi AI
     */
    public function generateAdvice(Request $request)
    {
        $budget = (int) $request->input('budget', 150000);
        $moment = (string) $request->input('momen', 'wisuda');
        $category = (string) $request->input('category', 'semua');
        $matched = (array) $request->input('products', []);

        $advice = $this->groqService->generateConsultationAdvice($budget, $moment, $category, $matched);

        return response()->json([
            'success' => true,
            'is_groq' => $this->groqService->isConfigured(),
            'advice' => $advice,
        ]);
    }
}
