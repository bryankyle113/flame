@extends('layouts.app')

@section('title', 'Add Personnel')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Add Personnel</h1>
            <a href="{{ route('personnel.index') }}" class="btn btn-outline-secondary btn-sm">Back to Personnel</a>
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('personnel.store') }}">
                @csrf
                @include('personnel._form', ['person' => null])
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('personnel.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Save Personnel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
