@extends('layouts.studio')
@section('title', 'Edit listing')
@section('back-url','/my-listings')
@section('back-text','Back to my listings')
@section('heading')Edit <em>listing.</em>@endsection
@section('workspace')
    @include('components.listing-editor')
@endsection
