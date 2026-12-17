// Security and data: the summary cards become a swipe row with dots on mobile.
(() => {
  window.RL.slider(window.RL.$('.s-summary__grid'));
  // The hero title's <br> is hidden on mobile (security.css); a space before it keeps the words apart
  window.RL.$$('.s-hero h1 br').forEach((br) => br.before(' '));
})();
