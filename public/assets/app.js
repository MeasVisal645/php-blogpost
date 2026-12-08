'use strict';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

(() => {
  const form = document.getElementById('search-form');
  const results = document.getElementById('results');
  if (!form || !results) return;
  const status = document.getElementById('search-status');
  let timer = null;
  let controller = null;

  const run = async () => {
    const params = new URLSearchParams(new FormData(form));
    controller?.abort(); // drop stale requests
    controller = new AbortController();
    results.classList.add('loading');
    try {
      const res = await fetch('/api/search?' + params, {
        headers: { Accept: 'application/json' },
        signal: controller.signal,
      });
      const data = await res.json();
      if (data.ok) {
        results.innerHTML = data.html;
        status.textContent = data.total + (data.total === 1 ? ' post found' : ' posts found');
        history.replaceState(null, '', '/?' + params);
      }
    } catch (err) {
      if (err.name !== 'AbortError') status.textContent = 'Search failed — try again.';
    } finally {
      results.classList.remove('loading');
    }
  };

  const debounced = () => { clearTimeout(timer); timer = setTimeout(run, 300); };
  form.addEventListener('input', debounced);
  form.addEventListener('submit', (e) => { e.preventDefault(); run(); });
})();

/* ---- post a comment without reloading ---- */
(() => {
  const form = document.getElementById('comment-form');
  if (!form) return;
  const list = document.getElementById('comment-list');
  const count = document.getElementById('comment-count');
  const textarea = form.querySelector('textarea');
  const error = document.getElementById('comment-error');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const button = form.querySelector('button');
    button.disabled = true;
    try {
      const res = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-Token': csrf },
        body: new FormData(form),
      });
      const data = await res.json();
      if (data.ok) {
        document.getElementById('no-comments')?.classList.add('d-none');
        list.insertAdjacentHTML('beforeend', data.html);
        count.textContent = String(Number(count.textContent) + 1);
        textarea.value = '';
        textarea.classList.remove('is-invalid');
        error.classList.remove('d-block');
      } else {
        error.textContent = data.errors ? Object.values(data.errors).join(' ') : data.error;
        textarea.classList.add('is-invalid');
        error.classList.add('d-block');
      }
    } catch {
      error.textContent = 'Network error — please try again.';
      error.classList.add('d-block');
    } finally {
      button.disabled = false;
    }
  });
})();
