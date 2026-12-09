document.addEventListener('DOMContentLoaded', function () {
  var items = document.querySelectorAll('.reveal');

  // Old browsers: just show everything
  if (!('IntersectionObserver' in window)) {
    items.forEach(function (el) { el.classList.add('is-visible'); });
    return;
  }

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  items.forEach(function (el) { observer.observe(el); });
});

// Copy-link buttons: <button data-copy="https://...">
document.addEventListener('click', function (event) {
  var btn = event.target.closest('[data-copy]');
  if (!btn || !navigator.clipboard) { return; }

  navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () {
    var icon = btn.querySelector('i');
    if (!icon) { return; }
    icon.className = 'bi bi-check-lg';
    setTimeout(function () { icon.className = 'bi bi-link-45deg'; }, 1800);
  });
});

// Forms with data-once: disable the button after the first click
document.querySelectorAll('form[data-once]').forEach(function (form) {
  form.addEventListener('submit', function () {
    var btn = form.querySelector('[type="submit"]');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Sending...';
    }
  });
});