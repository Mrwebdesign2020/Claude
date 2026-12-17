// For agencies page: the fixed line on the sample quote cycles through the store sizes.
(() => {
  const { $, toast, slider } = window.RL;

  // Mobile (<1024px): role cards and deliverable cards become swipe rows.
  slider($('.ag-roles__cards'));
  slider($('.ag-deliver-cards'), { light: true });

  const btn = $('#quoteFixed');
  const price = $('#quotePrice');
  if (!btn || !price) return;
  const sizes = [
    { name: 'Small', price: '€149' },
    { name: 'Medium', price: '€349' },
    { name: 'Large', price: '€749' },
  ];
  let i = 1;
  btn.addEventListener('click', () => {
    i = (i + 1) % sizes.length;
    price.textContent = sizes[i].price;
    price.classList.remove('ag-price-flash');
    void price.offsetWidth;
    price.classList.add('ag-price-flash');
    toast(`${sizes[i].name} store: ${sizes[i].price}, fixed. The free scan tells you which size applies.`);
  });
})();
