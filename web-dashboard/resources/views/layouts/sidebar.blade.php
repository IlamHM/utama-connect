<aside class="sidebar p-3">
  <div>
    <!-- User Info -->
    <div class="d-flex align-items-center mb-4 px-2">
      <div class="user-initials me-3">IH</div>
      <div>
        <h6 class="mb-0 fw-semibold text-dark">{{ Auth::user()->name ?? 'Guest' }}</h6>
        <small class="text-muted">Administrator</small>
      </div>
    </div>

    <!-- Navigation -->
    <nav class="nav flex-column">
      <a href="{{ route('home') }}" class="nav-link d-flex align-items-center {{ Route::currentRouteName() == 'home' ? 'active' : '' }}">
        <span class="material-icons me-2">dashboard</span>
        Dashboard
      </a>

      <a href="{{ route('forum.index') }}" class="nav-link d-flex align-items-center {{ Route::currentRouteName() == 'forum.index' ? 'active' : '' }}">
        <span class="material-icons me-2">forum</span>
        Forums
      </a>

      <a href="{{ route('feeds.index') }}" class="nav-link d-flex align-items-center mt-2 {{ Route::currentRouteName() == 'feeds.index' ? 'active' : '' }}">
        <span class="material-icons me-2">rss_feed</span>
        Feeds
      </a>

      @role('Admin')
      <a href="{{ route('moderation.index') }}" class="nav-link d-flex align-items-center mt-2 {{ str_starts_with(Route::currentRouteName() ?? '', 'moderation.') ? 'active' : '' }}">
        <span class="material-icons me-2">gavel</span>
        Moderasi Konten
      </a>
      <a href="{{ route('users.index') }}" class="nav-link d-flex align-items-center mt-2 {{ str_starts_with(Route::currentRouteName() ?? '', 'users.') ? 'active' : '' }}">
        <span class="material-icons me-2">group</span>
        User Management
      </a>
      <a href="{{ route('audit-logs.index') }}" class="nav-link d-flex align-items-center mt-2 {{ str_starts_with(Route::currentRouteName() ?? '', 'audit-logs.') ? 'active' : '' }}">
        <span class="material-icons me-2">receipt_long</span>
        Audit Log
      </a>
      <button class="btn w-100 text-start nav-link d-flex align-items-center mt-2" data-bs-toggle="collapse" data-bs-target="#reportsMenu" aria-expanded="{{ str_starts_with(Route::currentRouteName() ?? '', 'reports.') ? 'true' : 'false' }}">
        <span class="material-icons me-2">download</span> Laporan
        <span class="material-icons ms-auto">expand_more</span>
      </button>
      <div class="collapse {{ str_starts_with(Route::currentRouteName() ?? '', 'reports.') ? 'show' : '' }}" id="reportsMenu">
        <a href="{{ route('reports.users') }}" class="nav-link ps-5 {{ Route::currentRouteName() == 'reports.users' ? 'active' : '' }}">Laporan User (CSV)</a>
        <a href="{{ route('reports.contents') }}" class="nav-link ps-5 {{ Route::currentRouteName() == 'reports.contents' ? 'active' : '' }}">Laporan Konten (CSV)</a>
        <a href="{{ route('reports.stats') }}" class="nav-link ps-5 {{ Route::currentRouteName() == 'reports.stats' ? 'active' : '' }}">Statistik Sentiment (CSV)</a>
      </div>
      @endrole
    </nav>
  </div>

  <div class="text-center border-top pt-3 text-muted small">
    © Widyatama University
  </div>
</aside>
