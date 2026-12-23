// Busy state: stops double submits and shows that something is happening.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
    return;
  }
  if (form.method === 'dialog' || form.target === '_blank') return;
  const button = event.submitter;
  if (button) setTimeout(() => { button.disabled = true; button.textContent = button.dataset.busy || 'Please wait…'; });
});
// Back/forward cache would otherwise restore a disabled button.
window.addEventListener('pageshow', (event) => { if (event.persisted) window.location.reload(); });

document.addEventListener('click', (event) => {
  const page = event.target.closest('[data-fragment] .pager a');
  if (page) {
    event.preventDefault();
    const box = page.closest('[data-fragment]');
    box.dataset.fragment = page.href;
    loadFragment(box);
    return;
  }

  const opener = event.target.closest('[data-dialog]');
  if (!opener) return;
  const dialog = document.getElementById(opener.dataset.dialog);
  if (opener.dataset.action) dialog.querySelector('form').action = opener.dataset.action;
  dialog.querySelectorAll('[data-fill]').forEach((el) => {
    const value = opener.dataset[el.dataset.fill] || '';
    'value' in el ? (el.value = value) : (el.textContent = value);
  });
  dialog.showModal();
});
document.addEventListener('click', (event) => event.target.closest('[data-close]')?.closest('dialog').close());

// Panels that load after the page, with loading and error states.
async function loadFragment(box) {
  try {
    const response = await fetch(box.dataset.fragment, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    if (!response.ok) throw new Error(response.status);
    box.innerHTML = await response.text();
  } catch {
    box.innerHTML = '<div class="empty"><b>Could not load this list</b>Check your connection. <button class="small" type="button">Try again</button></div>';
    box.querySelector('button').addEventListener('click', () => {
      box.innerHTML = '<div class="empty loading">Loading…</div>';
      loadFragment(box);
    });
  }
}
document.querySelectorAll('[data-fragment]').forEach((box) => {
  loadFragment(box);
  if (box.dataset.refresh) setInterval(() => { if (!document.hidden) loadFragment(box); }, box.dataset.refresh * 1000);
});

// Lesson form: show only the fields of the chosen type.
const type = document.querySelector('[data-lesson-type]');
if (type) {
  const sync = () => document.querySelectorAll('[data-for-type]').forEach((el) => { el.hidden = el.dataset.forType !== type.value; });
  type.addEventListener('change', sync);
  sync();
}
