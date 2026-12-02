document.addEventListener('DOMContentLoaded', () => {

  // 1. Show / Hide Password Toggle
  document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', () => {
      const passwordInput = document.getElementById(button.getAttribute('data-target'));
      if (passwordInput) {
        const isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? 'Hide' : 'Show';
      }
    });
  });

  // 2. Client-Side Form Validation
  const listingForm = document.getElementById('listingForm');
  if (listingForm) {
    listingForm.addEventListener('submit', (e) => {
      let isValid = true;
      document.querySelectorAll('.error-text').forEach(el => el.textContent = '');

      const title = document.getElementById('title');
      const price = document.getElementById('price');
      const category = document.getElementById('category');
      const description = document.getElementById('description');

      if (title && !title.value.trim()) {
        showError(title, 'Please enter an item title.');
        isValid = false;
      }
      if (price && (!price.value || parseFloat(price.value) <= 0)) {
        showError(price, 'Please enter a valid price in KSh.');
        isValid = false;
      }
      if (category && !category.value) {
        showError(category, 'Please select a category.');
        isValid = false;
      }
      if (description && !description.value.trim()) {
        showError(description, 'Please enter a short description.');
        isValid = false;
      }

      if (!isValid) e.preventDefault();
    });
  }

  function showError(inputElement, message) {
    const errorSpan = document.getElementById(`${inputElement.id}-error`);
    if (errorSpan) errorSpan.textContent = message;
  }

  // 3. Live Listing Preview
  const titleInput = document.getElementById('title');
  const priceInput = document.getElementById('price');
  const conditionInput = document.getElementById('condition');
  const transitionInput = document.getElementById('transition_type');
  const imageInput = document.getElementById('image');

  const previewTitle = document.getElementById('preview-title');
  const previewPrice = document.getElementById('preview-price');
  const previewCondition = document.getElementById('preview-condition');
  const previewTransition = document.getElementById('preview-transition');
  const previewImageBox = document.getElementById('preview-image-box');

  if (titleInput && previewTitle) {
    titleInput.addEventListener('input', (e) => {
      previewTitle.textContent = e.target.value.trim() || 'Item Name Placeholder';
    });
  }

  if (priceInput && previewPrice) {
    priceInput.addEventListener('input', (e) => {
      const val = parseFloat(e.target.value);
      previewPrice.textContent = !isNaN(val) ? `KSh ${val.toLocaleString()}` : 'KSh 0';
    });
  }

  if (conditionInput && previewCondition) {
    conditionInput.addEventListener('change', (e) => {
      previewCondition.textContent = e.target.value || 'Good';
    });
  }

  if (transitionInput && previewTransition) {
    transitionInput.addEventListener('change', (e) => {
      previewTransition.textContent = e.target.value;
    });
  }

  if (imageInput && previewImageBox) {
    imageInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = (event) => {
          previewImageBox.innerHTML = `<img src="${event.target.result}" alt="Preview" style="width:100%; height:100%; object-fit:cover;">`;
        };
        reader.readAsDataURL(file);
      } else {
        previewImageBox.textContent = 'Photo Preview';
      }
    });
  }

  // 4. Inline Dependent Package Calculator (Auto-updates Price & Description)
  const modeRadios = document.querySelectorAll('input[name="listing_mode"]');
  const packageBox = document.getElementById('package-builder-box');
  const bundleItems = [];
  const addItemBtn = document.getElementById('add-to-bundle-btn');

  function updatePackageVisibility() {
    const selected = document.querySelector('input[name="listing_mode"]:checked');
    if (packageBox && selected) {
      packageBox.style.display = (selected.value === 'package') ? 'block' : 'none';
    }
  }

  modeRadios.forEach(radio => {
    radio.addEventListener('change', updatePackageVisibility);
  });
  updatePackageVisibility(); // Sync immediately if browser remembered radio state

  if (addItemBtn) {
    addItemBtn.addEventListener('click', () => {
      const nameInput = document.getElementById('bundle-item-name');
      const bPriceInput = document.getElementById('bundle-item-price');
      const catInput = document.getElementById('bundle-item-category');

      const itemTitle = nameInput ? nameInput.value.trim() : '';
      const itemPrice = bPriceInput ? parseFloat(bPriceInput.value) : NaN;
      const itemCategory = catInput ? catInput.value : '';

      if (itemTitle && !isNaN(itemPrice) && itemPrice > 0) {
        bundleItems.push({ title: itemTitle, price: itemPrice, category: itemCategory });
        nameInput.value = '';
        bPriceInput.value = '';
        syncPackageToForm();
      }
    });
  }

  function syncPackageToForm() {
    const itemCountEl = document.getElementById('summary-count');
    const totalValueEl = document.getElementById('summary-total');
    const listEl = document.getElementById('bundle-items-list');
    const descInput = document.getElementById('description');

    const totalCount = bundleItems.length;
    const totalValue = bundleItems.reduce((sum, item) => sum + item.price, 0);

    if (itemCountEl) itemCountEl.textContent = `${totalCount} item${totalCount === 1 ? '' : 's'}`;
    if (totalValueEl) totalValueEl.textContent = `KSh ${totalValue.toLocaleString()}`;

    if (listEl) {
      listEl.innerHTML = bundleItems.map((item, idx) => `
        <li style="display:flex; justify-content:space-between; align-items:center; font-size:13px; padding:4px 0; border-bottom:1px solid #E5E5E0;">
          <span>${item.title} (${item.category}) — <strong>KSh ${item.price.toLocaleString()}</strong></span>
          <button type="button" onclick="removeBundleItem(${idx})" style="background:none; border:none; color:var(--color-terracotta); cursor:pointer; font-weight:bold;">✕</button>
        </li>
      `).join('');
    }

    if (priceInput) {
      priceInput.value = totalValue > 0 ? totalValue : '';
      priceInput.dispatchEvent(new Event('input'));
    }

    if (descInput) {
      if (totalCount > 0) {
        const lines = bundleItems.map(i => `• ${i.title} [${i.category}] — KSh ${i.price.toLocaleString()}`).join('\n');
        descInput.value = `Moving Package Breakdown (${totalCount} items):\n${lines}\n\nTotal Bundle Value: KSh ${totalValue.toLocaleString()}`;
      } else {
        descInput.value = '';
      }
    }
  }

  window.removeBundleItem = function(index) {
    bundleItems.splice(index, 1);
    syncPackageToForm();
  };
});