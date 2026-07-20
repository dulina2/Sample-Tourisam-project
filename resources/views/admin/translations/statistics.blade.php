@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.translations.index') }}">Translations</a></li>
                    <li class="breadcrumb-item active">Statistics</li>
                </ol>
            </nav>
            <h1>Translation Statistics</h1>
        </div>
    </div>

    <!-- Overview Cards -->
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
                    <small>{{ round(($statistics['approved_translations'] / max($statistics['total_translations'], 1)) * 100, 1) }}% of total</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Manual</h5>
                    <h2 class="card-text">{{ $statistics['manual_translations'] }}</h2>
                    <small>{{ round(($statistics['manual_translations'] / max($statistics['total_translations'], 1)) * 100, 1) }}% of total</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Low Confidence</h5>
                    <h2 class="card-text">{{ $statistics['low_confidence'] }}</h2>
                    <small>{{ round(($statistics['low_confidence'] / max($statistics['total_translations'], 1)) * 100, 1) }}% of total</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- By Language -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Translations by Language</h5>
                </div>
                <div class="card-body">
                    @if($byLanguage->count() > 0)
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Language</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($byLanguage as $code => $count)
                                <tr>
                                    <td>
                                        {{ config('languages.supported.' . $code . '.flag', '') }}
                                        {{ config('languages.supported.' . $code . '.name', $code) }}
                                    </td>
                                    <td>{{ $count }}</td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: {{ round(($count / $statistics['total_translations']) * 100) }}%">
                                                {{ round(($count / $statistics['total_translations']) * 100) }}%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-muted">No translation data available.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- By Model Type -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Translations by Model Type</h5>
                </div>
                <div class="card-body">
                    @if($byModel->count() > 0)
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Model</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($byModel as $type => $count)
                                <tr>
                                    <td>{{ class_basename($type) }}</td>
                                    <td>{{ $count }}</td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: {{ round(($count / $statistics['total_translations']) * 100) }}%">
                                                {{ round(($count / $statistics['total_translations']) * 100) }}%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-muted">No translation data available.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Low Confidence by Language -->
        <div class="col-md-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Low Confidence Translations by Language</h5>
                </div>
                <div class="card-body">
                    @if($lowConfidenceByLanguage->count() > 0)
                        <table class="table table-danger">
                            <thead>
                                <tr>
                                    <th>Language</th>
                                    <th>Low Confidence Count</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lowConfidenceByLanguage as $code => $count)
                                <tr>
                                    <td>
                                        {{ config('languages.supported.' . $code . '.flag', '') }}
                                        {{ config('languages.supported.' . $code . '.name', $code) }}
                                    </td>
                                    <td>{{ $count }}</td>
                                    <td>
                                        <a href="{{ route('admin.translations.index', ['language' => $code, 'confidence' => 'low']) }}" 
                                           class="btn btn-sm btn-warning">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="alert alert-success">
                            <strong>Great!</strong> No low confidence translations found.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <a href="{{ route('admin.translations.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Translations
            </a>
        </div>
    </div>
</div>
@endsection
