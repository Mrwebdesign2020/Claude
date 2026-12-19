// For agencies page: the sample quote. The fixed line is the agency's own price; the cost line
// below it switches between the monthly and yearly billing of the Relaunch subscription.
(() => {
  const { $, toast, slider } = window.RL;

  // Mobile (<1024px): role cards and deliverable cards become swipe rows.
  slider($('.ag-roles__cards'));
  slider($('.ag-deliver-cards'), { light: true });

  const fixed = $('#quoteFixed');
  if (fixed) fixed.addEventListener('click', () => {
    toast('You set this price yourself. What Relaunch costs you is the subscription on the line below.');
  });

  const cost = $('#quoteCost');
  const value = $('#quoteCostValue');
  if (!cost || !value) return;
  const billing = [
    { label: '$19 / month', note: 'Monthly: $19 a month, cancel any time.' },
    { label: '$15 / month, billed yearly', note: 'Yearly: $15 a month, billed $180 per year.' },
  ];
  let i = 0;
  cost.addEventListener('click', () => {
    i = (i + 1) % billing.length;
    value.textContent = billing[i].label;
    value.classList.remove('ag-price-flash');
    void value.offsetWidth;
    value.classList.add('ag-price-flash');
    toast(billing[i].note);
  });
})();
