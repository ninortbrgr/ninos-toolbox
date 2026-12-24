// Wird im <head> ohne defer geladen: Die Klasse steht damit vor dem ersten Bild,
// und ohne JavaScript bleibt alles sichtbar.
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', () => {
  setUpConfirm();
  setUpReveal();
  setUpCategoryField();
  setUpBackground();
  setUpFolders();
  setUpSearch();
});

const prefersCalm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

// Rückfrage vor dem Löschen
function setUpConfirm() {
  document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && !confirm(question)) event.preventDefault();
  });
}

// Elemente gleiten beim ersten Erscheinen nacheinander herein
function setUpReveal() {
  const observer = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach((entry, index) => {
      entry.target.style.setProperty('--delay', `${Math.min(index * 45, 500)}ms`);
      entry.target.classList.add('in');
      observer.unobserve(entry.target);
    });
  });
  document.querySelectorAll('[data-reveal]').forEach((element) => observer.observe(element));
}

// Formular: Feld für neue Kategorie nur bei Bedarf zeigen,
// und bei gewähltem Ordner dessen Kategorie übernehmen.
function setUpCategoryField() {
  const category = document.querySelector('[data-category]');
  if (!category) return;
  const newCategory = document.querySelector('[data-new-category]');
  const folder = document.querySelector('[data-folder]');
  const sync = () => {
    const folderCategory = folder?.selectedOptions[0]?.dataset.categoryId;
    if (folderCategory) category.value = folderCategory;
    category.disabled = Boolean(folderCategory);
    const isNew = !category.disabled && category.value === 'new';
    newCategory.hidden = !isNew;
    newCategory.querySelector('input').required = isNew;
  };
  category.addEventListener('change', () => {
    sync();
    if (category.value === 'new') newCategory.querySelector('input').focus();
  });
  folder?.addEventListener('change', sync);
  // Auch nach "Zurück", wenn der Browser die Auswahl wiederherstellt
  window.addEventListener('pageshow', sync);
  sync();
}

// Der Hintergrund wechselt mit jeder Kategorie zwischen Schwarz und Blau
function setUpBackground() {
  const chapters = [...document.querySelectorAll('[data-chapter]')];
  if (!chapters.length) return;
  let queued = false;
  const update = () => {
    queued = false;
    const visible = chapters.filter((chapter) => !chapter.hidden);
    const line = innerHeight * 0.45;
    const atTop = scrollY < 8;
    const current = atTop ? 0 : visible.findLastIndex((chapter) => chapter.getBoundingClientRect().top <= line);
    document.body.classList.toggle('blue', Math.max(current, 0) % 2 === 1);
  };
  const queue = () => {
    if (!queued) requestAnimationFrame(update);
    queued = true;
  };
  addEventListener('scroll', queue, { passive: true });
  addEventListener('resize', queue);
  document.addEventListener('toolbox:filtered', queue);
  update();
}

// Ordner wachsen aus ihrem Symbol heraus und schrumpfen dorthin zurück
function setUpFolders() {
  const dialog = document.querySelector('[data-folder-dialog]');
  if (!dialog) return;
  const list = dialog.querySelector('.apps');
  let source = null;
  let closing = false;

  const animate = (direction) => {
    const from = source.getBoundingClientRect();
    const to = dialog.getBoundingClientRect();
    const x = from.left + from.width / 2 - (to.left + to.width / 2);
    const y = from.top + from.height / 2 - (to.top + to.height / 2);
    const small = prefersCalm()
      ? { opacity: 0 }
      : { opacity: 0, transform: `translate(${x}px, ${y}px) scale(${from.width / to.width}, ${from.height / to.height})` };
    const options = {
      duration: direction === 'normal' ? 520 : 300,
      easing: direction === 'normal' ? 'cubic-bezier(0.2, 0.9, 0.2, 1)' : 'cubic-bezier(0.6, 0, 0.8, 0.4)',
      direction,
      fill: 'both',
    };
    dialog.animate([{ opacity: 0 }, { opacity: 1 }], { ...options, pseudoElement: '::backdrop' });
    return dialog.animate([small, { opacity: 1, offset: 0.35 }, { opacity: 1, transform: 'none' }], options);
  };

  const close = async () => {
    if (closing || !dialog.open) return;
    closing = true;
    // Nicht endlos warten, falls der Browser die Animation anhält (Tab im Hintergrund)
    await Promise.race([animate('reverse').finished, new Promise((done) => setTimeout(done, 400))]);
    dialog.close();
    dialog.getAnimations({ subtree: true }).forEach((animation) => animation.cancel());
    closing = false;
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-folder-id]');
    // Mit Cmd/Strg/Umschalt öffnet der Browser den Ordner wie gewohnt als Seite
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const items = [...document.querySelectorAll(`[data-in-folder="${link.dataset.folderId}"]`)].map((item) => {
      const copy = item.cloneNode(true);
      copy.hidden = false;
      copy.querySelector('small')?.remove();
      for (const name of ['data-search', 'data-in-folder']) copy.removeAttribute(name);
      return copy;
    });
    dialog.querySelector('h2').textContent = link.querySelector('.app-name').textContent;
    list.replaceChildren(...items);
    dialog.querySelector('.empty').hidden = items.length > 0;
    source = link.querySelector('.icon');
    dialog.showModal();
    animate('normal');
  });
  dialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    close();
  });
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog || event.target.closest('[data-close]')) close();
  });
}

// Suche: filtert die Symbole und zeigt dabei auch Links aus Ordnern
function setUpSearch() {
  const box = document.querySelector('[data-search-box]');
  const chapters = [...document.querySelectorAll('[data-chapter]')];
  if (!box || !chapters.length) return;
  const input = box.querySelector('input');
  const noResults = document.querySelector('[data-no-results]');
  const filter = () => {
    const words = input.value.toLocaleLowerCase('de').split(/\s+/).filter(Boolean);
    let hits = 0;
    for (const chapter of chapters) {
      const title = chapter.querySelector('.chapter-title');
      let visible = 0;
      for (const item of chapter.querySelectorAll('[data-search]')) {
        const text = `${item.dataset.search} ${title.textContent}`.toLocaleLowerCase('de');
        const show = words.length ? words.every((word) => text.includes(word)) : !item.dataset.inFolder;
        item.hidden = !show;
        if (show) visible++;
        if (show && words.length) item.classList.add('in');
      }
      if (visible && words.length) title.firstElementChild.classList.add('in');
      chapter.hidden = visible === 0;
      hits += visible;
    }
    noResults.hidden = hits > 0;
    document.body.classList.toggle('searching', words.length > 0);
    document.dispatchEvent(new Event('toolbox:filtered'));
  };
  box.hidden = false;
  input.addEventListener('input', () => {
    scrollTo({ top: 0, behavior: 'instant' });
    filter();
  });
  addEventListener('pageshow', filter);
  // Einfach lostippen, ohne erst ins Feld zu klicken
  document.addEventListener('keydown', (event) => {
    const typing = event.target.closest?.('input, textarea, select, dialog');
    if (typing || event.metaKey || event.ctrlKey || event.altKey || event.key.length !== 1 || event.key === ' ') return;
    input.focus();
  });
}
