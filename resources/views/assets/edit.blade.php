@extends('layouts.app')

@section('title', 'Edit '.$asset->asset_tag)
@section('page-title', 'Inventory')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('assets.show', $asset) }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to asset</a>
            <h1 class="mt-1">Edit {{ $asset->equipment_name }}</h1>
            <div class="d-flex align-items-center gap-2">
                <span class="asset-tag">{{ $asset->asset_tag }}</span>
                @include('partials.status-badge', ['status' => $asset->status])
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('assets.update', $asset) }}" novalidate>
        @csrf
        @method('PUT')
        @include('assets._form')
    </form>
@endsection
