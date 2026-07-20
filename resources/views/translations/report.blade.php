@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Report Translation Issue</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <strong>Help us improve!</strong> If you notice any issues with this translation, please let us know.
                    </div>

                    <div class="mb-4">
                        <h6>Original Text:</h6>
                        <div class="p-3 bg-light border rounded mb-3">
                            {{ $translation->original_text }}
                        </div>
                        
                        <h6>Translated Text:</h6>
                        <div class="p-3 bg-light border rounded">
                            {{ $translation->translation }}
                        </div>
                    </div>

                    <form method="POST" action="{{ route('translations.report', $translation) }}">
                        @csrf
                        
                        <div class="mb-3">
                            <label for="reason" class="form-label">What's wrong with this translation?</label>
                            <textarea class="form-control" id="reason" name="reason" rows="4" required
                                      placeholder="Please describe the issue (e.g., incorrect meaning, poor grammar, cultural inappropriateness, etc.)"></textarea>
                            @error('reason')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Common issues:</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addReason('Incorrect meaning')">
                                    Incorrect meaning
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addReason('Poor grammar')">
                                    Poor grammar
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addReason('Cultural inappropriateness')">
                                    Cultural inappropriateness
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addReason('Missing context')">
                                    Missing context
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addReason('Wrong tone')">
                                    Wrong tone
                                </button>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-flag"></i> Submit Report
                            </button>
                            <a href="{{ request()->header('referer') ?: back()->getTargetUrl() }}" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function addReason(text) {
    const textarea = document.getElementById('reason');
    if (textarea.value) {
        textarea.value += ', ' + text;
    } else {
        textarea.value = text;
    }
}
</script>
@endsection
