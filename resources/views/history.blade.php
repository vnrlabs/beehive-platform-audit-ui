@extends('ui-shell::layouts.admin')

@section('content')
    @include('platform-audit-ui::heading')
    <form action="{{ route('platform-audit-ui.history') }}" method="get"
          data-audit-filters="{{ route('platform-audit-ui.options') }}"
          data-failed="{{ __('platform-audit-ui::audit.options_failed') }}"
          class="my-5 grid gap-4 rounded-lg border border-slate-200 bg-white p-4">
        @include('platform-audit-ui::filters')
        <label class="text-sm font-medium">
            {{ __('platform-audit-ui::audit.per_page') }}
            <select name="per_page" class="mt-1 block rounded-md border border-slate-400 bg-white px-3 py-2">
                @foreach ($pageSizes as $size)
                    <option value="{{ $size }}" @selected($records->perPage() === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('platform-audit-ui::audit.apply') }}</button>
    </form>
    @include('platform-audit-ui::filter-search')

    @if ($records->isEmpty())
        <p>{{ __('platform-audit-ui::audit.empty_history') }}</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col" class="px-4 py-3">
                                {{ __('platform-audit-ui::audit.'.$column) }}
                                @if ($column === 'occurred_at') ({{ $timezone->getName() }}) @endif
                            </th>
                        @endforeach
                        <th scope="col" class="px-4 py-3">{{ __('platform-audit-ui::audit.view_entry') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($records as $record)
                        @php
                            $entry = $record->entry;
                            $storedReferences = \VnrLabs\Beehive\PlatformAuditUi\AuditEnrichment::entryReferences($entry);
                        @endphp
                        <tr>
                            @foreach ($columns as $column)
                                <td class="px-4 py-3">
                                    @include('platform-audit-ui::history-cell')
                                </td>
                            @endforeach
                            <td class="px-4 py-3">
                                <a class="underline" href="{{ route('platform-audit-ui.entry', ['entry' => $record->id]) }}">{{ __('platform-audit-ui::audit.view_entry') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <div class="mt-5">{{ $records->links() }}</div>
@endsection
