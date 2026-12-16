const moduleSearch = document.querySelector('[data-module-search]');
if (moduleSearch) {
    const searchInput = moduleSearch.querySelector('input');
    const products = Array.from(document.querySelectorAll('[data-shop-product]'));
    const empty = document.querySelector('[data-shop-empty]');
    const normalize = (text) => text.trim().toLocaleLowerCase('fr').normalize('NFD').replace(/\p{M}/gu, '');
    const labels = products.map((product) => normalize(product.dataset.searchText));
    const filterProducts = () => {
        const query = normalize(searchInput.value);
        let visible = 0;
        products.forEach((product, index) => {
            product.hidden = !labels[index].includes(query);
            if (!product.hidden) visible += 1;
        });
        empty.hidden = visible > 0;
    };
    searchInput.addEventListener('input', filterProducts);
    moduleSearch.hidden = false;
    filterProducts();
}

document.querySelectorAll('form[data-module-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.moduleConfirm)) event.preventDefault();
    });
});
