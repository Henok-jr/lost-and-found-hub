// Lost & Found Hub - client-side functionality

const $ = (sel, root = document) => root.querySelector(sel);

function enableFormSubmitButtons() {
  // Earlier UI scaffolding used disabled submit buttons; now backend is live.
  document.querySelectorAll('form button[type="submit"][disabled]').forEach((btn) => {
    btn.disabled = false;
  });
}

function showError(el, message) {
  if (!el) return;
  el.textContent = message;
  el.style.display = message ? 'block' : 'none';
}

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(email).trim());
}

function debounce(fn, wait = 250) {
  let t;
  return (...args) => {
    window.clearTimeout(t);
    t = window.setTimeout(() => fn(...args), wait);
  };
}

function wireFormValidation() {
  // Login validation
  const loginForm = $('#loginForm');
  if (loginForm) {
    const email = $('#loginEmail');
    const password = $('#loginPassword');
    const err = $('#loginError');

    const validate = () => {
      const e = String(email?.value ?? '').trim();
      const p = String(password?.value ?? '');
      if (!isValidEmail(e)) return 'Enter a valid email address.';
      if (p.length < 6) return 'Password must be at least 6 characters.';
      return '';
    };

    loginForm.addEventListener('submit', (ev) => {
      const msg = validate();
      if (msg) {
        ev.preventDefault();
        showError(err, msg);
      }
    });

    [email, password].forEach((field) => {
      field?.addEventListener('input', () => showError(err, validate()));
    });
  }

  // Register validation
  const registerForm = $('#registerForm');
  if (registerForm) {
    const name = $('#regName');
    const email = $('#regEmail');
    const password = $('#regPassword');
    const err = $('#registerError');

    const validate = () => {
      const n = String(name?.value ?? '').trim();
      const e = String(email?.value ?? '').trim();
      const p = String(password?.value ?? '');
      if (n.length < 2) return 'Name must be at least 2 characters.';
      if (!isValidEmail(e)) return 'Enter a valid email address.';
      if (p.length < 6) return 'Password must be at least 6 characters.';
      return '';
    };

    registerForm.addEventListener('submit', (ev) => {
      const msg = validate();
      if (msg) {
        ev.preventDefault();
        showError(err, msg);
      }
    });

    ;[name, email, password].forEach((field) => {
      field?.addEventListener('input', () => showError(err, validate()));
    });
  }

  // Post item validation
  const postForm = $('#postItemForm');
  if (postForm) {
    const type = $('#itemType');
    const title = $('#itemTitle');
    const err = $('#postItemError');

    const validate = () => {
      const t = String(type?.value ?? '');
      const ttl = String(title?.value ?? '').trim();
      if (t !== 'lost' && t !== 'found') return 'Select lost or found.';
      if (ttl.length < 3) return 'Title must be at least 3 characters.';
      return '';
    };

    postForm.addEventListener('submit', (ev) => {
      const msg = validate();
      if (msg) {
        ev.preventDefault();
        showError(err, msg);
      }
    });

    ;[type, title].forEach((field) => {
      field?.addEventListener('input', () => showError(err, validate()));
      field?.addEventListener('change', () => showError(err, validate()));
    });
  }
}

function renderResults(items = []) {
  const results = $('#results');
  if (!results) return;

  if (!items.length) {
    results.innerHTML = `
      <div class="card">
        <h3>No results</h3>
        <p class="muted">Try different keywords or change the filter.</p>
      </div>
    `;
    return;
  }

  results.innerHTML = items
    .map((it) => {
      const badgeClass = it.type === 'found' ? 'badge-found' : 'badge-lost';
      const badgeText = it.type === 'found' ? 'Found' : 'Lost';
      const meta = `${it.location ?? ''} • Status: ${it.status ?? 'open'}`;

      return `
        <a class="list-item" href="/item.php?id=${encodeURIComponent(it.id)}">
          <div class="badge ${badgeClass}">${badgeText}</div>
          <div>
            <h3>${escapeHtml(it.title ?? '')}</h3>
            <p class="muted">${escapeHtml(meta)}</p>
          </div>
        </a>
      `;
    })
    .join('');
}

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function wireLiveSearch() {
  const results = $('#results');
  // Important: only activate the AJAX browse/search behavior on the browse page.
  // If we bind it on other pages, it can interfere with normal form submits.
  if (!results) return;

  const form = $('#searchForm');
  const q = $('#searchQ');
  const type = $('#searchType');
  const meta = $('#searchMeta');
  if (!form || !q || !type) return;

  const run = async () => {
    const params = new URLSearchParams({
      q: String(q.value ?? ''),
      type: String(type.value ?? ''),
    });

    if (meta) meta.textContent = 'Searching…';

    try {
      const res = await fetch(`/api/search.php?${params.toString()}`, {
        headers: { Accept: 'application/json' },
      });

      if (!res.ok) throw new Error('Search failed');
      const data = await res.json();

      renderResults(data.items || []);
      if (meta) meta.textContent = `${data.count ?? 0} result(s)`;
    } catch {
      if (meta) meta.textContent = 'Could not load results.';
    }
  };

  const runDebounced = debounce(run, 250);

  // Async updates on typing / filter change
  q.addEventListener('input', runDebounced);
  type.addEventListener('change', runDebounced);

  // Prevent full page reload on submit; use fetch instead
  form.addEventListener('submit', (ev) => {
    ev.preventDefault();
    run();
  });

  // Initial load
  run();
}
