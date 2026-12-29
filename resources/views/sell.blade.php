@extends('layouts.studio')
@section('title', 'Sell an item')
@section('heading')Sell an <em>item.</em>@endsection
@section('workspace')
    @include('components.listing-editor', ['annonce'=>null])
@endsection
