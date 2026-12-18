<?php

namespace App\Http\Controllers;

use App\Services\KawanAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TanyaController extends Controller
{
    public function index(KawanAiService $ai): View
    {
        $status = $ai->detectProvider();

        return view('tanya', [
            'mode' => $status['mode'],
            'sampleQuestions' => KawanAiService::SAMPLE_QUESTIONS,
            'initialQuery' => trim((string) request()->query('q', '')),
        ]);
    }

    public function status(KawanAiService $ai): JsonResponse
    {
        return response()->json($ai->detectProvider());
    }

    public function ask(Request $request, KawanAiService $ai): JsonResponse
    {
        $question = trim((string) $request->input('question', ''));
        if ($question === '') {
            return response()->json(['error' => 'Pertanyaan tidak boleh kosong.'], 400);
        }
        if (mb_strlen($question) > 400) {
            return response()->json(['error' => 'Pertanyaan maksimal 400 karakter agar tetap fokus.'], 400);
        }

        $result = $ai->answer($question);

        return response()->json($result['payload'], $result['status']);
    }
}
