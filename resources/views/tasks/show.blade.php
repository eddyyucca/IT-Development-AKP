@extends('layouts.app')
@section('title', $project->key.'-'.$task->number.' '.$task->title)
@section('back-url', route('projects.board', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.board', $project) }}">{{ $project->key }}</a></li><li class="breadcrumb-item active">{{ $project->key }}-{{ $task->number }}</li>@endsection
@section('content')
<div class="erp-card" style="max-width:860px"><div class="erp-card-body p-0">@include('tasks.panel')</div></div>
@endsection
