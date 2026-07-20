<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Translation;
use App\Models\TranslationReport;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TranslationController extends Controller
{
    protected TranslationService $translationService;

    public function __construct(TranslationService $translationService)
    {
        $this->translationService = $translationService;
        $this->middleware('auth');
        $this->middleware('can:manage translations');
    }

    /**
     * Display all translations.
     */
    public function index(Request $request)
    {
        $query = Translation::with(['translatable', 'approvedBy', 'reports']);

        // Filter by language
        if ($request->has('language')) {
            $query->where('language', $request->language);
        }

        // Filter by approval status
        if ($request->has('status')) {
            if ($request->status === 'approved') {
                $query->approved();
            } elseif ($request->status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        // Filter by confidence
        if ($request->has('confidence')) {
            if ($request->confidence === 'high') {
                $query->highConfidence();
            } elseif ($request->confidence === 'low') {
                $query->where('confidence_score', '<', 0.7);
            }
        }

        // Filter by manual vs AI
        if ($request->has('type')) {
            if ($request->type === 'manual') {
                $query->manual();
            } elseif ($request->type === 'ai') {
                $query->where('is_manual', false);
            }
        }

        // Show flagged translations
        if ($request->has('flagged')) {
            $query->where('quality_flags', '>', 0);
        }

        $translations = $query->latest()->paginate(50);
        $statistics = $this->translationService->getStatistics();

        return view('admin.translations.index', compact('translations', 'statistics'));
    }

    /**
     * Show translation details.
     */
    public function show(Translation $translation)
    {
        $translation->load(['translatable', 'approvedBy', 'reports.user']);
        
        return view('admin.translations.show', compact('translation'));
    }

    /**
     * Edit translation.
     */
    public function edit(Translation $translation)
    {
        $supportedLanguages = config('languages.supported');
        
        return view('admin.translations.edit', compact('translation', 'supportedLanguages'));
    }

    /**
     * Update translation.
     */
    public function update(Request $request, Translation $translation)
    {
        $request->validate([
            'translation' => 'required|string',
            'is_manual' => 'boolean',
        ]);

        $translation->update([
            'translation' => $request->translation,
            'is_manual' => true,
            'is_approved' => true,
            'approved_by' => Auth::id(),
            'quality_flags' => 0,
        ]);

        return redirect()
            ->route('admin.translations.show', $translation)
            ->with('success', 'Translation updated successfully.');
    }

    /**
     * Approve translation.
     */
    public function approve(Translation $translation)
    {
        $translation->approve(Auth::id());

        return back()->with('success', 'Translation approved successfully.');
    }

    /**
     * Reject translation.
     */
    public function reject(Translation $translation)
    {
        $translation->update([
            'is_approved' => false,
            'approved_by' => Auth::id(),
        ]);

        return back()->with('success', 'Translation rejected.');
    }

    /**
     * Delete translation.
     */
    public function destroy(Translation $translation)
    {
        $translation->delete();

        return redirect()
            ->route('admin.translations.index')
            ->with('success', 'Translation deleted successfully.');
    }

    /**
     * Re-translate using AI.
     */
    public function retranslate(Translation $translation)
    {
        $model = $translation->translatable;
        
        if (!$model) {
            return back()->with('error', 'Original model not found.');
        }

        $newTranslation = $this->translationService->translate(
            $translation->original_text,
            $translation->language,
            null,
            get_class($model) . '.' . $translation->field
        );

        $translation->update([
            'translation' => is_array($newTranslation) ? $newTranslation['translation'] : $newTranslation,
            'confidence_score' => is_array($newTranslation) ? $newTranslation['confidence'] : 0.8,
            'is_manual' => false,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Translation regenerated using AI.');
    }

    /**
     * Show translation reports.
     */
    public function reports()
    {
        $reports = TranslationReport::with(['translation', 'user'])
            ->latest()
            ->paginate(50);

        return view('admin.translations.reports', compact('reports'));
    }

    /**
     * Dismiss translation report.
     */
    public function dismissReport(TranslationReport $report)
    {
        $report->delete();

        return back()->with('success', 'Report dismissed.');
    }

    /**
     * Batch approve translations.
     */
    public function batchApprove(Request $request)
    {
        $request->validate([
            'translations' => 'required|array',
            'translations.*' => 'exists:translations,id',
        ]);

        $count = 0;
        foreach ($request->translations as $id) {
            $translation = Translation::find($id);
            if ($translation) {
                $translation->approve(Auth::id());
                $count++;
            }
        }

        return back()->with('success', "{$count} translations approved.");
    }

    /**
     * Batch delete translations.
     */
    public function batchDelete(Request $request)
    {
        $request->validate([
            'translations' => 'required|array',
            'translations.*' => 'exists:translations,id',
        ]);

        $count = Translation::whereIn('id', $request->translations)->delete();

        return back()->with('success', "{$count} translations deleted.");
    }

    /**
     * Show translation statistics.
     */
    public function statistics()
    {
        $statistics = $this->translationService->getStatistics();
        
        // Additional detailed statistics
        $byLanguage = Translation::selectRaw('language, COUNT(*) as count')
            ->groupBy('language')
            ->get()
            ->pluck('count', 'language');
        
        $byModel = Translation::selectRaw('translatable_type, COUNT(*) as count')
            ->groupBy('translatable_type')
            ->get()
            ->pluck('count', 'translatable_type');

        $lowConfidenceByLanguage = Translation::where('confidence_score', '<', 0.7)
            ->selectRaw('language, COUNT(*) as count')
            ->groupBy('language')
            ->get()
            ->pluck('count', 'language');

        return view('admin.translations.statistics', compact(
            'statistics',
            'byLanguage',
            'byModel',
            'lowConfidenceByLanguage'
        ));
    }

    /**
     * Export translations.
     */
    public function export(Request $request)
    {
        $translations = Translation::with(['translatable']);

        if ($request->has('language')) {
            $translations->where('language', $request->language);
        }

        $data = $translations->get()->map(function ($translation) {
            return [
                'id' => $translation->id,
                'model_type' => $translation->translatable_type,
                'model_id' => $translation->translatable_id,
                'field' => $translation->field,
                'language' => $translation->language,
                'original' => $translation->original_text,
                'translation' => $translation->translation,
                'confidence' => $translation->confidence_score,
                'is_manual' => $translation->is_manual,
                'is_approved' => $translation->is_approved,
                'flags' => $translation->quality_flags,
            ];
        });

        return response()->json($data);
    }
}
