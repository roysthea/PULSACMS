<div class="rd-topbar-ref">
  <div class="rd-topbar-left">
    <button class="rd-topbar-btn mp-cart-btn" onclick="scrollToCheckout()" title="Keranjang / Checkout" type="button" aria-label="Keranjang / Checkout">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor"><path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1.003 1.003 0 0 0 20 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/></svg>
    </button>
    <button class="rd-topbar-btn" onclick="openModal('helpModal')" title="Cara Order" type="button" aria-label="Cara Order">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/></svg>
    </button>
  </div>

  <div class="mp-search-wrap">
    <svg class="mp-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
    <input type="text" id="topSearchInput" class="mp-search-input" placeholder="Cari pulsa, data, game..." oninput="handleTopSearch(this.value)"/>
  </div>

  <div class="rd-topbar-right">
    <button class="rd-topbar-btn" onclick="toggleThemeMode()" title="Mode Terang / Gelap" type="button" id="themeToggleBtn" aria-label="Mode Terang / Gelap">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
    </button>
    <?php if (isset($_SESSION['user_id'])): ?>
      <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
        <a class="rd-topbar-pill" href="<?= rpage_url('admin') ?>" title="Panel Admin" style="background:#f67938;color:#fff;">Admin</a>
      <?php endif; ?>
      <a class="rd-topbar-pill" href="<?= rpage_url('dashboard') ?>" title="Dashboard Member">
        <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
      </a>
      <a class="rd-topbar-btn" href="<?= rpage_url('logout') ?>" title="Keluar" aria-label="Keluar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      </a>
    <?php else: ?>
      <a class="rd-topbar-btn rd-guest-logo-btn" href="<?= rpage_url('login') ?>" title="Login / Daftar Member" aria-label="Login / Daftar Member">
        <svg class="rd-guest-img" width="36" height="26" viewBox="0 0 38 26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="RD">
          <rect x="1" y="1" width="36" height="24" rx="7" fill="#fff7ed" stroke="#f59e0b" stroke-width="1.8"/>
          <text x="19" y="17.5" text-anchor="middle" fill="#ea580c" font-family="system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif" font-size="12.5" font-weight="900" letter-spacing="0.6">RD</text>
        </svg>
      </a>
    <?php endif; ?>
  </div>
</div>
