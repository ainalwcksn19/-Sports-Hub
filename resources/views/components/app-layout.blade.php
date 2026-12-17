@props(['title' => '', 'header' => ''])

@extends('layouts.app')

@section('title', $title)

@if ($header)
    @section('header')
        {{ $header }}
    @show
@endif

@section('content')
    {{ $slot }}
@endsection