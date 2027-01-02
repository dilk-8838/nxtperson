

// Farming-first look: added after resources/js/app.js by vite.config.js.
// Where a page lists technology before farming, move the farming entry in front of it.
for (const [technology, farming] of [['/services/it-technology', '/services/agriculture'], ['/products/it', '/products']]) {
    document.querySelectorAll(`:is(main, footer) a[href$="${technology}"]`).forEach((link) => {
        let item = link;
        while (item.parentElement && !item.parentElement.querySelector(`a[href$="${farming}"]`)) item = item.parentElement;
        const other = [...(item.parentElement?.children ?? [])].find((el) => el.matches(`a[href$="${farming}"]`) || el.querySelector(`a[href$="${farming}"]`));
        if (other?.tagName === item.tagName && item.compareDocumentPosition(other) & Node.DOCUMENT_POSITION_FOLLOWING) item.before(other);
    });
}
const workAreas = document.querySelector('#tracks .grid');
workAreas?.prepend(workAreas.children[1]);

const farmingTab = document.getElementById('about-problem-tabs-tab-agriculture');
farmingTab?.parentElement.prepend(farmingTab);
farmingTab?.click();
document.querySelector('[data-about-dot="1"]')?.click();
