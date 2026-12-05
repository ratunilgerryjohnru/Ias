@extends('layout')
@section('title','Create Event')
@section('content')
<div class="container">
    <div class="card" style="max-width:720px;margin:0 auto">
        <span class="badge">Event setup</span>
        <h1 style="margin-top:10px">Create event</h1>
        @include('events.form')
    </div>
</div>
@endsection
