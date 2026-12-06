const state = {
  view: 'dashboard',
  month: localDateString().slice(0, 7),
  transactions: [],
  recentTransactions: [],
  categories: [],
  savings: [],
  dashboard: null,
  trendChart: null,
  categoryChart: null,
};

const currency = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
});
const shortCurrency = new Intl.NumberFormat('id-ID', {
  notation: 'compact',
  maximumFractionDigits: 1,
});
const monthNames = new Intl.DateTimeFormat('id-ID', { month: 'short' });
const monthPicker = document.getElementById('month-picker');
const monthFilter = document.getElementById('transaction-month-filter');
const modalBackdrop = document.getElementById('modal-backdrop');
const modalForm = document.getElementById('modal-form');

function localDateString(date = new Date()) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function formatMoney(value) {
  return currency.format(Number(value) || 0).replace(/\u00a0/g, ' ');
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  })[character]);
}

function formatDate(value, options = { day: 'numeric', month: 'short', year: 'numeric' }) {
  if (!value) return 'Tanpa tanggal target';
  const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
  return Number.isNaN(date.getTime()) ? 'Tanggal tidak valid' : new Intl.DateTimeFormat('id-ID', options).format(date);
}

function formatMonth(value) {
  const date = new Date(`${value}-01T00:00:00`);
  return Number.isNaN(date.getTime())
    ? value
    : new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(date);
}

async function request(path, options = {}) {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
  const response = await fetch(path, {
    ...options,
    headers: {
      Accept: 'application/json',
      ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...options.headers,
    },
  });
  let payload;
  try {
    payload = await response.json();
  } catch {
    throw new Error('Respons server tidak dapat dibaca.');
  }
  if (!response.ok) throw new Error(payload.error || payload.message || 'Permintaan gagal. Silakan coba lagi.');
  return payload.data;
}

function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  document.getElementById('toast-region').appendChild(toast);
  window.setTimeout(() => toast.remove(), 3400);
}

function showError(error) {
  showToast(error.message || 'Terjadi kesalahan. Silakan coba lagi.', 'error');
}

function getTransactionFilters() {
  const query = new URLSearchParams();
  const type = document.getElementById('transaction-type-filter').value;
  const search = document.getElementById('transaction-search').value.trim();
  if (type) query.set('type', type);
  if (search) query.set('search', search);
  if (monthFilter.value) query.set('month', monthFilter.value);
  return query.toString();
}

async function loadData() {
  monthPicker.value = state.month;
  const filterQuery = getTransactionFilters();
  const recentQuery = new URLSearchParams({ month: state.month, limit: '5' });
  const [dashboard, transactions, recentTransactions, categories, savings] = await Promise.all([
    request(`/api/dashboard?month=${encodeURIComponent(state.month)}`),
    request(`/api/transactions${filterQuery ? `?${filterQuery}` : ''}`),
    request(`/api/transactions?${recentQuery}`),
    request(`/api/categories?month=${encodeURIComponent(state.month)}`),
    request('/api/savings'),
  ]);
  state.dashboard = dashboard;
  state.transactions = transactions;
  state.recentTransactions = recentTransactions;
  state.categories = categories;
  state.savings = savings;
  renderAll();
}

function renderAll() {
  renderDashboard();
  renderTransactions();
  renderCategories();
  renderSavings();
}

function setView(view) {
  state.view = view;
  document.querySelectorAll('.page-section').forEach((section) => {
    section.classList.toggle('active', section.id === `view-${view}`);
  });
  document.querySelectorAll('.nav-item').forEach((item) => {
    item.classList.toggle('active', item.dataset.view === view);
  });
  const labels = {
    dashboard: 'Dashboard',
    transactions: 'Transaksi',
    categories: 'Kategori',
    savings: 'Target tabungan',
  };
  document.getElementById('breadcrumb-current').textContent = labels[view];
  document.getElementById('month-picker-wrap').hidden = view !== 'dashboard';
  document.getElementById('sidebar').classList.remove('mobile-open');
}

function renderDashboard() {
  if (!state.dashboard) return;
  const { summary, trend, expensesByCategory } = state.dashboard;
  document.getElementById('balance-value').textContent = formatMoney(summary.balance);
  document.getElementById('income-value').textContent = formatMoney(summary.income);
  document.getElementById('expense-value').textContent = formatMoney(summary.expense);
  document.getElementById('savings-value').textContent = formatMoney(summary.savingsSaved);
  document.getElementById('savings-foot').innerHTML = `<span class="foot-dot purple-dot"></span> Dari ${state.savings.length} target tabungan`;
  document.getElementById('donut-total').textContent = formatMoney(summary.expense);
  document.querySelector('#view-dashboard .page-subtitle').textContent = `Ringkasan keuangan ${formatMonth(state.month)}.`;
  renderTrendChart(trend);
  renderCategoryChart(expensesByCategory);
  renderRecentTransactions();
}

function renderTrendChart(trend) {
  const canvas = document.getElementById('trend-chart');
  if (!window.Chart || !canvas) return;
  if (state.trendChart) state.trendChart.destroy();
  const context = canvas.getContext('2d');
  const incomeGradient = context.createLinearGradient(0, 0, 0, 230);
  incomeGradient.addColorStop(0, 'rgba(98, 92, 245, 0.19)');
  incomeGradient.addColorStop(1, 'rgba(98, 92, 245, 0.005)');
  const expenseGradient = context.createLinearGradient(0, 0, 0, 230);
  expenseGradient.addColorStop(0, 'rgba(239, 108, 121, 0.13)');
  expenseGradient.addColorStop(1, 'rgba(239, 108, 121, 0.005)');
  state.trendChart = new Chart(context, {
    type: 'line',
    data: {
      labels: trend.map((item) => monthNames.format(new Date(`${item.month}-01T00:00:00`))),
      datasets: [
        {
          label: 'Pemasukan',
          data: trend.map((item) => item.income),
          borderColor: '#625cf5',
          backgroundColor: incomeGradient,
          fill: true,
          tension: 0.4,
          borderWidth: 2,
          pointRadius: 3,
          pointHoverRadius: 5,
          pointBackgroundColor: '#fff',
          pointBorderWidth: 2,
        },
        {
          label: 'Pengeluaran',
          data: trend.map((item) => item.expense),
          borderColor: '#ef8b96',
          backgroundColor: expenseGradient,
          fill: true,
          tension: 0.4,
          borderWidth: 2,
          pointRadius: 3,
          pointHoverRadius: 5,
          pointBackgroundColor: '#fff',
          pointBorderWidth: 2,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#292d43',
          padding: 11,
          cornerRadius: 9,
          titleFont: { family: 'DM Sans', size: 10, weight: '600' },
          bodyFont: { family: 'DM Sans', size: 10 },
          callbacks: { label: (contextItem) => `${contextItem.dataset.label}: ${formatMoney(contextItem.raw)}` },
        },
      },
      scales: {
        x: {
          grid: { display: false },
          border: { display: false },
          ticks: { color: '#a4a8b7', font: { family: 'DM Sans', size: 9 } },
        },
        y: {
          beginAtZero: true,
          border: { display: false, dash: [3, 4] },
          grid: { color: '#f0f1f5', drawTicks: false },
          ticks: {
            color: '#a4a8b7',
            padding: 9,
            font: { family: 'DM Sans', size: 8 },
            callback: (value) => `Rp ${shortCurrency.format(value)}`,
          },
        },
      },
    },
  });
}

function renderCategoryChart(categories) {
  const canvas = document.getElementById('category-chart');
  const legend = document.getElementById('category-legend');
  if (!canvas || !legend) return;
  legend.innerHTML = categories.length
    ? categories.slice(0, 6).map((category) => `
      <div class="legend-row">
        <span class="legend-color" style="background:${escapeHtml(category.color)}"></span>
        <span class="legend-name">${escapeHtml(category.name)}</span>
        <span class="legend-amount">${formatMoney(category.amount)}</span>
      </div>`).join('')
    : '<div class="empty-state" style="grid-column:1/-1;padding:12px 0">Belum ada pengeluaran bulan ini.</div>';
  if (!window.Chart) return;
  if (state.categoryChart) state.categoryChart.destroy();
  state.categoryChart = new Chart(canvas.getContext('2d'), {
    type: 'doughnut',
    data: {
      labels: categories.map((item) => item.name),
      datasets: [{
        data: categories.map((item) => item.amount),
        backgroundColor: categories.map((item) => item.color),
        borderWidth: 0,
        hoverOffset: 4,
        spacing: 3,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '75%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#292d43',
          padding: 10,
          cornerRadius: 8,
          callbacks: { label: (context) => `${context.label}: ${formatMoney(context.raw)}` },
        },
      },
    },
  });
}

function transactionSymbol(type) {
  return type === 'income' ? '↗' : '↘';
}

function transactionAmount(transaction) {
  const sign = transaction.type === 'income' ? '+' : '−';
  return `${sign} ${formatMoney(transaction.amount)}`;
}

function transactionRow(transaction, withActions = false) {
  const name = transaction.categoryName || 'Tanpa kategori';
  const categoryColor = transaction.categoryColor || '#a2a6b5';
  return `
    <div class="transaction-row">
      <div class="transaction-info">
        <span class="transaction-symbol ${transaction.type}">${transactionSymbol(transaction.type)}</span>
        <div><strong>${escapeHtml(transaction.description)}</strong><span>${transaction.type === 'income' ? 'Pemasukan' : 'Pengeluaran'}</span></div>
      </div>
      <div class="transaction-category"><i class="category-dot" style="background:${escapeHtml(categoryColor)}"></i>${escapeHtml(name)}</div>
      <span class="transaction-date">${formatDate(transaction.date)}</span>
      <strong class="transaction-amount ${transaction.type}">${transactionAmount(transaction)}</strong>
      ${withActions ? `<div class="table-actions">
        <button class="small-action" data-action="edit-transaction" data-id="${transaction.id}" type="button" aria-label="Edit transaksi"><svg viewBox="0 0 24 24" fill="none"><path d="m14 6 4 4M4 20l4.5-1 10.1-10.1a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke-linejoin="round"/></svg></button>
        <button class="small-action delete" data-action="delete-transaction" data-id="${transaction.id}" type="button" aria-label="Hapus transaksi"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      </div>` : ''}
    </div>`;
}

function renderRecentTransactions() {
  const container = document.getElementById('recent-transactions');
  if (!state.recentTransactions.length) {
    container.innerHTML = '<div class="empty-state">Belum ada transaksi pada bulan ini. Catat transaksi pertamamu!</div>';
    return;
  }
  container.innerHTML = state.recentTransactions.map((transaction) => transactionRow(transaction)).join('');
}

function renderTransactions() {
  const body = document.getElementById('transactions-body');
  const rows = state.transactions;
  if (!rows.length) {
    body.innerHTML = '<tr><td colspan="5"><div class="empty-state">Transaksi tidak ditemukan. Coba ubah filter atau tambahkan transaksi.</div></td></tr>';
  } else {
    body.innerHTML = rows.map((transaction) => `
      <tr>
        <td><div class="transaction-info">
          <span class="transaction-symbol ${transaction.type}">${transactionSymbol(transaction.type)}</span>
          <div><strong>${escapeHtml(transaction.description)}</strong><span>${transaction.type === 'income' ? 'Pemasukan' : 'Pengeluaran'}</span></div>
        </div></td>
        <td><span class="transaction-category"><i class="category-dot" style="background:${escapeHtml(transaction.categoryColor || '#a2a6b5')}"></i>${escapeHtml(transaction.categoryName || 'Tanpa kategori')}</span></td>
        <td>${formatDate(transaction.date)}</td>
        <td><strong class="transaction-amount ${transaction.type}">${transactionAmount(transaction)}</strong></td>
        <td><div class="table-actions">
          <button class="small-action" data-action="edit-transaction" data-id="${transaction.id}" type="button" aria-label="Edit transaksi"><svg viewBox="0 0 24 24" fill="none"><path d="m14 6 4 4M4 20l4.5-1 10.1-10.1a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke-linejoin="round"/></svg></button>
          <button class="small-action delete" data-action="delete-transaction" data-id="${transaction.id}" type="button" aria-label="Hapus transaksi"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        </div></td>
      </tr>`).join('');
  }
  document.getElementById('transactions-count').textContent = `${rows.length} transaksi ditampilkan`;
}

function categoryCard(category) {
  const budget = Number(category.budgetAmount) || 0;
  const spent = Number(category.monthSpent) || 0;
  const showBudget = budget > 0 && category.type !== 'income';
  const percentage = budget > 0 ? Math.round((spent / budget) * 100) : 0;
  const overspent = spent > budget;
  const budgetBlock = showBudget ? `
      <div class="category-budget">
        <div class="category-budget-meta">
          <span>${formatMoney(spent)} dari ${formatMoney(budget)}</span>
          <strong class="${overspent ? 'over-budget' : ''}">${overspent ? `Lewat ${formatMoney(spent - budget)}` : `${percentage}% terpakai`}</strong>
        </div>
        <div class="progress-track"><div class="progress-fill" style="width:${Math.min(100, percentage)}%;background:${overspent ? '#ef6c79' : escapeHtml(category.color)}"></div></div>
      </div>` : '';
  return `
    <div class="category-card">
      <i class="category-dot" style="background:${escapeHtml(category.color)}"></i>
      <span class="category-card-name">${escapeHtml(category.name)}</span>
      <span class="category-card-count">${Number(category.transactionCount) || 0} transaksi</span>
      <button class="small-action" data-action="edit-category" data-id="${category.id}" type="button" aria-label="Edit kategori"><svg viewBox="0 0 24 24" fill="none"><path d="m14 6 4 4M4 20l4.5-1 10.1-10.1a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke-linejoin="round"/></svg></button>
      <button class="small-action delete" data-action="delete-category" data-id="${category.id}" type="button" aria-label="Hapus kategori"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      ${budgetBlock}
    </div>`;
}

function renderCategories() {
  const income = state.categories.filter((item) => item.type === 'income' || item.type === 'both');
  const expense = state.categories.filter((item) => item.type === 'expense' || item.type === 'both');
  document.getElementById('income-categories').innerHTML = income.length
    ? income.map(categoryCard).join('')
    : '<div class="empty-state">Belum ada kategori pemasukan.</div>';
  document.getElementById('expense-categories').innerHTML = expense.length
    ? expense.map(categoryCard).join('')
    : '<div class="empty-state">Belum ada kategori pengeluaran.</div>';
  document.getElementById('income-category-count').textContent = `${income.length} kategori`;
  document.getElementById('expense-category-count').textContent = `${expense.length} kategori`;
}

function renderSavings() {
  const saved = state.savings.reduce((total, item) => total + Number(item.savedAmount), 0);
  const target = state.savings.reduce((total, item) => total + Number(item.targetAmount), 0);
  document.getElementById('savings-total-saved').textContent = formatMoney(saved);
  document.getElementById('savings-total-target').textContent = `Dari target ${formatMoney(target)} · ${state.savings.length} tujuan`;
  const container = document.getElementById('savings-list');
  if (!state.savings.length) {
    container.innerHTML = '<article class="panel empty-state">Belum ada target tabungan. Buat target pertamamu!</article>';
    return;
  }
  container.innerHTML = state.savings.map((item, index) => {
    const savedAmount = Number(item.savedAmount);
    const targetAmount = Number(item.targetAmount);
    const percentage = targetAmount > 0 ? Math.min(100, Math.round((savedAmount / targetAmount) * 100)) : 0;
    return `
      <article class="panel savings-card">
        <div class="savings-card-top">
          <span class="saving-icon" style="color:${escapeHtml(item.color)};background:${escapeHtml(item.color)}18">${['✦', '↗', '◇', '◎'][index % 4]}</span>
          <div class="saving-menu">
            <button class="small-action" data-action="edit-savings" data-id="${item.id}" type="button" aria-label="Edit target"><svg viewBox="0 0 24 24" fill="none"><path d="m14 6 4 4M4 20l4.5-1 10.1-10.1a2.1 2.1 0 0 0-3-3L5.5 16 4 20Z" stroke-linejoin="round"/></svg></button>
            <button class="small-action delete" data-action="delete-savings" data-id="${item.id}" type="button" aria-label="Hapus target"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
          </div>
        </div>
        <h3>${escapeHtml(item.name)}</h3>
        <p class="saving-date">${item.targetDate ? `Target ${formatDate(item.targetDate)}` : 'Tanpa batas waktu'}</p>
        <div class="saving-amounts"><strong>${formatMoney(savedAmount)}</strong><span>dari ${formatMoney(targetAmount)}</span></div>
        <div class="progress-track"><div class="progress-fill" style="width:${percentage}%;background:${escapeHtml(item.color)}"></div></div>
        <div class="saving-progress-text"><span>${percentage}% tercapai</span><strong>${percentage === 100 ? 'Tercapai!' : `Kurang ${formatMoney(Math.max(0, targetAmount - savedAmount))}`}</strong></div>
      </article>`;
  }).join('');
}

function field(label, name, control, full = false, hint = '') {
  return `<div class="form-field${full ? ' full' : ''}"><label for="field-${name}">${label}</label>${control}${hint ? `<span class="form-hint">${hint}</span>` : ''}</div>`;
}

function input(name, type, value, options = {}) {
  const escapedValue = escapeHtml(value ?? '');
  const required = options.required ? ' required' : '';
  const min = options.min !== undefined ? ` min="${options.min}"` : '';
  const max = options.max !== undefined ? ` max="${options.max}"` : '';
  const maxLength = options.maxLength !== undefined ? ` maxlength="${options.maxLength}"` : '';
  const step = options.step ? ` step="${options.step}"` : '';
  const placeholder = options.placeholder ? ` placeholder="${escapeHtml(options.placeholder)}"` : '';
  return `<input id="field-${name}" name="${name}" type="${type}" value="${escapedValue}"${required}${min}${max}${maxLength}${step}${placeholder}>`;
}

function selectField(name, entries, selected) {
  const options = entries.map(([value, label]) => `<option value="${escapeHtml(value)}"${String(value) === String(selected) ? ' selected' : ''}>${escapeHtml(label)}</option>`).join('');
  return `<select id="field-${name}" name="${name}" required>${options}</select>`;
}

function setModal(title, eyebrow, fields, submitLabel) {
  document.getElementById('modal-title').textContent = title;
  document.getElementById('modal-eyebrow').textContent = eyebrow;
  modalForm.innerHTML = `<div class="modal-form-grid">${fields.join('')}</div>
    <div class="modal-actions"><button class="button button-secondary" id="cancel-modal" type="button">Batal</button><button class="button button-primary" type="submit">${submitLabel}</button></div>`;
  modalBackdrop.classList.add('open');
  modalBackdrop.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  window.setTimeout(() => modalForm.querySelector('input, select')?.focus(), 60);
}

function openTransactionForm(transaction = null) {
  const editing = Boolean(transaction);
  const type = transaction?.type || 'expense';
  const choices = [
    ['', 'Tanpa kategori'],
    ...state.categories
      .filter((category) => category.type === type || category.type === 'both')
      .map((category) => [category.id, category.name]),
  ];
  setModal(editing ? 'Edit transaksi' : 'Transaksi baru', 'CATAT KEUANGAN', [
    field('Jenis transaksi', 'type', selectField('type', [['income', 'Pemasukan'], ['expense', 'Pengeluaran']], type)),
    field('Kategori', 'categoryId', selectField('categoryId', choices, transaction?.categoryId ?? '')),
    field('Deskripsi', 'description', input('description', 'text', transaction?.description || '', { required: true, maxLength: 180, placeholder: 'Contoh: Belanja bulanan' }), true),
    field('Jumlah (Rp)', 'amount', input('amount', 'number', transaction?.amount ?? '', { required: true, min: '1', step: '1', placeholder: '0' })),
    field('Tanggal', 'date', input('date', 'date', transaction?.date || localDateString(), { required: true })),
  ], editing ? 'Simpan perubahan' : 'Simpan transaksi');
  modalForm.dataset.kind = 'transaction';
  modalForm.dataset.id = transaction?.id || '';
  modalForm.querySelector('[name="type"]').addEventListener('change', (event) => {
    const selectedType = event.target.value;
    const categorySelect = modalForm.querySelector('[name="categoryId"]');
    const categoryChoices = [
      ['', 'Tanpa kategori'],
      ...state.categories
        .filter((category) => category.type === selectedType || category.type === 'both')
        .map((category) => [category.id, category.name]),
    ];
    categorySelect.innerHTML = categoryChoices.map(([id, name]) =>
      `<option value="${escapeHtml(id)}">${escapeHtml(name)}</option>`).join('');
  });
}

function openCategoryForm(category = null) {
  const editing = Boolean(category);
  setModal(editing ? 'Edit kategori' : 'Kategori baru', 'KELOLA KATEGORI', [
    field('Nama kategori', 'name', input('name', 'text', category?.name || '', { required: true, maxLength: 80, placeholder: 'Contoh: Pendidikan' }), true),
    field('Jenis', 'type', selectField('type', [['income', 'Pemasukan'], ['expense', 'Pengeluaran'], ['both', 'Keduanya']], category?.type || 'expense')),
    field('Anggaran bulanan (Rp)', 'budgetAmount', input('budgetAmount', 'number', category?.budgetAmount ?? '', { min: '0', step: '1', placeholder: 'Tanpa anggaran' }), false, 'Kosongkan jika tidak memakai anggaran.'),
    field('Warna kategori', 'color', input('color', 'color', category?.color || '#625cf5', { required: true })),
  ], editing ? 'Simpan perubahan' : 'Simpan kategori');
  modalForm.dataset.kind = 'category';
  modalForm.dataset.id = category?.id || '';
}

function openSavingsForm(saving = null) {
  const editing = Boolean(saving);
  setModal(editing ? 'Edit target tabungan' : 'Target tabungan baru', 'RENCANAKAN TUJUAN', [
    field('Nama target', 'name', input('name', 'text', saving?.name || '', { required: true, maxLength: 120, placeholder: 'Contoh: Dana darurat' }), true),
    field('Target (Rp)', 'targetAmount', input('targetAmount', 'number', saving?.targetAmount ?? '', { required: true, min: '1', step: '1', placeholder: '0' })),
    field('Sudah terkumpul (Rp)', 'savedAmount', input('savedAmount', 'number', saving?.savedAmount ?? 0, { required: true, min: '0', step: '1', placeholder: '0' })),
    field('Tanggal target', 'targetDate', input('targetDate', 'date', saving?.targetDate || '')),
    field('Warna', 'color', input('color', 'color', saving?.color || '#625cf5', { required: true })),
  ], editing ? 'Simpan perubahan' : 'Simpan target');
  modalForm.dataset.kind = 'savings';
  modalForm.dataset.id = saving?.id || '';
}

function closeModal() {
  modalBackdrop.classList.remove('open');
  modalBackdrop.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
  modalForm.reset();
  delete modalForm.dataset.kind;
  delete modalForm.dataset.id;
}

async function submitModal(event) {
  event.preventDefault();
  const kind = modalForm.dataset.kind;
  const id = modalForm.dataset.id;
  const formData = new FormData(modalForm);
  const body = Object.fromEntries(formData.entries());
  if (kind === 'transaction') {
    body.amount = Number(body.amount);
    body.categoryId = body.categoryId || null;
  } else if (kind === 'category') {
    body.budgetAmount = body.budgetAmount === '' ? null : Number(body.budgetAmount);
  } else if (kind === 'savings') {
    body.targetAmount = Number(body.targetAmount);
    body.savedAmount = Number(body.savedAmount);
    body.targetDate = body.targetDate || null;
  }
  const collection = { transaction: 'transactions', category: 'categories', savings: 'savings' }[kind];
  try {
    await request(`/api/${collection}${id ? `/${id}` : ''}`, {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(body),
    });
    closeModal();
    showToast(id ? 'Perubahan berhasil disimpan.' : 'Data baru berhasil ditambahkan.');
    await loadData();
  } catch (error) {
    showError(error);
  }
}

async function removeItem(kind, id, label) {
  if (!window.confirm(`Hapus ${label} ini? Tindakan ini tidak dapat dibatalkan.`)) return;
  try {
    await request(`/api/${kind}/${id}`, { method: 'DELETE' });
    showToast(`${label[0].toUpperCase()}${label.slice(1)} berhasil dihapus.`);
    await loadData();
  } catch (error) {
    showError(error);
  }
}

function exportTransactionsCsv() {
  if (!state.transactions.length) {
    showToast('Tidak ada transaksi untuk diekspor.', 'error');
    return;
  }
  const header = ['Tanggal', 'Deskripsi', 'Kategori', 'Jenis', 'Jumlah'];
  const rows = state.transactions.map((transaction) => [
    transaction.date,
    transaction.description,
    transaction.categoryName || 'Tanpa kategori',
    transaction.type === 'income' ? 'Pemasukan' : 'Pengeluaran',
    transaction.type === 'income' ? Number(transaction.amount) : -Number(transaction.amount),
  ]);
  const csv = [header, ...rows]
    .map((row) => row.map((cell) => `"${String(cell ?? '').replace(/"/g, '""')}"`).join(','))
    .join('\r\n');
  const blob = new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `transaksi-ruanguang-${localDateString()}.csv`;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
  showToast(`${state.transactions.length} transaksi berhasil diekspor.`);
}

async function handleActionClick(event) {
  const button = event.target.closest('[data-action]');
  if (!button) return;
  const { action, id } = button.dataset;
  if (action === 'edit-transaction') {
    const item = state.transactions.find((transaction) => String(transaction.id) === id)
      || state.recentTransactions.find((transaction) => String(transaction.id) === id);
    if (item) openTransactionForm(item);
  } else if (action === 'delete-transaction') {
    await removeItem('transactions', id, 'transaksi');
  } else if (action === 'edit-category') {
    const item = state.categories.find((category) => String(category.id) === id);
    if (item) openCategoryForm(item);
  } else if (action === 'delete-category') {
    await removeItem('categories', id, 'kategori');
  } else if (action === 'edit-savings') {
    const item = state.savings.find((saving) => String(saving.id) === id);
    if (item) openSavingsForm(item);
  } else if (action === 'delete-savings') {
    await removeItem('savings', id, 'target tabungan');
  }
}

document.querySelectorAll('.nav-item').forEach((button) => {
  button.addEventListener('click', () => setView(button.dataset.view));
});
document.querySelectorAll('[data-navigate]').forEach((button) => {
  button.addEventListener('click', () => setView(button.dataset.navigate));
});
document.getElementById('mobile-menu').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('mobile-open');
});
monthPicker.addEventListener('change', async () => {
  if (!monthPicker.value) return;
  state.month = monthPicker.value;
  try {
    await loadData();
  } catch (error) {
    showError(error);
  }
});
monthFilter.addEventListener('change', async () => {
  try {
    await loadData();
  } catch (error) {
    showError(error);
  }
});
document.getElementById('transaction-type-filter').addEventListener('change', async () => {
  try {
    await loadData();
  } catch (error) {
    showError(error);
  }
});
let searchTimer;
document.getElementById('transaction-search').addEventListener('input', () => {
  window.clearTimeout(searchTimer);
  searchTimer = window.setTimeout(async () => {
    try {
      await loadData();
    } catch (error) {
      showError(error);
    }
  }, 250);
});
document.getElementById('header-add').addEventListener('click', () => openTransactionForm());
document.getElementById('mobile-add').addEventListener('click', () => openTransactionForm());
document.getElementById('transactions-add').addEventListener('click', () => openTransactionForm());
document.getElementById('export-transactions').addEventListener('click', exportTransactionsCsv);
document.getElementById('categories-add').addEventListener('click', () => openCategoryForm());
document.getElementById('savings-add').addEventListener('click', () => openSavingsForm());
document.getElementById('modal-close').addEventListener('click', closeModal);
modalForm.addEventListener('submit', submitModal);
modalForm.addEventListener('click', (event) => {
  if (event.target.closest('#cancel-modal')) closeModal();
});
modalBackdrop.addEventListener('click', (event) => {
  if (event.target === modalBackdrop) closeModal();
});
document.addEventListener('click', (event) => {
  handleActionClick(event).catch(showError);
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && modalBackdrop.classList.contains('open')) closeModal();
});

loadData().catch((error) => {
  showError(error);
  document.getElementById('recent-transactions').innerHTML =
    '<div class="empty-state">Data belum dapat dimuat. Pastikan server dan koneksi database aktif, lalu muat ulang halaman.</div>';
});
