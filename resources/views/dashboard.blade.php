<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <meta name="description" content="Dashboard sederhana untuk mengelola transaksi dan target tabungan pribadi.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Fauna Express — Dashboard Keuangan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/finance-dashboard.css', 'resources/js/finance-dashboard.js'])
  </head>
  <body>
    <div class="app-shell">
      <aside class="sidebar" id="sidebar">
        <a class="brand" href="/" aria-label="Fauna Express beranda">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5A2.5 2.5 0 0 1 6.5 6H20v12H6.5A2.5 2.5 0 0 1 4 15.5v-7Z" stroke="currentColor" stroke-width="1.8"/><path d="M4 9h12.5a2 2 0 0 1 0 4H15" stroke="currentColor" stroke-width="1.8"/><circle cx="16.5" cy="11" r=".8" fill="currentColor"/></svg>
          </span>
          <span>Uang<span class="brand-light">Ruang</span></span>
        </a>

        <p class="nav-label">MENU</p>
        <nav class="main-nav" aria-label="Navigasi utama">
          <button class="nav-item active" data-view="dashboard" type="button">
            <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="3.5" width="7" height="7" rx="1.7"/><rect x="13.5" y="3.5" width="7" height="4" rx="1.7"/><rect x="13.5" y="10.5" width="7" height="10" rx="1.7"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.7"/></svg></span>
            <span>Dashboard</span>
          </button>
          <button class="nav-item" data-view="transactions" type="button">
            <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M7 7h13m0 0-3-3m3 3-3 3M17 17H4m0 0 3 3m-3-3 3-3" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            <span>Transaksi</span>
          </button>
          <button class="nav-item" data-view="categories" type="button">
            <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H11l9 9-7 7-9-9V5.5Z"/><circle cx="7.5" cy="7.5" r="1"/></svg></span>
            <span>Kategori</span>
          </button>
          <button class="nav-item" data-view="savings" type="button">
            <span class="nav-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5A2.5 2.5 0 0 1 6.5 6H20v12H6.5A2.5 2.5 0 0 1 4 15.5v-7Z"/><path d="M4 9h12.5a2 2 0 0 1 0 4H15M8 3v3m8-3v3" stroke-linecap="round"/></svg></span>
            <span>Target tabungan</span>
          </button>
        </nav>

        <div class="sidebar-bottom">
          <div class="sidebar-tip">
            <span class="tip-sparkle">✦</span>
            <p class="tip-title">Sedikit demi sedikit</p>
            <p class="tip-copy">Kebiasaan kecil hari ini membangun masa depan finansialmu.</p>
          </div>
          <div class="profile">
            <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
            <div><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->email }}</span></div>
            <span class="profile-dot" aria-label="Aktif"></span>
          </div>
          <form class="logout-form" action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="logout-button" type="submit">Keluar</button>
          </form>
        </div>
      </aside>

      <main class="main-content">
        <header class="topbar">
          <button class="mobile-menu" id="mobile-menu" type="button" aria-label="Buka navigasi">
            <svg viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          </button>
          <div class="breadcrumb"><span>RuangUang</span><span class="breadcrumb-slash">/</span><strong id="breadcrumb-current">Dashboard</strong></div>
          <div class="topbar-actions">
            <label class="month-picker" id="month-picker-wrap">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17" stroke-linecap="round"/></svg>
              <input id="month-picker" type="month" aria-label="Pilih bulan laporan">
            </label>
            <button class="button button-primary top-add" id="header-add" type="button">
              <span class="button-plus">+</span><span>Tambah transaksi</span>
            </button>
          </div>
        </header>

        <div class="page-wrap">
          <section class="page-section active" id="view-dashboard">
            <div class="page-heading">
              <div>
                <p class="eyebrow" id="today-label">RINGKASAN KEUANGAN</p>
                <h1>Selamat datang 👋</h1>
                <p class="page-subtitle">Ini ringkasan kondisi keuanganmu.</p>
              </div>
              <button class="button button-primary mobile-add" id="mobile-add" type="button"><span class="button-plus">+</span> Catat transaksi</button>
            </div>

            <div class="stats-grid">
              <article class="stat-card balance-card">
                <div class="stat-top"><span class="stat-icon balance-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5A2.5 2.5 0 0 1 6.5 6H20v12H6.5A2.5 2.5 0 0 1 4 15.5v-7Z"/><path d="M4 9h12.5a2 2 0 0 1 0 4H15"/><circle cx="16.5" cy="11" r=".7" fill="currentColor"/></svg></span><span class="stat-tag">Total saldo</span></div>
                <p class="stat-value" id="balance-value">—</p>
                <p class="stat-foot"><span class="foot-dot indigo-dot"></span> Akumulasi seluruh transaksi</p>
              </article>
              <article class="stat-card">
                <div class="stat-top"><span class="stat-icon income-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M12 19V5m0 0L6.5 10.5M12 5l5.5 5.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-tag">Pemasukan bulan ini</span></div>
                <p class="stat-value" id="income-value">—</p>
                <p class="stat-foot"><span class="foot-dot green-dot"></span> Total uang yang masuk</p>
              </article>
              <article class="stat-card">
                <div class="stat-top"><span class="stat-icon expense-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M12 5v14m0 0 5.5-5.5M12 19l-5.5-5.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-tag">Pengeluaran bulan ini</span></div>
                <p class="stat-value" id="expense-value">—</p>
                <p class="stat-foot"><span class="foot-dot red-dot"></span> Total uang yang keluar</p>
              </article>
              <article class="stat-card">
                <div class="stat-top"><span class="stat-icon savings-icon"><svg viewBox="0 0 24 24" fill="none"><path d="M4 16.5 9 11l3.5 3.5L20 7" stroke-linecap="round" stroke-linejoin="round"/><path d="M14.5 7H20v5.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="stat-tag">Tabungan terkumpul</span></div>
                <p class="stat-value" id="savings-value">—</p>
                <p class="stat-foot" id="savings-foot"><span class="foot-dot purple-dot"></span> Dari seluruh target tabungan</p>
              </article>
            </div>

            <div class="charts-grid">
              <article class="panel chart-panel">
                <div class="panel-heading">
                  <div><h2>Arus kas</h2><p class="panel-subtitle">Pemasukan dan pengeluaran 6 bulan terakhir</p></div>
                  <span class="chart-legend"><i class="legend-income"></i>Pemasukan <i class="legend-expense"></i>Pengeluaran</span>
                </div>
                <div class="chart-area"><canvas id="trend-chart" aria-label="Grafik arus kas"></canvas></div>
              </article>
              <article class="panel chart-panel category-panel">
                <div class="panel-heading">
                  <div><h2>Pengeluaran</h2><p class="panel-subtitle">Berdasarkan kategori bulan ini</p></div>
                  <button class="icon-button" data-navigate="categories" type="button" aria-label="Lihat kategori">
                    <svg viewBox="0 0 24 24" fill="none"><path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </button>
                </div>
                <div class="donut-wrap"><canvas id="category-chart" aria-label="Grafik kategori pengeluaran"></canvas><div class="donut-center"><span>Total keluar</span><strong id="donut-total">—</strong></div></div>
                <div id="category-legend" class="category-legend"></div>
              </article>
            </div>

            <article class="panel recent-panel">
              <div class="panel-heading">
                <div><h2>Transaksi terbaru</h2><p class="panel-subtitle">Aktivitas keuangan terakhir</p></div>
                <button class="text-button" data-navigate="transactions" type="button">Lihat semua <span>→</span></button>
              </div>
              <div id="recent-transactions" class="recent-list"></div>
            </article>
          </section>

          <section class="page-section" id="view-transactions">
            <div class="page-heading">
              <div><p class="eyebrow">CATATAN KEUANGAN</p><h1>Transaksi</h1><p class="page-subtitle">Kelola semua pemasukan dan pengeluaranmu.</p></div>
              <button class="button button-primary" id="transactions-add" type="button"><span class="button-plus">+</span> Transaksi baru</button>
            </div>
            <article class="panel table-panel">
              <div class="table-toolbar">
                <label class="search-box"><svg viewBox="0 0 24 24" fill="none"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4" stroke-linecap="round"/></svg><input id="transaction-search" type="search" placeholder="Cari transaksi..." aria-label="Cari transaksi"></label>
                <div class="filter-group">
                  <select id="transaction-type-filter" aria-label="Filter jenis transaksi"><option value="">Semua jenis</option><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select>
                  <input id="transaction-month-filter" type="month" aria-label="Filter bulan transaksi">
                  <button class="button button-secondary export-button" id="export-transactions" type="button">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 4v10m0 0 4-4m-4 4-4-4M5 17v2h14v-2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Ekspor CSV</span>
                  </button>
                </div>
              </div>
              <div class="table-scroll">
                <table>
                  <thead><tr><th>TRANSAKSI</th><th>KATEGORI</th><th>TANGGAL</th><th>JUMLAH</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                  <tbody id="transactions-body"></tbody>
                </table>
              </div>
              <div class="table-footer" id="transactions-count"></div>
            </article>
          </section>

          <section class="page-section" id="view-categories">
            <div class="page-heading">
              <div><p class="eyebrow">ATUR PENCATATANMU</p><h1>Kategori</h1><p class="page-subtitle">Kelompokkan transaksi dan atur anggaran bulanan supaya lebih mudah dipahami.</p></div>
              <button class="button button-primary" id="categories-add" type="button"><span class="button-plus">+</span> Kategori baru</button>
            </div>
            <div class="category-groups">
              <article class="panel category-group"><div class="group-heading"><div><span class="group-mark income-mark">↗</span><div><h2>Pemasukan</h2><p class="panel-subtitle">Sumber uang yang kamu terima</p></div></div><span class="count-pill income-pill" id="income-category-count">0 kategori</span></div><div class="category-cards" id="income-categories"></div></article>
              <article class="panel category-group"><div class="group-heading"><div><span class="group-mark expense-mark">↘</span><div><h2>Pengeluaran</h2><p class="panel-subtitle">Ke mana uangmu digunakan</p></div></div><span class="count-pill expense-pill" id="expense-category-count">0 kategori</span></div><div class="category-cards" id="expense-categories"></div></article>
            </div>
          </section>

          <section class="page-section" id="view-savings">
            <div class="page-heading">
              <div><p class="eyebrow">RANCANG MASA DEPAN</p><h1>Target tabungan</h1><p class="page-subtitle">Setiap langkah kecil membawamu lebih dekat ke tujuan.</p></div>
              <button class="button button-primary" id="savings-add" type="button"><span class="button-plus">+</span> Target baru</button>
            </div>
            <article class="savings-overview">
              <div><span class="overview-label">TOTAL TERKUMPUL</span><strong id="savings-total-saved">—</strong><span id="savings-total-target">Dari target —</span></div>
              <div class="overview-art" aria-hidden="true"><span>✦</span><span>◌</span><span>✧</span></div>
            </article>
            <div class="savings-grid" id="savings-list"></div>
          </section>
        </div>
      </main>
    </div>

    <div class="modal-backdrop" id="modal-backdrop" aria-hidden="true">
      <section class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-heading"><div><p class="eyebrow" id="modal-eyebrow">RUANGUANG</p><h2 id="modal-title">Formulir</h2></div><button class="icon-button modal-close" id="modal-close" type="button" aria-label="Tutup formulir"><svg viewBox="0 0 24 24" fill="none"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg></button></div>
        <form id="modal-form"></form>
      </section>
    </div>
    <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
  </body>
</html>
