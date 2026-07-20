@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.translations.index') }}">Translations</a></li>
                    <li class="breadcrumb-item active">Translation #{{ $translation->id }}</li>
                </ol>
            </nav>
            <h1>Translation Details</h1>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <!-- Translation Details -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Translation Information</h5>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th width="30%">ID</th>
                            <td>{{ $translation->id }}</td>
                        </tr>
                        <tr>
                            <th>Model</th>
                            <td>{{ $translation->translatable_type }} #{{ $translation->translatable_id }}</td>
                        </tr>
                        <tr>
                            <th>Field</th>
                            <td>{{ $translation->field }}</td>
                        </tr>
                        <tr>
                            <th>Language</th>
                            <td>
                                {{ config('languages.supported.' . $translation->language . '.flag', '') }}
                                {{ config('languages.supported.' . $translation->language . '.name', $translation->language) }}
                            </td>
                        </tr>
                        <tr>
                            <th>Confidence Score</th>
                            <td>
                                <span class="badge {{ $translation->confidence_score >= 0.7 ? 'bg-success' : 'bg-danger' }}">
                                    {{ round($translation->confidence_score * 100) }}%
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Type</th>
                            <td>
                                @if($translation->is_manual)
                                    <span class="badge bg-primary">Manual</span>
                                @else
                                    <span class="badge bg-secondary">AI Generated</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>
                                @if($translation->is_approved)
                                    <span class="badge bg-success">Approved</span>
                                @else
                                    <span class="badge bg-warning">Pending Review</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Quality Flags</th>
                            <td>
                                @if($translation->quality_flags > 0)
                                    <span class="badge bg-danger">{{ $translation->quality_flags }} reports</span>
                                @else
                                    <span class="text-muted">No reports</span>
                                @endif
                            </td>
                        </tr>
                        @if($translation->approvedBy)
                        <tr>
                            <th>Approved By</th>
                            <td>{{ $translation->approvedBy->name }}</td>
                        </tr>
                        @endif
                        <tr>
                            <th>Created</th>
                            <td>{{ $translation->created_at->format('Y-m-d H:i:s') }}</td>
                        </tr>
                        <tr>
                            <th>Updated</th>
                            <td>{{ $translation->updated_at->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Text Comparison -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Text Comparison</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6>Original Text</h6>
                        <div class="p-3 bg-light border rounded">
                            {{ $translation->original_text }}
                        </div>
                    </div>
                    <div>
                        <h6>Translated Text</h6>
                        <div class="p-3 bg-light border rounded">
                            {{ $translation->translation }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reports -->
            @if($translation->reports->count() > 0)
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Quality Reports ({{ $translation->reports->count() }})</h5>
                </div>
                <div class="card-body">
                    @foreach($translation->reports as $report)
                    <div class="alert alert-danger mb-2">
                        <strong>{{ $report->user ? $report->user->name : 'Anonymous' }}</strong>
                        <small class="text-muted">({{ $report->created_at->format('Y-m-d H:i:s') }})</small>
                        <p class="mb-0 mt-1">{{ $report->reason }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <div class="col-md-4">
            <!-- Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('admin.translations.edit', $translation) }}" class="btn btn-primary">
                            <i class="bi bi-pencil"></i> Edit Translation
                        </a>
                        
                        @if(!$translation->is_approved)
                        <form action="{{ route('admin.translations.approve', $translation) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check"></i> Approve Translation
                            </button>
                        </form>
                        @endif
                        
                        <form action="{{ route('admin.translations.reject', $translation) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-x"></i> Reject Translation
                            </button>
                        </form>
                        
                        <form action="{{ route('admin.translations.retranslate', $translation) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-secondary">
                                <i class="bi bi-arrow-repeat"></i> Re-translate with AI
                            </button>
                        </form>
                        
                        <form action="{{ route('admin.translations.destroy', $translation) }}" method="POST" onsubmit="return confirm('Are you sure?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i> Delete Translation
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Quality Assessment -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Quality Assessment</h5>
                </div>
                <div class="card-body">
                    @if($translation->needsReview())
                        <div class="alert alert-warning">
                            <strong>⚠️ Needs Review</strong>
                            <p class="mb-0">This translation has low confidence or has been flagged multiple times.</p>
                        </div>
                    @else
                        <div class="alert alert-success">
                            <strong>✓ Good Quality</strong>
                            <p class="mb-0">This translation meets quality standards.</p>
                        </div>
                    @endif
                    
                    <div class="progress mb-2">
                        <div class="progress-bar {{ $translation->confidence_score >= 0.7 ? 'bg-success' : 'bg-danger' }}" 
                             role="progressbar" 
                             style="width: {{ $translation->confidence_score * 100 }}%">
                            {{ round($translation->confidence_score * 100) }}%
                        </div>
                    </div>
                    <small class="text-muted">AI Confidence Score</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
