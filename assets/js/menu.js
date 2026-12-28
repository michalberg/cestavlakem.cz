(function () {
  var nav = document.getElementById('site-navigation');
  var button = nav && nav.querySelector('.menu-toggle');
  if (!button) return;
  button.setAttribute('aria-expanded', 'false');
  button.addEventListener('click', function () {
    button.setAttribute('aria-expanded', String(nav.classList.toggle('toggled-on')));
  });
})();
