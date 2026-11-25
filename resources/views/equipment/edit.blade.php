@extends('layouts.app')

@section('title', 'Edit Equipment')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Edit Equipment: {{ $equipment->asset_code }}</h1>
            <a href="{{ route('equipment.show', $equipment) }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('equipment.update', $equipment) }}">
                @csrf
                @method('PUT')
                @include('equipment._form', ['equipment' => $equipment])
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('equipment.show', $equipment) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Update Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
