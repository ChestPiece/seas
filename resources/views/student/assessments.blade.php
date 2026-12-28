@extends('layouts.app')
@section('title', 'Assessments')
@section('content')
<form>@include('teacher._section')</form>
<div class="card">@include('_assessments')</div>
@include('_chart', ['title' => 'My Marks (%)', 'type' => 'bar', 'data' => $marks, 'max' => 100])
@endsection
