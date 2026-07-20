@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.translations.index') }}">Translations</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.translations.show', $translation) }}">Translation #{{ $translation->id }}</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
            <h1>Edit Translation</h1>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Edit Translation</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.translations.update', $translation) }}">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label">Original Text</label>
                            <textarea class="form-control" rows="5" readonly>{{ $translation->original_text }}</textarea>
                            <small class="text-muted">Original text cannot be modified</small>
                        </div>

                        <div class="mb-3">
                            <label for="translation" class="form-label">Translated Text</label>
                            <textarea class="form-control" id="translation" name="translation" rows="10" required>{{ $translation->translation }}</textarea>
                            @error('translation')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="is_manual" name="is_manual" value="1" checked>
                                <label class="form-check-label" for="is_manual">
                                    Mark as manual translation (overrides AI)
                                </label>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <strong>Note:</strong> When you save this edit, the translation will be marked as manual, approved, and quality flags will be reset.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Save Translation
                            </button>
                            <a href="{{ route('admin.translations.show', $translation) }}" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Translation Info</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th>ID:</th>
                            <td>{{ $translation->id }}</td>
                        </tr>
                        <tr>
                            <th>Model:</th>
                            <td>{{ class_basename($translation->translatable_type) }}</td>
                        </tr>
                        <tr>
                            <th>Field:</th>
                            <td>{{ $translation->field }}</td>
                        </tr>
                        <tr>
                            <th>Language:</th>
                            <td>
                                {{ config('languages.supported.' . $translation->language . '.flag', '') }}
                                {{ config('languages.supported.' . $translation->language . '.name', $translation->language) }}
                            </td>
                        </tr>
                        <tr>
                            <th>Current Confidence:</th>
                            <td>{{ round($translation->confidence_score * 100) }}%</td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Translation Tips</h5>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Ensure cultural appropriateness for the target audience</li>
                        <li>Maintain the tone and style of the original content</li>
                        <li>Keep proper nouns and place names in their original form when appropriate</li>
                        <li>Preserve any HTML formatting or special characters</li>
                        <li>Consider local currency and date formats</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
