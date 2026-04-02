@extends('maintenance-tasks::layouts.app')

@php
    use Melassy\LaravelMaintenanceTasks\Support\ViewHelpers;
@endphp

@section('content')
<div class="level">
    <div class="level-left">
        <div class="level-item">
            <h1 class="title">
                {{ $task->displayName() }}
                @if($task->deleted)
                    <span class="tag is-warning is-medium ml-2">Deleted</span>
                @endif
            </h1>
        </div>
    </div>
    <div class="level-right">
        <div class="level-item">
            <a href="{{ route('maintenance-tasks.index') }}" class="button is-light">← Back</a>
        </div>
    </div>
</div>

<p class="has-text-grey is-size-7 mb-4">{{ $task->name }}</p>

{{-- Run Form --}}
@if(!$task->deleted)
<div class="box">
    <h2 class="subtitle">Run Task</h2>
    <form action="{{ route('maintenance-tasks.runs.store', $task->name) }}" method="POST"
          @if($task->csvTask) enctype="multipart/form-data" @endif>
        @csrf

        @if(isset($errors) && $errors->any())
            <div class="notification is-danger is-light">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($task->csvTask)
            <div class="field">
                <label class="label">CSV File <span class="has-text-danger">*</span></label>
                <div class="control">
                    <input class="input" type="file" name="csv_file" accept=".csv" required>
                </div>
            </div>
        @endif

        @php
            $formParams   = class_exists($task->name) ? $task->name::taskParameters() : [];
            $formInstance = null;
            if (class_exists($task->name)) {
                try { $formInstance = app()->make($task->name); } catch (\Throwable) {}
            }
        @endphp
        @foreach($task->parameterNames as $paramName)
            @php
                $param     = $formParams[$paramName] ?? null;
                $label     = $param['label'] ?? $paramName;
                $type      = $param['type'] ?? 'string';
                $hasDefault = $param['hasDefault'] ?? false;
                $default   = $param['default'] ?? '';
                $required  = $formInstance ? ViewHelpers::attributeRequired($formInstance, $paramName) : false;
                $inclusionValues = $formInstance ? ViewHelpers::resolveInclusionValues($formInstance, $paramName) : null;
            @endphp

            <div class="field">
                <label class="label">
                    {{ $label }}
                    @if($required) <span class="has-text-danger">*</span> @endif
                </label>
                <div class="control">
                    @if($inclusionValues !== null)
                        <div class="select">
                            <select name="{{ $paramName }}">
                                <option value="">-- select --</option>
                                @foreach($inclusionValues as $val)
                                    <option value="{{ $val }}" @if(old($paramName, $default) === $val) selected @endif>{{ $val }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($type === 'bool' || $type === 'boolean')
                        <label class="checkbox">
                            <input type="checkbox" name="{{ $paramName }}" value="1"
                                @if(old($paramName, $default)) checked @endif>
                            {{ $label }}
                        </label>
                    @elseif($type === 'int' || $type === 'integer')
                        <input class="input" type="number" name="{{ $paramName }}"
                               value="{{ old($paramName, $default) }}"
                               @if($required) required @endif>
                    @elseif($type === 'float' || $type === 'double')
                        <input class="input" type="number" step="any" name="{{ $paramName }}"
                               value="{{ old($paramName, $default) }}"
                               @if($required) required @endif>
                    @elseif($type === 'DateTimeInterface' || str_contains($type, 'DateTime'))
                        <input class="input" type="datetime-local" name="{{ $paramName }}"
                               value="{{ old($paramName, $default) }}"
                               @if($required) required @endif>
                    @else
                        <textarea class="textarea" name="{{ $paramName }}"
                                  @if($required) required @endif
                                  rows="2">{{ old($paramName, $default) }}</textarea>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="field">
            <div class="control">
                <button type="submit" class="button is-primary">Run Task</button>
            </div>
        </div>
    </form>
</div>
@endif

{{-- Source Code --}}
@if($task->code)
<details class="box source-code mb-4">
    <summary class="subtitle is-6 mb-0" style="cursor: pointer;">Source Code</summary>
    <pre class="mt-3"><code class="language-php">{{ $task->code }}</code></pre>
</details>
@endif

{{-- Active Runs --}}
<div data-refresh>
    <h2 class="subtitle">Active Runs</h2>
    @if($task->activeRuns->isEmpty())
        <p class="has-text-grey">No active runs.</p>
    @else
        @foreach($task->activeRuns as $run)
            @include('maintenance-tasks::runs._run', ['run' => $run, 'taskName' => $task->name])
        @endforeach
    @endif
</div>

{{-- Previous Runs --}}
<h2 class="subtitle">Previous Runs</h2>
@if($task->runsPage->records->isEmpty())
    <p class="has-text-grey">No previous runs.</p>
@else
    @foreach($task->runsPage->records as $run)
        @include('maintenance-tasks::runs._run', ['run' => $run, 'taskName' => $task->name])
    @endforeach

    @if(!$task->runsPage->isLast())
        <nav class="level mt-4">
            <div class="level-right">
                <a class="button is-light" href="{{ route('maintenance-tasks.show', $task->name) }}?cursor={{ $task->runsPage->nextCursor }}">
                    Next page →
                </a>
            </div>
        </nav>
    @endif
@endif

{{-- Auto-refresh script: polls while active runs exist, full-reloads when they complete --}}
<script>
(function () {
    var INTERVAL = 3000;
    var el = document.querySelector('[data-refresh]');

    function hasRuns(container) {
        return container && container.querySelector('.box') !== null;
    }

    // Don't start polling if there are no active runs right now
    if (!el || !hasRuns(el)) { return; }

    var timer = setInterval(function () {
        fetch(window.location.href, { credentials: 'same-origin' })
            .then(function (res) { return res.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var fresh = doc.querySelector('[data-refresh]');
                if (!fresh) { return; }

                if (!hasRuns(fresh)) {
                    // Active runs emptied — full reload so Previous Runs section updates
                    clearInterval(timer);
                    window.location.reload();
                    return;
                }

                el.innerHTML = fresh.innerHTML;
            })
            .catch(function () {
                clearInterval(timer);
                window.location.reload();
            });
    }, INTERVAL);
})();
</script>
@endsection
