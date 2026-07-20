@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h1>Translation Management</h1>
            <p class="text-muted">Manage AI-powered translations for your content</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Translations</h5>
                    <h2 class="card-text">{{ $statistics['total_translations'] }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Approved</h5>
                    <h2 class="card-text">{{ $statistics['approved_translations'] }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Manual</h5>
                    <h2 class="card-text">{{ $statistics['manual_translations'] }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Flagged</h5>
                    <h2 class="card-text">{{ $statistics['flagged_translations'] }}</h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.translations.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Language</label>
                    <select name="language" class="form-select">
                        <option value="">All Languages</option>
                        @foreach(config('languages.supported') as $code => $lang)
                            <option value="{{ $code }}" {{ request('language') == $code ? 'selected' : '' }}>
                                {{ $lang['flag'] }} {{ $lang['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Confidence</label>
                    <select name="confidence" class="form-select">
                        <option value="">All</option>
                        <option value="high" {{ request('confidence') == 'high' ? 'selected' : '' }}>High (≥70%)</option>
                        <option value="low" {{ request('confidence') == 'low' ? 'selected' : '' }}>Low (<70%)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All</option>
                        <option value="manual" {{ request('type') == 'manual' ? 'selected' : '' }}>Manual</option>
                        <option value="ai" {{ request('type') == 'ai' ? 'selected' : '' }}>AI Generated</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <div class="form-check">
                        <input type="checkbox" name="flagged" class="form-check-input" id="flagged" {{ request('flagged') ? 'checked' : '' }}>
                        <label class="form-check-label" for="flagged">Show only flagged translations</label>
                    </div>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.translations.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Translations Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Translations ({{ $translations->total() }})</h5>
            <div>
                <a href="{{ route('admin.translations.statistics') }}" class="btn btn-info btn-sm">Statistics</a>
                <a href="{{ route('admin.translations.export') }}" class="btn btn-success btn-sm">Export</a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll"></th>
                            <th>ID</th>
                            <th>Model</th>
                            <th>Field</th>
                            <th>Language</th>
                            <th>Translation</th>
                            <th>Confidence</th>
                            <th>Status</th>
                            <th>Flags</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($translations as $translation)
                        <tr class="{{ $translation->needsReview() ? 'table-warning' : '' }}">
                            <td><input type="checkbox" class="translation-checkbox" value="{{ $translation->id }}"></td>
                            <td>{{ $translation->id }}</td>
                            <td>{{ class_basename($translation->translatable_type) }} #{{ $translation->translatable_id }}</td>
                            <td>{{ $translation->field }}</td>
                            <td>
                                {{ config('languages.supported.' . $translation->language . '.flag', '') }}
                                {{ config('languages.supported.' . $translation->language . '.name', $translation->language) }}
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 200px;">
                                    {{ Str::limit($translation->translation, 50) }}
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $translation->confidence_score >= 0.7 ? 'bg-success' : 'bg-danger' }}">
                                    {{ round($translation->confidence_score * 100) }}%
                                </span>
                            </td>
                            <td>
                                @if($translation->is_approved)
                                    <span class="badge bg-success">Approved</span>
                                @else
                                    <span class="badge bg-warning">Pending</span>
                                @endif
                            </td>
                            <td>
                                @if($translation->quality_flags > 0)
                                    <span class="badge bg-danger">{{ $translation->quality_flags }}</span>
                                @else
                                    <span class="text-muted">0</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.translations.show', $translation) }}" class="btn btn-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.translations.edit', $translation) }}" class="btn btn-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if(!$translation->is_approved)
                                        <form action="{{ route('admin.translations.approve', $translation) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-success" title="Approve">
                                                <i class="bi bi-check"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.translations.retranslate', $translation) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary" title="Re-translate with AI">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    <button class="btn btn-success btn-sm" id="batchApprove">Approve Selected</button>
                    <button class="btn btn-danger btn-sm" id="batchDelete">Delete Selected</button>
                </div>
                <nav>
                    {{ $translations->links() }}
                </nav>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.translation-checkbox').forEach(cb => cb.checked = this.checked);
});

document.getElementById('batchApprove').addEventListener('click', function() {
    const selected = Array.from(document.querySelectorAll('.translation-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) return alert('Select translations first');
    
    if (confirm('Approve ' + selected.length + ' translations?')) {
        fetch('{{ route('admin.translations.batchApprove') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ translations: selected })
        }).then(() => location.reload());
    }
});

document.getElementById('batchDelete').addEventListener('click', function() {
    const selected = Array.from(document.querySelectorAll('.translation-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) return alert('Select translations first');
    
    if (confirm('Delete ' + selected.length + ' translations?')) {
        fetch('{{ route('admin.translations.batchDelete') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ translations: selected })
        }).then(() => location.reload());
    }
});
</script>
@endsection
