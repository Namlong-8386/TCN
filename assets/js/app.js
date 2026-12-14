(function () {
  'use strict';

  window.TCN = {
    user: null,

    formatMoney: function (n) {
      return Number(n || 0).toLocaleString('vi-VN') + ' đ';
    },

    formatDate: function (iso) {
      if (!iso) return '—';
      try {
        return new Date(iso).toLocaleString('vi-VN');
      } catch (e) {
        return iso;
      }
    },

    toast: function (msg, type) {
      var el = document.getElementById('tcn-toast');
      if (!el) {
        el = document.createElement('div');
        el.id = 'tcn-toast';
        el.className = 'toast';
        document.body.appendChild(el);
      }
      el.textContent = msg;
      el.className = 'toast show ' + (type || '');
      clearTimeout(el._tm);
      el._tm = setTimeout(function () {
        el.classList.remove('show');
      }, 3000);
    },

    api: async function (url, options) {
      var opts = Object.assign(
        {
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
        },
        options || {}
      );
      var res = await fetch(url, opts);
      var data = {};
      try {
        data = await res.json();
      } catch (e) {
        data = { ok: false, message: 'Lỗi phản hồi máy chủ.' };
      }
      if (res.status === 401 && !opts.skipAuthRedirect) {
        window.location.href = 'index.html';
        throw new Error('Unauthorized');
      }
      if (!res.ok || data.ok === false) {
        var err = new Error(data.message || 'Có lỗi xảy ra.');
        err.data = data;
        err.status = res.status;
        throw err;
      }
      return data;
    },

    copyText: function (text) {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(
          function () {
            window.TCN.toast('Đã sao chép: ' + text, 'ok');
          },
          function () {
            window.TCN.toast('Không thể tự động sao chép.', 'err');
          }
        );
      } else {
        window.TCN.toast('Trình duyệt không hỗ trợ sao chép nhanh.', 'err');
      }
    },

    renderNavbar: function (activePage) {
      var header = document.getElementById('app-navbar');
      if (!header) return;
      var u = this.user || {};
      var navItems = [
        {
          key: 'home',
          href: 'home.html',
          label: 'Trang chủ',
          icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>'
        },
        {
          key: 'packages',
          href: 'packages.html',
          label: 'Mua gói',
          icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 2 7l10 5 10-5-10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/></svg>'
        },
        {
          key: 'deposit',
          href: 'deposit.html',
          label: 'Nạp tiền',
          icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>'
        },
        {
          key: 'history',
          href: 'history.html',
          label: 'Lịch sử',
          icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>'
        },
        {
          key: 'account',
          href: 'account.html',
          label: 'Tài khoản',
          icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-3.5 4.5-5 8-5s6.5 1.5 8 5"/></svg>'
        },
      ];

      header.innerHTML =
        '<div class="topbar-inner">' +
        '  <a href="home.html" class="brand-link">' +
        '    <img src="assets/img/tcn-logo.png" alt="TCN Logo">' +
        '    <span>TOOL CÔNG NGHỆ</span>' +
        '  </a>' +
        '  <div class="user-bar">' +
        '    <a href="deposit.html" class="balance-chip" title="Nạp thêm tiền">' +
        '      <span>' + this.formatMoney(u.balance) + '</span>' +
        '      <span class="plus">+</span>' +
        '    </a>' +
        '    <button type="button" class="btn-menu" id="btn-menu" aria-label="Mở menu">' +
        '      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>' +
        '    </button>' +
        '  </div>' +
        '</div>';

      var dock = document.getElementById('app-dock');
      if (!dock) {
        dock = document.createElement('nav');
        dock.id = 'app-dock';
        dock.className = 'app-dock';
        document.body.appendChild(dock);
      }

      dock.innerHTML = navItems
        .map(function (item) {
          var cls = 'dock-link' + (item.key === activePage ? ' active' : '');
          return (
            '<a class="' + cls + '" href="' + item.href + '">' +
            '  <span class="dock-ic">' + item.icon + '</span>' +
            '  <span class="dock-lb">' + item.label + '</span>' +
            '</a>'
          );
        })
        .join('');

      var drawer = document.getElementById('app-drawer-wrap');
      if (!drawer) {
        drawer = document.createElement('div');
        drawer.id = 'app-drawer-wrap';
        drawer.className = 'drawer-wrap';
        document.body.appendChild(drawer);
      }

      var hasPkg = u.package_expires_at && new Date(u.package_expires_at).getTime() > Date.now();
      var pkgText = hasPkg ? u.package_name : 'Chưa kích hoạt';
      var initial = ((u.name || 'T').trim().charAt(0) || 'T').toUpperCase();

      var drawerLinks = navItems
        .map(function (item) {
          var cls = 'drawer-link' + (item.key === activePage ? ' active' : '');
          return (
            '<a class="' + cls + '" href="' + item.href + '">' +
            '  <span class="dock-ic">' + item.icon + '</span>' +
            '  <span>' + item.label + '</span>' +
            '</a>'
          );
        })
        .join('');

      drawer.innerHTML =
        '<div class="drawer-backdrop" id="drawer-backdrop"></div>' +
        '<aside class="drawer-panel" aria-label="Menu tài khoản">' +
        '  <div class="drawer-head">' +
        '    <a href="home.html" class="brand-link">' +
        '      <img src="assets/img/tcn-logo.png" alt="TCN Logo">' +
        '      <span>TOOL CÔNG NGHỆ</span>' +
        '    </a>' +
        '    <button type="button" class="drawer-close" id="drawer-close" aria-label="Đóng">✕</button>' +
        '  </div>' +
        '  <div class="drawer-user">' +
        '    <div class="drawer-uhead">' +
        '      <div class="drawer-avatar">' + initial + '</div>' +
        '      <div class="drawer-uinfo">' +
        '        <div class="drawer-uname">' + (u.name || 'Thành viên') + '</div>' +
        '        <div class="drawer-umeta">ID: <strong>' + (u.id || '—') + '</strong></div>' +
        '      </div>' +
        '    </div>' +
        '    <div class="drawer-ustats">' +
        '      <div class="drawer-stat-row"><span>Số dư</span><strong style="color:var(--ok)">' + this.formatMoney(u.balance) + '</strong></div>' +
        '      <div class="drawer-stat-row"><span>Gói hiện tại</span><strong>' + pkgText + '</strong></div>' +
        '    </div>' +
        '  </div>' +
        '  <nav class="drawer-nav">' + drawerLinks + '</nav>' +
        '  <div class="drawer-foot">' +
        '    <button type="button" class="btn-drawer-logout" id="btn-logout">Đăng xuất</button>' +
        '  </div>' +
        '</aside>';

      document.body.classList.add('has-dock');

      function openDrawer() {
        drawer.classList.add('open');
      }
      function closeDrawer() {
        drawer.classList.remove('open');
      }

      var menuBtn = document.getElementById('btn-menu');
      var closeBtn = document.getElementById('drawer-close');
      var backdrop = document.getElementById('drawer-backdrop');
      if (menuBtn) menuBtn.addEventListener('click', openDrawer);
      if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
      if (backdrop) backdrop.addEventListener('click', closeDrawer);

      var btn = document.getElementById('btn-logout');
      if (btn) {
        btn.addEventListener('click', async function () {
          try {
            await window.TCN.api('api/auth/logout.php', { method: 'POST', skipAuthRedirect: true });
          } catch (e) {}
          window.location.href = 'index.html';
        });
      }
    },

    initPage: async function (activePage) {
      var res = await this.api('api/auth/me.php', { method: 'GET' });
      this.user = res.user;
      this.renderNavbar(activePage);
      return this.user;
    },
  };
})();
