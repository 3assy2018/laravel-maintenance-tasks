@extends('maintenance-tasks::layouts.app')

@section('content')
<h1 class="title">Maintenance Tasks</h1>

{{-- Active Tasks --}}
<div data-refresh>
    <h2 class="subtitle">Active Tasks</h2>
    @if($grouped['active']->isEmpty())
        <p class="has-text-grey">No active tasks.</p>
    @else
        <div class="columns is-multiline">
            @foreach($grouped['active'] as $task)
                <div class="column is-full">
                    @include('maintenance-tasks::tasks._task', ['task' => $task])
                </div>
            @endforeach
        </div>
    @endif
</div>

<hr>

{{-- New Tasks --}}
<h2 class="subtitle">New Tasks</h2>
@if($grouped['new']->isEmpty())
    <p class="has-text-grey">No new tasks.</p>
@else
    <div class="columns is-multiline">
        @foreach($grouped['new'] as $task)
            <div class="column is-one-third">
                @include('maintenance-tasks::tasks._task', ['task' => $task])
            </div>
        @endforeach
    </div>
@endif

<hr>

{{-- Completed Tasks --}}
<h2 class="subtitle">Completed Tasks</h2>
@if($grouped['completed']->isEmpty())
    <p class="has-text-grey">No completed tasks.</p>
@else
    <div class="columns is-multiline">
        @foreach($grouped['completed'] as $task)
            <div class="column is-full">
                @include('maintenance-tasks::tasks._task', ['task' => $task])
            </div>
        @endforeach
    </div>
@endif

@include('maintenance-tasks::tasks._custom')
@endsection
