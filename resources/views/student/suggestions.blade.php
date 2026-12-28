@extends('layouts.app')
@section('title', 'Suggestions')
@section('content')
<form>@include('teacher._section')</form>
<div class="card"><div class="card-body"><h2>Improvement Suggestions</h2>@include('_suggestions', ['canRead' => true])</div></div>
@endsection
