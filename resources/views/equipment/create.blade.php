@extends('layouts.app')

@section('title', 'Add Equipment')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Add Equipment</h1>
            <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary btn-sm">Back to Equipment</a>
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('equipment.store') }}">
                @csrf
                @include('equipment._form', ['equipment' => null])
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Save Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
