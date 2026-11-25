@extends('layouts.app')

@section('title', 'Edit Vehicle')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Edit Vehicle: {{ $vehicle->unit_code }}</h1>
            <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>

        <div class="flame-card p-4">
            <form method="POST" action="{{ route('vehicles.update', $vehicle) }}">
                @csrf
                @method('PUT')
                @include('vehicles._form', ['vehicle' => $vehicle])
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-flame">Update Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
