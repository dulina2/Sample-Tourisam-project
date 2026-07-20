<?php

namespace App\Http\Controllers;

use App\Models\Translation;
use App\Models\TranslationReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TranslationReportController extends Controller
{
    /**
     * Report a bad translation.
     */
    public function report(Request $request, Translation $translation)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        // Check if user already reported this translation
        $existingReport = TranslationReport::where('translation_id', $translation->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existingReport) {
            return back()->with('error', 'You have already reported this translation.');
        }

        // Create report
        TranslationReport::create([
            'translation_id' => $translation->id,
            'user_id' => Auth::id(),
            'reason' => $request->reason,
            'ip_address' => $request->ip(),
        ]);

        // Flag the translation
        $translation->flag();

        return back()->with('success', 'Thank you for your feedback. We will review this translation.');
    }

    /**
     * Show report form.
     */
    public function create(Translation $translation)
    {
        return view('translations.report', compact('translation'));
    }
}
