@php use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers; @endphp
<p class="is-size-7 has-text-success mt-1">
    Completed successfully
    @if($run->ended_at)
        &mdash; {!! ViewHelpers::timeAgo($run->ended_at) !!}
    @endif
    @if($run->time_running > 0)
        &mdash; {{ ViewHelpers::timeRunningInWords($run->time_running) }}
    @endif
</p>
