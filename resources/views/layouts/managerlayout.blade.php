<!DOCTYPE html>
<html lang="en">

<head>
  <script>
    if (localStorage.getItem('theme') === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
    }
  </script>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ config('app.name') }} | Manager panel</title>
  <link rel="icon" type="image/png" sizes="35x35" href="{{ asset('image/relectric-r-logo.webp') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
  <!-- jQuery self-hosted (loaded synchronously so $ is available for all inline scripts) -->
  <script src="{{ asset('js/jquery.min.js') }}"></script>
  <!-- Vite CSS + JS -->
  @vite(['resources/css/app.css','resources/js/app.js'])
  <link rel="stylesheet" href="{{ asset('css/color-root.css') }}">
  <link rel="stylesheet" href="{{ asset('css/buttons.css') }}">
  <link rel="stylesheet" href="{{ asset('css/sidenavbar.css') }}">
  <link rel="stylesheet" href="{{ asset('css/crud.css') }}">
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
  <link rel="stylesheet" href="{{ asset('css/admin/adminstyle.css') }}">
  @stack('styles')
</head>

<body id="body">

  <div class="sidebar-overlay" id="overlay"></div>

  <aside class="sidebar">
    <div class="sidebar-brand">
      <img src="{{ asset('image/relectric-logo.png') }}" alt="Logo" class="sidebar-logo img-fluid"
        style="width: 170px; height: 60x;">
    </div>
    <ul class="nav-menu">

      <!-- Dashboard -->
      <li class="nav-item">
        <a href="{{ route('dashboards') }}" class="nav-link {{ isActive('dashboards') }}">
          <i class="fas fa-gauge-high"></i> Dashboard
        </a>
      </li>

      <!-- Customers -->
      <li class="nav-item {{ request()->routeIs('customers.*', 'manager.customers.*') ? 'open' : '' }}">
        <div class="nav-link has-dropdown {{ isActive(['customers.*', 'manager.customers.*']) }}">
          <i class="fas fa-handshake"></i>
          <span>Customer</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen(['customers.*', 'manager.customers.*']) }}">
          <li>
            <a href="{{ route('customers.create') }}" class="sub-link {{ isActive('customers.create') }}">
              <i class="fas fa-user-plus me-1"></i> Add Customer
            </a>
          </li>

          <li>
            <a href="{{ route('customers.index') }}" class="sub-link {{ isActive('customers.index') }}">
              <i class="fas fa-users-cog me-1"></i> All Customers
            </a>
          </li>

          <li>
            <a href="{{ route('manager.customers.ranking') }}" class="sub-link {{ isActive('manager.customers.ranking') }}">
              <i class="fas fa-trophy me-1 text-warning"></i> Customer Ranking
            </a>
          </li>
        </ul>
      </li>


      <!-- Stock -->
      <li class="nav-item {{ request()->routeIs('manager.stock.*', 'manager.stock-transfer.*') ? 'open' : '' }}">
        <div class="nav-link has-dropdown {{ isActive(['manager.stock.*', 'manager.stock-transfer.*']) }}">
          <i class="fas fa-boxes-stacked"></i>
          <span>Stock</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen(['manager.stock.*', 'manager.stock-transfer.*']) }}">
          <li>
            <a href="{{ route('manager.stock.index') }}" class="sub-link {{ isActive('manager.stock.index') }}">
              <i class="fas fa-layer-group me-1"></i> My Stock
            </a>
          </li>

          <li>
            <a href="{{ route('manager.stock.in.create') }}" class="sub-link {{ isActive('manager.stock.in.create') }}">
              <i class="fas fa-cart-plus me-1"></i> Stock-in
            </a>
          </li>

          <li>
            <a href="{{ route('manager.stock.in.requests.index') }}"
              class="sub-link {{ isActive('manager.stock.in.requests.index') }}">
              <i class="fas fa-clipboard-list me-1"></i> Stock-in History
            </a>
          </li>

          <li>
            <a href="{{ route('manager.stock-transfer.index') }}"
              class="sub-link {{ isActive('manager.stock-transfer.*') }}">
              <i class="fas fa-truck-moving me-1"></i> Stock Transfer
            </a>
          </li>

          <li>
            <a href="{{ route('manager.stock.cut.index') }}"
              class="sub-link {{ isActive('manager.stock.cut.*') }}">
              <i class="fas fa-scissors me-1"></i> Stock Return
            </a>
          </li>
        </ul>
      </li>


      <!-- Order -->
      <li class="nav-item {{ request()->routeIs('manager.order.*') ? 'open' : '' }}">
        <div class="nav-link has-dropdown {{ isActive('manager.order.*') }}">
          <i class="fa-solid fa-cart-shopping"></i>
          <span>Order</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen('manager.order.*') }}">
          <li>
            <a href="{{ route('manager.order.index') }}" class="sub-link {{ isActive('manager.order.index') }}">
              <i class="fas fa-list me-1"></i> My all orders
            </a>
          </li>

          <li>
            <a href="{{ route('manager.order.all.customers') }}"
              class="sub-link {{ isActive('manager.order.all.customers') }}">
              <i class="fas fa-users-viewfinder me-1"></i> Cust based orders
            </a>
          </li>

          <li>
            <a href="{{ route('manager.order.all.srs') }}" class="sub-link {{ isActive('manager.order.all.srs') }}">
              <i class="fas fa-user-tag me-1"></i> Sr based orders
            </a>
          </li>
        </ul>

      </li>

      <!-- Retail Sales -->
      <li class="nav-item {{ request()->routeIs('manager.retail.*') ? 'open' : '' }}">
        <div class="nav-link has-dropdown {{ isActive('manager.retail.*') }}">
          <i class="fas fa-store"></i>
          <span>Retail Sales</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen('manager.retail.*') }}">
          <li>
            <a href="{{ route('manager.retail.pos') }}" class="sub-link {{ isActive('manager.retail.pos') }}">
              <i class="fas fa-cash-register me-1"></i> POS
            </a>
          </li>
          <!-- <li>
            <a href="{{ route('manager.retail.create') }}" class="sub-link {{ isActive('manager.retail.create') }}">
              <i class="fas fa-plus-circle me-1"></i> Retail Terminal
            </a>
          </li> -->
          <li>
            <a href="{{ route('manager.retail.index') }}" class="sub-link {{ isActive('manager.retail.index') }}">
              <i class="fas fa-list-check me-1"></i> Retail Orders
            </a>
          </li>
        </ul>
      </li>

      

      <!-- customer ledger -->
      <li class="nav-item">
        <a href="{{ route('manager.payments.index') }}" class="nav-link {{ isActive('manager.payments.*') }}">
          <i class="fas fa-book-bookmark"></i> Customer Ledger
        </a>
      </li>

      <!-- supplier ledger -->
      <li class="nav-item">
        <a href="{{ route('manager.supplier-transactions.index') }}" class="nav-link {{ isActive('manager.supplier-transactions.*') }}">
          <i class="fas fa-book-bookmark"></i> Supplier Ledger
        </a>
      </li>

      <!-- Order Return -->
      <li class="nav-item {{ request()->routeIs('manager.return.*') ? 'open' : '' }}">
        <div class="nav-link has-dropdown {{ isActive('manager.return.*') }}">
          <i class="fas fa-undo"></i>
          <span>Order Return</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen('manager.return.*') }}">
          <li>
            <a href="{{ route('manager.return.create') }}" class="sub-link {{ isActive('manager.return.create') }}">
              <i class="fas fa-plus me-1"></i> Create Return
            </a>
          </li>

          <li>
            <a href="{{ route('manager.return.index') }}" class="sub-link {{ isActive('manager.return.index') }}">
              <i class="fas fa-list me-1"></i> Manage Returns
            </a>
          </li>
        </ul>
      </li>

      


      <!-- Cash -->
      <li class="nav-item">
        <a href="{{ route('manager.cash.index') }}" class="nav-link {{ isActive('manager.cash.*') }}">
          <i class="fas fa-sack-dollar"></i> Cash
        </a>
      </li>

      <!-- Cash Transfer -->
      <li class="nav-item">
        <a href="{{ route('manager.cash-transfers.index') }}" class="nav-link {{ isActive('manager.cash-transfers.*') }}">
          <i class="fas fa-money-bill-transfer"></i> Cash Transfer
        </a>
      </li>

      <!-- Expense Management -->
      <li class="nav-item {{ request()->routeIs('manager.costs.*') ? 'open' : '' }}">
        <div class="nav-link has-dropdown {{ isActive('manager.costs.*') }}">
          <i class="fas fa-wallet"></i>
          <span>Expense</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen('manager.costs.*') }}">
          <li>
            <a href="{{ route('manager.costs.create') }}" class="sub-link {{ isActive('manager.costs.create') }}">
              <i class="fas fa-plus-circle me-1"></i> Record Cost
            </a>
          </li>
          <li>
            <a href="{{ route('manager.costs.index') }}" class="sub-link {{ isActive('manager.costs.index') }}">
              <i class="fas fa-list me-1"></i> Expense History
            </a>
          </li>
        </ul>
      </li>

      <!-- Users -->
      <li
        class="nav-item {{ request()->routeIs('manager.users.*', 'manager.index.srs', 'manager.index.customers') ? 'open' : '' }}">
        <div
          class="nav-link has-dropdown {{ isActive(['manager.users.*','manager.index.srs','manager.index.customers']) }}">
          <i class="fas fa-users"></i>
          <span>User Accounts</span>
          <i class="fas fa-chevron-down arrow"></i>
        </div>

        <ul class="sub-menu" style="{{ isOpen(['manager.users.*','manager.index.srs','manager.index.customers']) }}">
          <li>
            <a href="{{ route('manager.users.create') }}" class="sub-link {{ isActive('manager.users.create') }}">
              <i class="fas fa-user-plus me-1"></i> Create Account
            </a>
          </li>

          <li>
            <a href="{{ route('manager.index.customers') }}" class="sub-link {{ isActive('manager.index.customers') }}">
              <i class="fas fa-user-gear me-1"></i> All Cust. Accounts
            </a>
          </li>
        </ul>
      </li>

      <!-- Employees -->
       <li class="nav-item">
        <a href="{{ route('manager.employees.index') }}" class="nav-link {{ isActive('manager.employees.*') }}">
          <i class="fas fa-user-tie"></i> Employees
        </a>
      </li>


      

      


      <!-- Product Barcode -->
       <li class="nav-item">
        <a href="{{ route('manager.products.barcode') }}" class="nav-link {{ isActive('manager.products.barcode') }}">
          <i class="fas fa-barcode"></i> Barcode Print
        </a>
      </li>

    </ul>
  </aside>


  <header class="custom-navbar">

    <div class="nav-left">

      <div class="menu-toggle" id="toggleBtn">
        <i style="color:var(--primary);" class="fa-solid fa-bars"></i>
      </div>

      <!-- <div class="search-box" style="position: relative;">
        <input type="text" id="mainSearch" placeholder="Search articles or categories..." autocomplete="off">
        <div id="search-results" class="search-suggestions-box"></div>
      </div> -->

    </div>


    <div class="nav-right">
    <a href="{{ route('manager.retail.pos') }}" style="border: none; background: none; color: var(--accent);"  title="pos">
        <i class="fas fa-cash-register me-1"></i>
      </a>

    <!-- Calculator Toggle -->
      <button class="theme-toggle" onclick="toggleCalculator(event)" title="Calculator">
        <i class="fa-solid fa-calculator"></i>
      </button>

  
      <!-- Notifications -->
      <div class="notification-wrapper">
        <div class="notification-icon" id="notifBtn" onclick="toggleNotifDropdown(event)">
          <i class="fas fa-bell"></i>

          @if(auth()->user()->unreadNotifications->count() > 0)
          <span class="notif-count">
            {{ auth()->user()->unreadNotifications->count() }}
          </span>
          @endif
        </div>

        <div class="notification-dropdown" id="notifDropdown">
          <div class="notif-header">Notifications</div>
          <div class="notif-body">
            @forelse(auth()->user()->unreadNotifications as $note)
            <a href="{{ route('notifications.markAndRedirect', $note->id) }}" class="notif-item unread" data-id="{{ $note->id }}">
              <div class="notif-title">
                {{ $note->data['title'] }}
              </div>
              <div class="notif-msg">
                @if(is_array($note->data['message']))
                {{ $note->data['message']['text'] }}
                <span class="text-primary fw-bold">
                  {{ $note->data['message']['from'] }}
                </span>
                @else
                {{ $note->data['message'] }}
                @endif
              </div>
              <div class="notif-time" data-timestamp="{{ $note->created_at->toIso8601String() }}">
                <i class="fa-regular fa-clock"></i> {{ $note->created_at->diffForHumans() }}
              </div>
            </a>
            @empty
            <div class="no-notif">
              <i class="fa-solid fa-bell-slash"></i>
              <p>No new notifications</p>
            </div>
            @endforelse
          </div>
          <div class="notif-footer" style="padding: 8px 12px; text-align: center; border-top: 1px solid var(--border-color, #e2e8f0); background: var(--section-bg, #fff);">
            <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="deleteAllNotifications(event)" style="font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 6px; border-radius: 6px; padding: 4px 12px;">
              <i class="fa-solid fa-trash-can"></i> Clear All Notifications
            </button>
          </div>
        </div>
      </div>


      

      <button class="theme-toggle" onclick="toggleTheme()">
        <i class="fa-solid fa-moon"></i>
      </button>

      <div class="profile-wrapper" id="profileBtn">

        <div class="profile-info" style="display:flex;align-items:center;cursor:pointer;gap:5px;">


          <div
            style="width:40px;height:40px;min-width:40px;overflow:hidden;border-radius:50%;border:2px solid var(--primary);background:#2A3038;display:flex;align-items:center;justify-content:center;">

            <img
              src="{{ auth()->user()->profile_photo_path ? (str_starts_with(auth()->user()->profile_photo_path, 'uploads/') ? asset(auth()->user()->profile_photo_path) : asset('uploads/' . auth()->user()->profile_photo_path)) : 'https://ui-avatars.com/api/?name='.urlencode(auth()->user()->username).'&background=3131ff&color=fff' }}"
              alt="profile" style="width:100%;height:100%;object-fit:cover;display:block;">

          </div>

          <span class="profile-name" style="font-weight:600;color:var(--primary);white-space:nowrap;margin-left:2px;">

            {{ auth()->check() ? auth()->user()->username : 'Guest' }}

          </span>

          <i class="mdi mdi-menu-down" style="color:var(--primary);"></i>

        </div>


        <div class="dropdown-box" id="profileDropdown">
          <ul>
            <li><a class="dropdown-link" href="{{ route('dashboards') }}">Dashboard</a></li>
            <li><a class="dropdown-link" href="{{ route('profile.index') }}">Profile</a></li>
            <li><a class="dropdown-link" href="{{ route('settings') }}">settings</a></li>
            <li class="dropdown-link">
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item text-danger">Logout</button>
              </form>
            </li>
          </ul>
        </div>

      </div>
    </div>

  </header>


  <main class="main-content">
    @yield('content')
  </main>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  @if(session('success'))
  <script>
    Swal.fire({
      html: `
        <div class="success-wrapper">
            <div class="success-circle">
                <div class="checkmark"></div>
            </div>
            <h2 class="success-title">Success</h2>
            <p class="success-text">{{ session('success') }}</p>
        </div>
    `,
      showConfirmButton: false,
      timer: 2200,
      background: 'transparent',
      backdrop: 'rgba(0,0,0,0.3)',
      customClass: {
        popup: 'success-popup'
      }
    });
  </script>
  @endif

  @if(session('error'))
  <script>
    Swal.fire({
      html: `
        <div class="error-wrapper">
            <div class="error-circle">
                <div class="cross-mark">✕</div>
            </div>
            <h2 class="error-title">Error</h2>
            <p class="error-text">{{ session('error') }}</p>
        </div>
    `,
      showConfirmButton: false,
      timer: 2600,
      background: 'transparent',
      backdrop: 'rgba(0,0,0,0.35)',
      customClass: {
        popup: 'error-popup'
      }
    });
  </script>
  @endif

  <script>
    (function(window, document) {
      "use strict";

      const body = document.getElementById('body');
      const toggleBtn = document.getElementById('toggleBtn');
      const overlay = document.getElementById('overlay');
      const profileBtn = document.getElementById('profileBtn');
      const profileDropdown = document.getElementById('profileDropdown');

      if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          if (window.innerWidth > 991) body.classList.toggle('sidebar-hidden');
          else body.classList.toggle('sidebar-open');
        });
      }

      if (overlay) {
        overlay.addEventListener('click', () => body.classList.remove('sidebar-open'));
      }

      if (profileBtn) {
        profileBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          profileDropdown.classList.toggle('active');
        });
      }

      window.addEventListener('click', () => {
        if (profileDropdown) profileDropdown.classList.remove('active');
      });

      document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
          document.querySelectorAll('.nav-link').forEach(item => item.classList.remove('active-nav'));
          this.classList.add('active-nav');
          if (this.classList.contains('has-dropdown')) {
            this.parentElement.classList.toggle('open');
          }
        });
      });


      window.toggleTheme = function() {
        const html = document.documentElement;
        const isDark = html.getAttribute("data-theme") === "dark";

        if (isDark) {
          html.removeAttribute("data-theme");
          localStorage.setItem('theme', 'light');
        } else {
          html.setAttribute("data-theme", "dark");
          localStorage.setItem('theme', 'dark');
        }
        console.log("Theme switched!");
      };

      const savedTheme = localStorage.getItem('theme');
      if (savedTheme === 'dark') {
        document.documentElement.setAttribute("data-theme", "dark");
      }

    })(window, document);
  </script>

  <script>
    window.userId = {{ auth()->id() ?? 'null' }};

    function toggleNotifDropdown(event) {
      if (event) event.stopPropagation();
      const dropdown = document.getElementById('notifDropdown');
      dropdown.classList.toggle('show');
    }

    document.addEventListener('click', function(e) {
      const dropdown = document.getElementById('notifDropdown');
      const button = document.getElementById('notifBtn');
      if (dropdown && !dropdown.contains(e.target) && !button.contains(e.target)) {
        dropdown.classList.remove('show');
      }
    });

    function timeSince(date) {
      const seconds = Math.floor((new Date() - date) / 1000);
      let interval = seconds / 31536000;
      if (interval > 1) return Math.floor(interval) + " years ago";
      interval = seconds / 2592000;
      if (interval > 1) return Math.floor(interval) + " months ago";
      interval = seconds / 86400;
      if (interval > 1) return Math.floor(interval) + " days ago";
      interval = seconds / 3600;
      if (interval > 1) return Math.floor(interval) + " hours ago";
      interval = seconds / 60;
      if (interval > 1) return Math.floor(interval) + " minutes ago";
      return "Just now";
    }

    function updateNotifTimes() {
      document.querySelectorAll('.notif-time').forEach(el => {
        const timestamp = el.getAttribute('data-timestamp');
        if (timestamp) {
          el.innerText = timeSince(new Date(timestamp));
        }
      });
    }
    setInterval(updateNotifTimes, 60000);

    // Real-time notification listener — Database + AJAX Polling (every 30 seconds)
    const displayedNotifIds = new Set();
    document.querySelectorAll('#notifDropdown .notif-item').forEach(el => {
      const id = el.getAttribute('data-id');
      if (id) displayedNotifIds.add(id);
    });

    function pollNotifications() {
      if (!window.userId) return;
      fetch('/notifications/poll', {
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      })
      .then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
      })
      .then(notifications => {
        const dropdown = document.getElementById('notifDropdown');
        const countBadge = document.querySelector('.notif-count');
        const iconWrapper = document.querySelector('.notification-icon');
        if (!dropdown) return;
        const notifBody = dropdown.querySelector('.notif-body');
        if (!notifBody) return;

        const serverIds = new Set(notifications.map(n => n.id));

        // 1. Remove notifications marked read/deleted in other tabs
        notifBody.querySelectorAll('.notif-item').forEach(el => {
          const id = el.getAttribute('data-id');
          if (id && !serverIds.has(id)) {
            el.remove();
            displayedNotifIds.delete(id);
          }
        });

        // 2. Add new notifications and trigger toast (prepend newest first)
        for (let i = notifications.length - 1; i >= 0; i--) {
          const notification = notifications[i];
          if (!displayedNotifIds.has(notification.id)) {
            displayedNotifIds.add(notification.id);
            const noNotif = dropdown.querySelector('.no-notif');
            if (noNotif) noNotif.remove();

            const newNotifHtml = `
              <a href="${notification.url}" class="notif-item unread animate__animated animate__fadeInDown" data-id="${notification.id}">
                <div class="notif-title">${notification.title}</div>
                <div class="notif-msg">${notification.message_html}</div>
                <div class="notif-time" data-timestamp="${notification.created_at}">
                  <i class="fa-regular fa-clock"></i> Just now
                </div>
              </a>
            `;
            notifBody.insertAdjacentHTML('afterbegin', newNotifHtml);

            if (typeof Swal !== 'undefined') {
              Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: notification.title || 'New Notification',
                showConfirmButton: false,
                timer: 3000
              });
            }
          }
        }

        // 3. Update Badge Count
        const count = notifications.length;
        if (count > 0) {
          if (countBadge) {
            countBadge.innerText = count;
          } else if (iconWrapper) {
            const badge = document.createElement('span');
            badge.className = 'notif-count';
            badge.innerText = count;
            iconWrapper.appendChild(badge);
          }
        } else {
          if (countBadge) countBadge.remove();
          if (!notifBody.querySelector('.notif-item') && !dropdown.querySelector('.no-notif')) {
            notifBody.innerHTML = `
              <div class="no-notif">
                <i class="fa-solid fa-bell-slash"></i>
                <p>No new notifications</p>
              </div>
            `;
          }
        }
      })
      .catch(err => console.error('Error polling notifications:', err));
    }

    // Run immediately and poll every 30 seconds
    if (window.userId) {
      pollNotifications();
      setInterval(pollNotifications, 30000);
    }

    function deleteAllNotifications(event) {
      if (event) event.stopPropagation();

      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Delete All Notifications?',
          text: 'Are you sure you want to delete all your notifications?',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#dc2626',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Yes, Delete All',
          cancelButtonText: 'Cancel'
        }).then((result) => {
          if (result.isConfirmed) {
            performDeleteAllNotifs();
          }
        });
      } else if (confirm('Are you sure you want to delete all notifications?')) {
        performDeleteAllNotifs();
      }
    }

    function performDeleteAllNotifs() {
      fetch("{{ route('notifications.clearAll') }}", {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const countBadge = document.querySelector('.notif-count');
          if (countBadge) countBadge.remove();

          const notifBody = document.querySelector('.notif-body');
          if (notifBody) {
            notifBody.innerHTML = `
              <div class="no-notif">
                <i class="fa-solid fa-bell-slash"></i>
                <p>No new notifications</p>
              </div>
            `;
          }
          if (typeof displayedNotifIds !== 'undefined') {
            displayedNotifIds.clear();
          }

          if (typeof Swal !== 'undefined') {
            Swal.fire({
              toast: true,
              position: 'top-end',
              icon: 'success',
              title: 'All notifications deleted',
              showConfirmButton: false,
              timer: 2500
            });
          }
        }
      })
      .catch(err => console.error('Error clearing notifications:', err));
    }
  </script>
  <x-calculator />
  @stack('scripts')
</body>

</html>