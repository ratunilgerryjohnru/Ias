@extends('layout')
@section('title','Edit Event')
@section('content')
<div class="container">
    <div class="card" style="max-width:720px;margin:0 auto">
        <span class="badge">Event management</span>
        <h1 style="margin-top:10px">Edit event</h1>
        @include('events.form')
    </div>
</div>
@endsection
