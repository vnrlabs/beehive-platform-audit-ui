@push('scripts')
<script type="module">
    const form = document.querySelector('[data-audit-filters]');
    const status = form.querySelector('[data-audit-options-status]');
    const searches = [...form.querySelectorAll('[data-audit-search]')];
    const active = new Map();

    async function refresh(input) {
        const field = input.dataset.auditSearch;
        const select = form.elements.namedItem(field);
        const url = new URL(form.dataset.auditFilters);
        url.search = new URLSearchParams(new FormData(form));
        url.searchParams.set('field', field);
        url.searchParams.set('search', input.value);
        active.get(field)?.abort();
        const request = new AbortController();
        active.set(field, request);

        try {
            const response = await fetch(url, {
                headers: {Accept: 'application/json'},
                signal: request.signal,
                cache: 'no-store',
            });
            if (!response.ok) throw new Error();
            const {options} = await response.json();
            if (request.signal.aborted) return;
            const value = select.value;
            select.replaceChildren(select.options[0]);
            if (value && !options.includes(value)) select.add(new Option(value, value));
            for (const option of options) select.add(new Option(option, option));
            select.value = value;
            status.textContent = '';
        } catch {
            if (!request.signal.aborted) status.textContent = form.dataset.failed;
        }
    }

    for (const input of searches) {
        input.hidden = false;
        let timer;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => refresh(input), 250);
        });
    }
    form.addEventListener('change', event => {
        if (event.target.name && event.target.name !== 'per_page') {
            for (const input of searches) {
                if (event.target.name !== input.dataset.auditSearch) refresh(input);
            }
        }
    });
</script>
@endpush
