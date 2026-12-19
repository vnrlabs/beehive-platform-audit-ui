@php($selected = $filters[$field] ?? '')
<div>
    <label for="audit-{{ $field }}" class="text-sm font-medium">{{ __('platform-audit-ui::audit.'.$field) }}</label>
    @if (isset($choices[$field]))
        <select id="audit-{{ $field }}" name="{{ $field }}" data-audit-choice class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            <option value="">{{ __('platform-audit-ui::audit.any') }}</option>
            @if ($selected !== '' && !in_array($selected, $choices[$field], true))
                <option value="{{ $selected }}" selected>{{ $selected }}</option>
            @endif
            @foreach ($choices[$field] as $choice)
                <option value="{{ $choice }}" @selected($selected === $choice)>{{ $choice }}</option>
            @endforeach
        </select>
        <input type="search" data-audit-search="{{ $field }}" maxlength="255" hidden
               aria-label="{{ __('platform-audit-ui::audit.search_options', ['field' => __('platform-audit-ui::audit.'.$field)]) }}"
               placeholder="{{ __('platform-audit-ui::audit.search_options', ['field' => __('platform-audit-ui::audit.'.$field)]) }}"
               class="mt-1 w-full rounded-md border border-slate-400 px-3 py-2 text-sm">
    @else
        <input id="audit-{{ $field }}" name="{{ $field }}" value="{{ $selected }}" maxlength="255"
               type="{{ in_array($field, ['from', 'through'], true) ? 'date' : 'text' }}"
               class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
    @endif
</div>
