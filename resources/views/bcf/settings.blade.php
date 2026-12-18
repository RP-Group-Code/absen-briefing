@extends('layouts.hut')

@section('title', 'Pengaturan Undian')
@section('description', 'Atur cara mengundi hadiah untuk setiap kategori doorprize HUT BRI.')

@section('content')
    <main class="container py-4">
        @include('bcf.header', ['heading' => 'Pengaturan Undian'])

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        @include('bcf.category-modes')
    </main>
@endsection
