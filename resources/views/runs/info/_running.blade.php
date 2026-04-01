@php use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers; @endphp
<p class="is-size-7 has-text-primary mt-1">
    Running
    @if($run->started_at)
        &mdash; started {!! ViewHelpers::timeAgo($run->started_at) !!}
    @endif
    @if($run->time_running > 0)
        &mdash; {{ ViewHelpers::timeRunningInWords($run->time_running) }}
    @endif
</p>
