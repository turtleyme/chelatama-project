@extends('layouts.app')

@section('title', 'Edit Hak Akses')
@section('eyebrow', 'Administrator')
@section('page_title', 'Edit Hak Akses')

@section('content')
<div class="mx-auto max-w-3xl">
    <form action="{{ route('users.update', $user) }}" method="POST" class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm">
        @method('PUT')
        @include('users._form')
    </form>
</div>
@endsection
