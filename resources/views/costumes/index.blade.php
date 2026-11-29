@extends('layouts.store')

@section('title', 'Danh mục')

@section('content')
    <header class="catalog-heading">
        <h1>Thuê trang phục theo ngày</h1>
        <p>Khám phá áo dài, đồ kỷ yếu, vest và trang phục biểu diễn.</p>
    </header>

    <div class="costume-grid">
        @foreach ($costumes as $slug => $costume)
            @include('costumes.card', ['heading' => 'h2'])
        @endforeach
    </div>
@endsection
