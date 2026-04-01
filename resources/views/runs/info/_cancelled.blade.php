@php use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers; @endphp
<p class="is-size-7 has-text-grey mt-1">
    Cancelled
    @if($run->ended_at)
        &mdash; {!! ViewHelpers::timeAgo($run->ended_at) !!}
    @endif
</p>
