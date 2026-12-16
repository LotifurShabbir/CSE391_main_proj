@extends('layouts.app')

@section('title', 'Add asset')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('assets.index') }}">Assets</a><span class="sep">/</span>
                <span class="current">New</span>
            </div>
            <h1>Add asset</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('assets.store') }}" novalidate>
        @csrf
        @include('assets._form')
    </form>
@endsection
