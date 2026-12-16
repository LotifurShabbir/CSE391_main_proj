@extends('layouts.app')

@section('title', 'Add store')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('stores.index') }}">Stores</a><span class="sep">/</span>
                <span class="current">New</span>
            </div>
            <h1>Add store</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('stores.store') }}" novalidate>
        @csrf
        @include('stores._form')
    </form>
@endsection
