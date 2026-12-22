/* Style by Vale · panel: la lista de subcategorías de un servicio se filtra según su categoría. */
(() => {
  document.querySelectorAll('[data-service-form]').forEach((form) => {
    const category = form.querySelector('select[name="category_id"]');
    const sub = form.querySelector('select[name="subcategory_id"]');
    if (!category || !sub) return;

    const sync = () => {
      let selectedHidden = false;
      [...sub.options].forEach((opt) => {
        const cat = opt.dataset.category;
        const hide = !!cat && cat !== category.value;
        opt.hidden = hide;
        opt.disabled = hide;
        if (hide && opt.selected) selectedHidden = true;
      });
      if (selectedHidden) sub.value = '';
    };

    category.addEventListener('change', sync);
    sync();
  });
})();
