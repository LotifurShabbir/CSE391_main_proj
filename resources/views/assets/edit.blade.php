@extends('layouts.app')

@section('title', 'Edit '.$asset->asset_tag)

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('assets.index') }}">Assets</a><span class="sep">/</span>
                <a href="{{ route('assets.show', $asset) }}" class="mono">{{ $asset->asset_tag }}</a><span class="sep">/</span>
                <span class="current">Edit</span>
            </div>
            <h1>Edit {{ $asset->equipment_name }}</h1>
            <div class="d-flex align-items-center gap-2 mt-2">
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
