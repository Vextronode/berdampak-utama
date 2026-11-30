export function initLandingFilter() {
    const section = document.getElementById('portofolio');
    if (!section) return;

    const yearBtns = section.querySelectorAll('.year-filter-btn');
    const programBtns = section.querySelectorAll('.program-filter-btn');
    const cards = section.querySelectorAll('.project-card');
    if (cards.length === 0) return;

    const emptyState = document.getElementById('empty-projects-state');
    const grid = document.getElementById('projects-grid');
    const emptyResetBtn = document.getElementById('empty-reset-btn');
    const viewAllLink = document.getElementById('view-all-programs-link');

    const defaultYear = section.dataset.defaultYear || 'semua';
    const maxVisible = Number(section.dataset.maxVisible || 6);
    const catalogBaseUrl = section.dataset.catalogUrl || '/program';

    let activeYear = section.dataset.selectedYear || defaultYear;
    let activeProgram = section.dataset.selectedProgram || 'semua';

    const activeClasses = ['bg-primary', 'text-white', 'border', 'border-primary', 'shadow-xs', 'hover:bg-primary-royal-indigo', 'hover:text-white'];
    const inactiveClasses = ['border', 'border-outline-variant', 'bg-surface', 'text-on-surface-variant', 'hover:border-primary', 'hover:text-primary', 'hover:bg-surface-variant'];

    function syncButtonGroup(buttons, attr, value) {
        buttons.forEach((btn) => {
            const isMatch = btn.getAttribute(attr) === String(value);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
            if (isMatch) {
                inactiveClasses.forEach((cls) => btn.classList.remove(cls));
                activeClasses.forEach((cls) => btn.classList.add(cls));
            } else {
                activeClasses.forEach((cls) => btn.classList.remove(cls));
                inactiveClasses.forEach((cls) => btn.classList.add(cls));
            }
        });
    }

    function updateCatalogHref() {
        if (!viewAllLink) return;
        const params = new URLSearchParams();
        if (activeProgram && activeProgram !== 'semua') {
            params.set('program', activeProgram);
        }
        if (activeYear && activeYear !== 'semua') {
            params.set('year', activeYear);
        }
        const qs = params.toString();
        viewAllLink.setAttribute('href', qs ? `${catalogBaseUrl}?${qs}` : catalogBaseUrl);
    }

    function applyFilter(updateUrl = true) {
        syncButtonGroup(yearBtns, 'data-year-filter', activeYear);
        syncButtonGroup(programBtns, 'data-program-filter', activeProgram);

        let matchedCount = 0;

        cards.forEach((card) => {
            const cardYear = card.getAttribute('data-year');
            const cardProgram = card.getAttribute('data-program-type') || 'kkn-tematik';

            const yearOk = activeYear === 'semua' || String(cardYear) === String(activeYear);
            const programOk = activeProgram === 'semua' || String(cardProgram) === String(activeProgram);
            const matches = yearOk && programOk;

            if (matches) {
                matchedCount++;
                const withinLimit = maxVisible <= 0 || matchedCount <= maxVisible;
                card.classList.toggle('hidden', !withinLimit);
            } else {
                card.classList.add('hidden');
            }
        });

        if (emptyState) {
            emptyState.classList.toggle('hidden', matchedCount > 0);
        }
        if (grid) {
            grid.classList.toggle('hidden', matchedCount === 0);
        }

        updateCatalogHref();

        if (updateUrl) {
            const params = new URLSearchParams();
            if (String(activeYear) !== String(defaultYear)) {
                params.set('year', activeYear);
            }
            if (activeProgram !== 'semua') {
                params.set('program', activeProgram);
            }
            const qs = params.toString();
            const newUrl = qs ? `${window.location.pathname}?${qs}` : window.location.pathname;
            window.history.replaceState(null, '', newUrl);
        }
    }

    yearBtns.forEach((btn) => {
        btn.addEventListener('click', function () {
            activeYear = this.getAttribute('data-year-filter') || 'semua';
            applyFilter(true);
        });
    });

    programBtns.forEach((btn) => {
        btn.addEventListener('click', function () {
            activeProgram = this.getAttribute('data-program-filter') || 'semua';
            applyFilter(true);
        });
    });

    if (emptyResetBtn) {
        emptyResetBtn.addEventListener('click', () => {
            activeYear = 'semua';
            activeProgram = 'semua';
            applyFilter(true);
        });
    }

    const urlParams = new URLSearchParams(window.location.search);
    const initialYear = urlParams.get('year');
    const initialProgram = urlParams.get('program');
    if (initialYear) activeYear = initialYear;
    if (initialProgram) activeProgram = initialProgram;

    applyFilter(false);
}
