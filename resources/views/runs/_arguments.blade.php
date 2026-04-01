@php
    $masked = $run->maskedArguments();
@endphp
<details class="mt-2">
    <summary class="is-size-7 has-text-grey" style="cursor:pointer;">Arguments</summary>
    <table class="table is-narrow is-fullwidth mt-1">
        <tbody>
            @foreach($masked as $key => $value)
                <tr>
                    <th class="is-size-7" style="font-family: monospace; width: 40%;">{{ $key }}</th>
                    <td class="is-size-7"><code>{{ $value }}</code></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</details>
