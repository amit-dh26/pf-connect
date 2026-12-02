document.querySelectorAll('.legacy-menu details').forEach(menu => {
  menu.addEventListener('toggle', () => {
    if (menu.open) document.querySelectorAll('.legacy-menu details').forEach(other => { if (other !== menu) other.open = false; });
  });
});
document.addEventListener('click', event => {
  if (!event.target.closest('.legacy-menu details')) document.querySelectorAll('.legacy-menu details').forEach(menu => { menu.open = false; });
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') document.querySelectorAll('.legacy-menu details').forEach(menu => { menu.open = false; });
});

document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));

document.addEventListener('wheel', event => {
  if (event.target instanceof HTMLInputElement && event.target.type === 'number' && document.activeElement === event.target) {
    event.preventDefault();
  }
}, { passive: false });

document.querySelectorAll('[data-family-editor]').forEach(editor => {
  editor.querySelector('[data-family-add]').addEventListener('click', () => {
    if (editor.querySelectorAll('[data-family-rows] [data-family-row]').length >= 20) return;
    const index = Number(editor.dataset.nextIndex);
    editor.dataset.nextIndex = index + 1;
    const html = editor.querySelector('template').innerHTML.replaceAll('__INDEX__', String(index));
    editor.querySelector('[data-family-rows]').insertAdjacentHTML('beforeend', html);
    editor.querySelector('[data-family-rows]').lastElementChild.querySelector('input').focus();
  });
  editor.addEventListener('click', event => {
    const button = event.target.closest('[data-family-remove]');
    if (button) button.closest('[data-family-row]').remove();
  });
});

document.querySelectorAll('[data-master-sections]').forEach(master => {
  const links = [...master.querySelectorAll('[data-master-tab]')];
  const sections = [...master.querySelectorAll('.master-section')];
  const form = master.closest('form');
  const activeSection = form.querySelector('input[name="active_section"]');
  const navigationLinks = document.querySelectorAll('[data-employee-nav]');
  const show = id => {
    if (activeSection) activeSection.value = id;
    navigationLinks.forEach(link => {
      const url = new URL(link.href);
      url.searchParams.set('section', id);
      link.href = url.href;
    });
    sections.forEach(section => { section.hidden = section.id !== id; });
    links.forEach(link => {
      if (link.hash === '#' + id) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  };
  links.forEach(link => link.addEventListener('click', event => {
    event.preventDefault();
    show(link.hash.slice(1));
  }));
  const errorSection = master.querySelector('[aria-invalid="true"], [data-has-errors]')?.closest('.master-section');
  const hashSection = sections.find(section => '#' + section.id === window.location.hash);
  const savedSection = sections.find(section => section.id === activeSection?.value);
  show((errorSection || savedSection || hashSection || sections[0]).id);
  let showingInvalidSection = false;
  form.addEventListener('invalid', event => {
    const section = event.target.closest('.master-section');
    if (section && !showingInvalidSection) {
      showingInvalidSection = true;
      show(section.id);
      setTimeout(() => { showingInvalidSection = false; }, 0);
    }
  }, true);
});


document.querySelectorAll('[data-employee-edit]').forEach(form => {
  const snapshot = () => JSON.stringify([...new FormData(form).entries()]
    .filter(([key]) => !['_token', '_method', 'active_section', 'save_action'].includes(key))
    .map(([key, value]) => [key, value instanceof File ? (value.name ? [value.name, value.size, value.lastModified] : null) : value]));
  const original = snapshot();
  let leaving = false;
  const dirty = () => form.dataset.unsaved === 'true' || snapshot() !== original;
  const approveLeaving = () => !dirty() || window.confirm('You have unsaved employee changes. Leave without saving?');
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
    const target = new URL(link.href, window.location.href);
    if (!['http:', 'https:'].includes(target.protocol)) return;
    if (target.origin === window.location.origin && target.pathname === window.location.pathname && target.search === window.location.search) return;
    if (!approveLeaving()) {
      event.preventDefault();
      return;
    }
    leaving = true;
  });
  document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    if (event.target !== form && !approveLeaving()) {
      event.preventDefault();
      return;
    }
    leaving = true;
  });
  window.addEventListener('beforeunload', event => {
    if (!leaving && dirty()) {
      event.preventDefault();
      event.returnValue = '';
    }
  });
  window.addEventListener('pageshow', () => { leaving = false; });
});

document.querySelectorAll('[data-company-cities]').forEach(container => {
  const state = document.getElementById(container.dataset.stateField);
  const city = container.querySelector('select');
  const cities = JSON.parse(container.querySelector('[data-city-options]').textContent);
  state?.addEventListener('change', () => {
    const selected = city.value;
    const names = cities[state.value] || [];
    city.replaceChildren(new Option('Select a city / location', ''));
    const savedCity = container.dataset.savedCity;
    if (savedCity && !names.includes(savedCity)) {
      city.add(new Option(savedCity + ' (existing value; review for selected state)', savedCity));
    }
    names.forEach(name => city.add(new Option(name, name)));
    city.value = [...city.options].some(option => option.value === selected) ? selected : '';
  });
});
