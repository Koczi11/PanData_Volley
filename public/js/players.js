(() => {
    const filterForm = document.querySelector('[data-players-filter-form]');
    const searchInput = document.querySelector('[data-players-search]');
    const filterSelects = document.querySelectorAll('[data-players-filter-select]');
    const playerItems = Array.from(document.querySelectorAll('[data-player-item]'));
    const rosterCountEl = document.querySelector('[data-roster-count]');
    const emptyLiveEl = document.querySelector('[data-players-empty-live]');

    const totalClubPlayers = rosterCountEl instanceof HTMLElement
        ? Number.parseInt(rosterCountEl.dataset.totalPlayers || String(playerItems.length), 10)
        : playerItems.length;
    const hasServerFilter = rosterCountEl instanceof HTMLElement
        && rosterCountEl.dataset.hasServerFilter === 'true';

    function formatCount(visibleCount, query) {
        if (hasServerFilter || query !== '') {
            return `${visibleCount} / ${totalClubPlayers} Players`;
        }
        return `${totalClubPlayers} ${totalClubPlayers === 1 ? 'Player' : 'Players'}`;
    }

    function applyLiveSearch() {
        if (!(searchInput instanceof HTMLInputElement)) {
            return;
        }

        const query = searchInput.value.trim().toLocaleLowerCase();
        let visibleCount = 0;

        playerItems.forEach((item) => {
            if (!(item instanceof HTMLElement)) {
                return;
            }
            const haystack = (item.dataset.searchText || '').toLocaleLowerCase();
            const isMatch = query === '' || haystack.includes(query);
            item.hidden = !isMatch;
            if (isMatch) {
                visibleCount += 1;
            }
        });

        if (rosterCountEl instanceof HTMLElement && playerItems.length > 0) {
            rosterCountEl.textContent = formatCount(visibleCount, query);
        }

        if (emptyLiveEl instanceof HTMLElement) {
            emptyLiveEl.hidden = visibleCount > 0;
        }
    }

    if (searchInput instanceof HTMLInputElement && playerItems.length > 0) {
        searchInput.addEventListener('input', applyLiveSearch);
    }

    if (filterForm instanceof HTMLFormElement) {
        filterSelects.forEach((select) => {
            select.addEventListener('change', () => {
                filterForm.submit();
            });
        });
    }
})();
