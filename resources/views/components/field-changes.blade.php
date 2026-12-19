@if ($rows === null)
    <p>{{ __('platform-audit-ui::audit.changes_missing') }}</p>
@elseif ($rows === [])
    <p>{{ __('platform-audit-ui::audit.changes_empty') }}</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr>
                    <th scope="col">{{ __('platform-audit-ui::audit.field') }}</th>
                    <th scope="col">{{ __('platform-audit-ui::audit.before') }}</th>
                    <th scope="col">{{ __('platform-audit-ui::audit.after') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <th scope="row">
                            {{ $row['field'] }}
                            @if ($row['label'] !== null)
                                <span class="block font-normal">{{ $row['label'] }}</span>
                            @endif
                        </th>
                        @foreach (['before', 'after'] as $side)
                            <td>
                                @if ($row[$side]['expand'])
                                    <details>
                                        <summary>{{ __('platform-audit-ui::audit.details') }}</summary>
                                        <pre class="whitespace-pre-wrap break-all">{{ $row[$side]['text'] }}</pre>
                                    </details>
                                @else
                                    <span class="break-all">{{ $row[$side]['text'] }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
