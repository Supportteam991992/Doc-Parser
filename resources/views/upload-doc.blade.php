@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white fw-bold">
                        <i class="bi bi-upload me-2"></i>Upload DOCX File for Parsing
                    </div>
                    <div class="card-body">
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif
                        <form id="uploadForm" action="{{ route('docx.parse') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="doc_file" class="form-label">Choose a Word (.docx) file</label>
                                <input class="form-control" type="file" name="doc_file" id="doc_file" accept=".docx" required>
                            </div>
                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-arrow-right-circle me-1"></i>Upload & Parse
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Spinner Overlay --}}
    <div id="spinnerOverlay" class="position-fixed top-0 start-0 w-100 h-100 d-flex justify-content-center align-items-center bg-white bg-opacity-75 d-none" style="z-index: 1050;">
        <div class="text-center">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;"></div>
            <div class="mt-3 fw-semibold">Processing your document...</div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('uploadForm').addEventListener('submit', function () {
            document.getElementById('spinnerOverlay').classList.remove('d-none');
        });
    </script>
@endpush
