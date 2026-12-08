@extends('layouts.app')

@section('title', 'Add Asset')
@section('page-title', 'Inventory')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('assets.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to assets</a>
            <h1 class="mt-1">Add Asset</h1>
            <p class="text-muted mb-0">Register a new piece of equipment. Fields marked <span class="text-danger">*</span> are required.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('assets.store') }}" novalidate>
        @csrf
        @include('assets._form')
    </form>
@endsection
