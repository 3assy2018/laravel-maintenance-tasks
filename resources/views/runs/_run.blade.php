@php
    use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers;

    $statusColors = [
        'enqueued'    => 'is-info',
        'running'     => 'is-primary',
        'pausing'     => 'is-warning',
        'paused'      => 'is-warning',
        'cancelling'  => 'is-danger',
        'cancelled'   => 'is-light',
        'interrupted' => 'is-info',
        'succeeded'   => 'is-success',
        'errored'     => 'is-danger',
    ];
    $progressColors = [
        'running'   => 'is-primary',
        'succeeded' => 'is-success',
        'errored'   => 'is-danger',
        'paused'    => 'is-warning',
    ];
    $statusColor   = $statusColors[$run->status] ?? 'is-light';
    $progressColor = $progressColors[$run->status] ?? 'is-info';
    $progress      = $run->tick_total ? ($run->tick_count / $run->tick_total * 100) : 0;
@endphp

<div class="box mb-3" id="run-{{ $run->id }}">
    <div class="level mb-2">
        <div class="level-left">
            <div class="level-item">
                <span class="has-text-grey is-size-7">
                    @if($run->created_at)
                        {!! ViewHelpers::timeAgo($run->created_at) !!}
                    @endif
                    &mdash; <a href="#run-{{ $run->id }}">#{{ $run->id }}</a>
                </span>
            </div>
        </div>
        <div class="level-right">
            <div class="level-item">
                <span class="tag {{ $statusColor }}">{{ $run->status }}</span>
            </div>
        </div>
    </div>

    {{-- Progress bar --}}
    @if($run->tick_total)
        <progress class="progress {{ $progressColor }} mb-1" value="{{ $run->tick_count }}" max="{{ $run->tick_total }}">
            {{ round($progress) }}%
        </progress>
        <p class="progress-label has-text-grey">
            {{ number_format($run->tick_count) }} / {{ number_format($run->tick_total) }}
            ({{ round($progress) }}%)
            @php $ttc = $run->timeToCompletion(); @endphp
            @if($ttc !== null && $ttc > 0 && in_array($run->status, ['running', 'pausing']))
                &mdash; ~{{ ViewHelpers::timeRunningInWords($ttc) }} remaining
            @endif
        </p>
    @elseif($run->tick_count > 0)
        <p class="progress-label has-text-grey">{{ number_format($run->tick_count) }} processed</p>
    @endif

    {{-- Status-specific info (whitelist to prevent path traversal) --}}
    @php
        $allowedStatuses = ['enqueued','running','pausing','paused','cancelling','cancelled','interrupted','succeeded','errored'];
        $statusPartial = in_array($run->status, $allowedStatuses, true)
            ? $run->status
            : 'custom';
    @endphp
    @include('maintenance-tasks::runs.info._' . $statusPartial, ['run' => $run])

    {{-- Arguments --}}
    @if(!empty($run->arguments))
        @include('maintenance-tasks::runs._arguments', ['run' => $run])
    @endif

    {{-- Metadata --}}
    @if(!empty($run->metadata))
        @include('maintenance-tasks::runs._metadata', ['run' => $run])
    @endif

    {{-- CSV Download --}}
    @if(isset($run->metadata['csv_file_path']))
        @include('maintenance-tasks::runs._csv', ['run' => $run])
    @endif

    {{-- Action buttons --}}
    <div class="buttons mt-3">
        @if(in_array($run->status, ['running', 'pausing']))
            <form method="POST" action="{{ route('maintenance-tasks.runs.pause', [$taskName, $run->id]) }}">
                @csrf
                <button type="submit" class="button is-warning is-small">
                    {{ $run->status === 'pausing' && $run->isStuck() ? 'Force Pause' : 'Pause' }}
                </button>
            </form>
        @endif

        @if(in_array($run->status, ['running', 'paused', 'pausing', 'cancelling', 'interrupted']))
            <form method="POST" action="{{ route('maintenance-tasks.runs.cancel', [$taskName, $run->id]) }}">
                @csrf
                <button type="submit" class="button is-danger is-small">
                    {{ ($run->status === 'cancelling' || $run->status === 'running') && $run->isStuck() ? 'Force Cancel' : 'Cancel' }}
                </button>
            </form>
        @endif

        @if(in_array($run->status, ['paused', 'errored', 'interrupted']))
            <form method="POST" action="{{ route('maintenance-tasks.runs.resume', [$taskName, $run->id]) }}">
                @csrf
                <button type="submit" class="button is-primary is-small">Resume</button>
            </form>
        @endif
    </div>
</div>
