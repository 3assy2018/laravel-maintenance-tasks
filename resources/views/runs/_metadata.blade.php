@php
    // Strip internal/system keys from the user-facing metadata display
    $displayMetadata = collect($run->metadata)->except(['tick_count_at_start', 'csv_file_path'])->all();
@endphp
@if(!empty($displayMetadata))
<details class="mt-2">
    <summary class="is-size-7 has-text-grey" style="cursor:pointer;">Metadata</summary>
    <table class="table is-narrow is-fullwidth mt-1">
        <tbody>
            @foreach($displayMetadata as $key => $value)
                <tr>
                    <th class="is-size-7" style="font-family: monospace; width: 40%;">{{ $key }}</th>
                    <td class="is-size-7"><code>{{ is_array($value) ? json_encode($value) : $value }}</code></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</details>
@endif
