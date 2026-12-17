@props(['title' => 'Admin', 'header' => ''])

@extends('layouts.admin')

@php
    $title = $title ?? 'Admin';
    $header = $header ?? null;
@endphp

@if ($header)
    @section('header')
        {{ $header }}
    @show
@endif

@section('content')
    {{ $slot }}
@endsection