<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ExamAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamAnalysisExportController extends Controller
{
    public function print(Request $request, ExamAnalysisService $service): View
    {
        $validated = $request->validate([
            'class_room_id' => ['required', 'integer', 'exists:class_rooms,id'],
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
        ]);

        $analysis = $service->build(
            (int) $validated['exam_id'],
            (int) $validated['class_room_id'],
        );

        return view('admin.exports.exam-analysis-print', [
            'analysis' => $analysis,
        ]);
    }
}
