document.addEventListener('DOMContentLoaded', () => {
    const panel = document.querySelector('#catalog-search');
    if (!panel) return;

    const form = panel.querySelector('form');
    const input = form.elements.q;
    const status = panel.querySelector('[data-search-status]');
    const defaults = panel.querySelector('[data-search-default]');
    const results = panel.querySelector('[data-search-results]');
    const empty = panel.querySelector('[data-search-empty]');
    const matches = results.querySelector('[data-search-matches]');
    const all = results.querySelector('[data-search-all]');
    const history = panel.querySelector('[data-search-history]');
    const links = history.querySelector('[data-search-history-links]');
    const historyKey = 'formula-search-history';
    let recent = [];
    let timer, pending, opener, popular, displayedQuery = '';

    try {
        const saved = JSON.parse(localStorage.getItem(historyKey) || '[]');
        if (Array.isArray(saved)) recent = saved.filter(value => typeof value === 'string').slice(0, 6);
    } catch (_) {}

    function fullUrl(query) {
        const url = new URL(form.action);
        url.searchParams.set('q', query);
        return url;
    }

    function renderHistory() {
        history.hidden = !recent.length;
        links.replaceChildren(...recent.map(term => {
            const link = document.createElement('a');
            const text = document.createElement('span');
            link.href = fullUrl(term);
            link.dataset.searchTerm = '';
            text.textContent = term;
            link.append(text);
            return link;
        }));
    }

    function saveHistory(query) {
        recent = query ? [query, ...recent.filter(term => term !== query)].slice(0, 6) : [];
        try { localStorage.setItem(historyKey, JSON.stringify(recent)); } catch (_) {}
        renderHistory();
    }

    async function request(query, signal, mode) {
        const body = new URLSearchParams({ajax_call: 'y', INPUT_ID: input.id, q: query, l: '2'});
        if (mode) body.set('search_lay_mode', mode);
        const response = await fetch(form.action, {method: 'POST', body, signal});
        if (!response.ok) throw new Error('Search request failed');
        const fragment = new DOMParser().parseFromString(await response.text(), 'text/html')
            .querySelector('[data-search-response]');
        if (!fragment) throw new Error('Search response missing');
        return fragment;
    }

    function loadPopular() {
        if (popular) return;
        popular = request('букет', AbortSignal.timeout(10000), 'popular').then(fragment => {
            if (!fragment.childElementCount) return;
            panel.querySelectorAll('[data-search-recommendations]').forEach(target => {
                target.replaceChildren(...Array.from(fragment.children, node => node.cloneNode(true)));
                target.parentElement.hidden = false;
            });
            document.dispatchEvent(new Event('formula:wishlist:render'));
        }).catch(() => { popular = null; });
    }

    function cancelSearch() {
        clearTimeout(timer);
        pending?.abort();
    }

    function updateSearch() {
        cancelSearch();
        const query = input.value.trim();
        status.hidden = true;
        if (query.length < 2) {
            defaults.hidden = false;
            results.hidden = true;
            empty.hidden = true;
            return;
        }
        timer = setTimeout(async () => {
            const controller = new AbortController();
            pending = controller;
            try {
                const signal = AbortSignal.any([controller.signal, AbortSignal.timeout(10000)]);
                const fragment = await request(query, signal);
                if (signal.aborted || input.value.trim() !== query) return;
                defaults.hidden = true;
                results.hidden = true;
                empty.hidden = true;
                if (fragment.childElementCount) {
                    matches.replaceChildren(...fragment.children);
                    document.dispatchEvent(new Event('formula:wishlist:render'));
                    all.href = fullUrl(query);
                    displayedQuery = query;
                    results.querySelector('[data-search-related]').hidden = !/роз/i.test(query);
                    results.hidden = false;
                } else {
                    empty.querySelector('[data-search-empty-text]').textContent =
                        'По запросу «' + query + '» ничего не нашлось — но мы точно найдём что-то для вас';
                    empty.hidden = false;
                }
            } catch (_) {
                if (!controller.signal.aborted) {
                    status.textContent = 'Поиск временно недоступен. Попробуйте повторить запрос.';
                    status.hidden = false;
                }
            }
        }, 250);
    }

    document.querySelectorAll('button.search-trigger').forEach(button => {
        button.setAttribute('aria-controls', panel.id);
        button.addEventListener('click', () => {
            if (panel.open) return;
            opener = button;
            panel.showModal();
            input.focus();
            renderHistory();
            document.dispatchEvent(new Event('formula:wishlist:render'));
            updateSearch();
            loadPopular();
        });
    });
    panel.querySelector('[data-search-close]').addEventListener('click', () => panel.close());
    panel.addEventListener('click', event => {
        if (event.target === panel && event.clientY > panel.getBoundingClientRect().bottom) panel.close();
        const term = event.target.closest('[data-search-term]');
        if (term && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            input.value = new URL(term.href).searchParams.get('q') || '';
            input.focus();
            updateSearch();
        }
        if (event.target.closest('[data-search-all], [data-search-matches] a')) saveHistory(displayedQuery);
    });
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            panel.close();
        }
    });
    panel.addEventListener('close', () => {
        cancelSearch();
        opener?.focus();
    });
    panel.querySelector('[data-search-clear-history]').addEventListener('click', () => saveHistory(''));
    input.addEventListener('input', updateSearch);
    form.addEventListener('submit', event => {
        const query = input.value.trim();
        if (!query) event.preventDefault();
        else {
            input.value = query;
            saveHistory(query);
        }
    });
});
