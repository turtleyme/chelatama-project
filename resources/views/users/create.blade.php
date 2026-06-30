@extends('layouts.app')

@section('title', 'Tambah User')
@section('eyebrow', 'Administrator')
@section('page_title', 'Tambah User')

@section('content')
<div class="mx-auto max-w-3xl">
    <form action="{{ route('users.store') }}" method="POST" class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm">
        @include('users._form')
    </form>
</div>
@endsection
