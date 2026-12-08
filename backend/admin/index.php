<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Config.php';
require_once __DIR__ . '/../app/PropertyRepository.php';
require_once __DIR__ . '/../app/LatestUpdateRepository.php';

use App\Auth;
use App\Config;
use App\PropertyRepository;
use App\LatestUpdateRepository;

Auth::requireAuth();
$user = Auth::user();

$categoryPageMap = [
    'Residential' => '../../residential.html',
    'Commercial' => '../../commercial.html',
    'Weekend Villa' => '../../weekend-villa.html',
    'Plots' => '../../plots.html',
    'GIFT City' => '../../gift-city.html',
];

$categoryIcons = [
    'Residential' => 'fa-building',
    'Commercial' => 'fa-briefcase',
    'Weekend Villa' => 'fa-umbrella-beach',
    'Plots' => 'fa-vector-square',
    'GIFT City' => 'fa-city',
];

$flashSuccess = '';
$flashError = '';
$openModalOnError = false;

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'created') $flashSuccess = 'Property uploaded and published successfully!';
    elseif ($_GET['msg'] === 'updated') $flashSuccess = 'Property updated and synced to website!';
    elseif ($_GET['msg'] === 'deleted') $flashSuccess = 'Property deleted and removed from website.';
    elseif ($_GET['msg'] === 'password_ok') $flashSuccess = 'Password updated successfully!';
    elseif ($_GET['msg'] === 'update_created') $flashSuccess = 'YouTube video added to Latest Updates!';
    elseif ($_GET['msg'] === 'update_edited') $flashSuccess = 'YouTube video updated and synced to website!';
    elseif ($_GET['msg'] === 'update_deleted') $flashSuccess = 'YouTube video removed from Latest Updates.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!Auth::verifyCsrf($token)) {
        $flashError = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? 'create');

        if ($action === 'create') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            $price = trim((string) ($_POST['price'] ?? ''));

            if ($title === '' || $category === '' || $price === '') {
                $flashError = 'Property Title, Category, and Price are required.';
                $openModalOnError = true;
            } elseif (!in_array($category, Config::CATEGORIES, true)) {
                $flashError = 'Please select a valid category.';
                $openModalOnError = true;
            } else {
                $upload = PropertyRepository::handleImageUpload($_FILES['image'] ?? null);
                if (!$upload['ok']) {
                    $flashError = $upload['error'];
                    $openModalOnError = true;
                } else {
                    PropertyRepository::create([
                        'title' => $title,
                        'category' => $category,
                        'listing_type' => '',
                        'property_type' => (string) ($_POST['property_type'] ?? 'Apartment'),
                        'price' => $price,
                        'configuration' => (string) ($_POST['configuration'] ?? ''),
                        'bathrooms' => (string) ($_POST['bathrooms'] ?? ''),
                        'area' => (string) ($_POST['area'] ?? ''),
                        'parking' => (string) ($_POST['parking'] ?? ''),
                        'possession' => (string) ($_POST['possession'] ?? ''),
                        'location' => (string) ($_POST['location'] ?? ''),
                        'description' => '',
                        'image_path' => $upload['path'],
                        'is_featured' => 1,
                        'status' => 'active',
                    ]);
                    header('Location: index.php?category=' . urlencode($category) . '&msg=created');
                    exit;
                }
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $existing = $id > 0 ? PropertyRepository::find($id) : null;
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            $price = trim((string) ($_POST['price'] ?? ''));

            if (!$existing) {
                $flashError = 'Property not found.';
            } elseif ($title === '' || $category === '' || $price === '') {
                $flashError = 'Title, Category, and Price are required.';
            } else {
                $imagePath = $existing['image_path'];
                if (!empty($_FILES['image']['name'])) {
                    $upload = PropertyRepository::handleImageUpload($_FILES['image']);
                    if (!$upload['ok']) {
                        $flashError = $upload['error'];
                    } elseif ($upload['path'] !== '') {
                        $imagePath = $upload['path'];
                    }
                }
                if ($flashError === '') {
                    PropertyRepository::update($id, [
                        'title' => $title,
                        'category' => $category,
                        'listing_type' => $existing['listing_type'] ?? '',
                        'property_type' => (string) ($_POST['property_type'] ?? 'Apartment'),
                        'price' => $price,
                        'configuration' => (string) ($_POST['configuration'] ?? ''),
                        'bathrooms' => (string) ($_POST['bathrooms'] ?? ''),
                        'area' => (string) ($_POST['area'] ?? ''),
                        'parking' => (string) ($_POST['parking'] ?? ''),
                        'possession' => (string) ($_POST['possession'] ?? ''),
                        'location' => (string) ($_POST['location'] ?? ''),
                        'description' => '',
                        'image_path' => $imagePath,
                        'is_featured' => 1,
                        'status' => 'active',
                    ]);
                    $redirectPage = max(1, (int) ($_GET['page'] ?? 1));
                    $redirectCat = isset($_GET['category']) ? '&category=' . urlencode((string) $_GET['category']) : '';
                    header('Location: index.php?page=' . $redirectPage . $redirectCat . '&msg=updated');
                    exit;
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0 && PropertyRepository::delete($id)) {
                $redirectPage = max(1, (int) ($_GET['page'] ?? 1));
                $redirectCat = isset($_GET['category']) ? '&category=' . urlencode((string) $_GET['category']) : '';
                header('Location: index.php?page=' . $redirectPage . $redirectCat . '&msg=deleted');
                exit;
            } else {
                $flashError = 'Could not delete property.';
            }
        } elseif ($action === 'create_update') {
            $res = LatestUpdateRepository::create(
                (string) ($_POST['title'] ?? ''),
                (string) ($_POST['youtube_url'] ?? '')
            );
            if ($res['ok']) {
                header('Location: index.php?view=updates&msg=update_created');
                exit;
            }
            $flashError = $res['error'] ?? 'Could not add YouTube video.';
        } elseif ($action === 'edit_update') {
            $uid = (int) ($_POST['id'] ?? 0);
            $res = LatestUpdateRepository::update(
                $uid,
                (string) ($_POST['title'] ?? ''),
                (string) ($_POST['youtube_url'] ?? '')
            );
            if ($res['ok']) {
                header('Location: index.php?view=updates&msg=update_edited');
                exit;
            }
            $flashError = $res['error'] ?? 'Could not update YouTube video.';
        } elseif ($action === 'delete_update') {
            $uid = (int) ($_POST['id'] ?? 0);
            if ($uid > 0 && LatestUpdateRepository::delete($uid)) {
                header('Location: index.php?view=updates&msg=update_deleted');
                exit;
            }
            $flashError = 'Could not delete YouTube video.';
        } elseif ($action === 'change_password') {
            $curPass = (string) ($_POST['current_password'] ?? '');
            $newPass = (string) ($_POST['new_password'] ?? '');
            $confirmPass = (string) ($_POST['confirm_password'] ?? '');
            if ($newPass !== $confirmPass) {
                $flashError = 'New password and confirm password do not match.';
            } else {
                $res = Auth::changePassword($user['id'], $curPass, $newPass);
                if ($res['ok']) {
                    header('Location: index.php?msg=password_ok');
                    exit;
                } else {
                    $flashError = $res['error'];
                }
            }
        }
    }
}

$activeView = isset($_GET['view']) ? trim((string) $_GET['view']) : 'properties';
$isUpdatesView = ($activeView === 'updates');
$filterCategory = isset($_GET['category']) ? trim((string) $_GET['category']) : 'All';
$searchQuery = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$isDashboardHome = (!$isUpdatesView && $filterCategory === 'All' && $searchQuery === '');
$perPage = 6;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$latestUpdates = LatestUpdateRepository::all(false);
$allProperties = PropertyRepository::all(null, null, false);
$countsByCat = array_fill_keys(Config::CATEGORIES, 0);
$activeCount = 0;
$featuredCount = 0;
foreach ($allProperties as $item) {
    if ($item['status'] === 'active') $activeCount++;
    if (!empty($item['is_featured'])) $featuredCount++;
    if (isset($countsByCat[$item['category']])) $countsByCat[$item['category']]++;
}

$filtered = $filterCategory === 'All'
    ? $allProperties
    : PropertyRepository::all($filterCategory, null, false);

if ($searchQuery !== '') {
    $qLower = mb_strtolower($searchQuery, 'UTF-8');
    $filtered = array_values(array_filter($filtered, static function (array $p) use ($qLower): bool {
        $haystack = mb_strtolower(
            ($p['title'] ?? '') . ' ' . ($p['location'] ?? '') . ' ' . ($p['price'] ?? '') . ' ' . ($p['property_type'] ?? '') . ' ' . ($p['category'] ?? ''),
            'UTF-8'
        );
        return str_contains($haystack, $qLower);
    }));
}

$totalFiltered = count($filtered);
$totalPages = max(1, (int) ceil($totalFiltered / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$pagedProperties = array_slice($filtered, $offset, $perPage);
$showStart = $totalFiltered === 0 ? 0 : $offset + 1;
$showEnd = min($offset + $perPage, $totalFiltered);

$buildPageUrl = static function (int $pageNum, ?string $catOverride = null) use ($filterCategory, $searchQuery): string {
    $params = ['page' => $pageNum];
    $cat = $catOverride ?? $filterCategory;
    if ($cat !== 'All' && $cat !== '') {
        $params['category'] = $cat;
    }
    if ($searchQuery !== '' && $catOverride === null) {
        $params['q'] = $searchQuery;
    }
    return 'index.php?' . http_build_query($params);
};

$csrf = Auth::csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard – Ansh Properties</title>
  <link rel="stylesheet" href="../../assets/wp-content/plugins/elementor/assets/lib/font-awesome/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="app-shell">
    <!-- Left Luxury Sidebar -->
    <aside class="sidebar">
      <a href="index.php" class="sidebar-brand">
        <div class="sidebar-logo">
          <img src="../../assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png" alt="Ansh Properties">
        </div>
        <div class="sidebar-brand-txt">
          <strong>Ansh Properties</strong>
          <span>Admin Studio</span>
        </div>
      </a>

      <nav class="sidebar-nav">
        <div class="nav-section-label">Portfolio</div>
        <a href="<?= htmlspecialchars($buildPageUrl(1, 'All'), ENT_QUOTES, 'UTF-8') ?>" class="nav-item <?= (!$isUpdatesView && $filterCategory === 'All') ? 'active' : '' ?>">
          <span class="nav-item-left"><i class="fas fa-th-large"></i> Dashboard</span>
        </a>
        <a href="index.php?view=updates" class="nav-item <?= $isUpdatesView ? 'active' : '' ?>">
          <span class="nav-item-left"><i class="fab fa-youtube"></i> Latest Updates</span>
          <span class="nav-count"><?= count($latestUpdates) ?></span>
        </a>

        <div class="nav-section-label">Categories</div>
        <?php foreach (Config::CATEGORIES as $cat): ?>
          <a href="<?= htmlspecialchars($buildPageUrl(1, $cat), ENT_QUOTES, 'UTF-8') ?>" class="nav-item <?= (!$isUpdatesView && $filterCategory === $cat) ? 'active' : '' ?>">
            <span class="nav-item-left">
              <i class="fas <?= htmlspecialchars($categoryIcons[$cat] ?? 'fa-home', ENT_QUOTES, 'UTF-8') ?>"></i>
              <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="nav-count"><?= $countsByCat[$cat] ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="sidebar-avatar">AA</div>
          <div class="sidebar-user-meta">
            <strong><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
        <button type="button" class="btn btn-dark-ghost btn-sm" id="openPassModalBtn">
          <i class="fas fa-key"></i> Change Password
        </button>
        <a href="logout.php" class="btn btn-danger-soft btn-sm">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </aside>

    <!-- Main Workspace -->
    <div class="main-area">
      <header class="workspace-header">
        <div class="workspace-title">
          <h1><?= $isUpdatesView ? 'Latest Updates (YouTube Videos)' : ($isDashboardHome ? 'Dashboard' : ($searchQuery !== '' && $filterCategory === 'All' ? 'Search Results' : htmlspecialchars($filterCategory . ' Properties', ENT_QUOTES, 'UTF-8'))) ?></h1>
          <p><?= $isUpdatesView
            ? count($latestUpdates) . ' YouTube videos synced to Homepage Latest Update section'
            : ($isDashboardHome
              ? 'Total ' . count($allProperties) . ' properties across ' . count(Config::CATEGORIES) . ' categories'
              : 'Showing ' . $showStart . '–' . $showEnd . ' of ' . $totalFiltered . ' listings · Page ' . $currentPage . ' of ' . $totalPages) ?></p>
        </div>

        <div class="workspace-actions">
          <?php if ($isUpdatesView): ?>
            <button type="button" class="btn btn-gold" id="openAddUpdateModalBtn">
              <i class="fab fa-youtube"></i> Add YouTube Video
            </button>
          <?php else: ?>
            <form method="get" action="index.php" class="search-box">
              <?php if ($filterCategory !== 'All'): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($filterCategory, ENT_QUOTES, 'UTF-8') ?>">
              <?php endif; ?>
              <i class="fas fa-search"></i>
              <input type="text" name="q" placeholder="Search name, location, price..." value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>">
            </form>
            <?php if ($searchQuery !== '' || $filterCategory !== 'All'): ?>
              <a href="index.php" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
            <button type="button" class="btn btn-gold" id="openAddModalBtn">
              <i class="fas fa-plus"></i> Add New Property
            </button>
          <?php endif; ?>
        </div>
      </header>

      <main class="content-body">
        <?php if ($flashSuccess !== ''): ?>
          <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($flashError !== '' && !$openModalOnError): ?>
          <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($isUpdatesView): ?>
          <?php if (empty($latestUpdates)): ?>
            <div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:48px 24px;text-align:center;">
              <i class="fab fa-youtube" style="font-size:40px;color:#dc2626;margin-bottom:12px;"></i>
              <h3 style="margin:0 0 6px;color:var(--navy);">No Latest Update Videos Yet</h3>
              <p style="margin:0 0 18px;color:var(--muted);font-size:14px;">Click "+ Add YouTube Video" to publish a video to the Homepage Latest Update section.</p>
              <button type="button" class="btn btn-gold" onclick="document.getElementById('openAddUpdateModalBtn').click()">+ Add YouTube Video</button>
            </div>
          <?php else: ?>
            <section class="prop-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
              <?php foreach ($latestUpdates as $upd):
                $updJson = htmlspecialchars(json_encode($upd, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                $thumbUrl = 'https://img.youtube.com/vi/' . rawurlencode((string) $upd['video_id']) . '/hqdefault.jpg';
              ?>
                <article class="prop-card">
                  <div class="prop-card-media" style="height:190px;background:#0f172a;">
                    <img src="<?= htmlspecialchars($thumbUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($upd['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                    <div class="prop-card-overlay-top">
                      <span class="pill pill-status-active"><i class="fab fa-youtube" style="color:#dc2626;"></i> YouTube</span>
                      <span class="pill pill-cat">Live</span>
                    </div>
                  </div>
                  <div class="prop-card-body">
                    <div class="prop-card-head">
                      <p style="margin:0;font-size:12.5px;color:var(--muted);word-break:break-all;">
                        <a href="<?= htmlspecialchars($upd['youtube_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="color:var(--gold-dark);text-decoration:none;font-weight:600;">
                          <?= htmlspecialchars($upd['youtube_url'], ENT_QUOTES, 'UTF-8') ?> <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                        </a>
                      </p>
                    </div>
                  </div>
                  <div class="prop-card-actions">
                    <button type="button" class="btn btn-edit-full edit-update-btn" data-update="<?= $updJson ?>">
                      <i class="fas fa-pen"></i> <span>Edit Video</span>
                    </button>
                    <button type="button" class="btn btn-danger-soft btn-delete-chip delete-update-btn" data-id="<?= (int) $upd['id'] ?>" data-title="<?= htmlspecialchars($upd['title'], ENT_QUOTES, 'UTF-8') ?>" title="Delete Video" aria-label="Delete Video">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </div>
                </article>
              <?php endforeach; ?>
            </section>
          <?php endif; ?>
        <?php elseif ($isDashboardHome): ?>
          <?php
            $totalAll = max(1, count($allProperties));
            $catColors = [
                'Residential' => '#142b4d',
                'Commercial' => '#c2a050',
                'Weekend Villa' => '#1e6091',
                'Plots' => '#2a9d8f',
                'GIFT City' => '#6d597a',
            ];
            $recentFour = array_slice($allProperties, 0, 4);
          ?>
          <!-- Executive Hero Banner -->
          <section class="dash-hero">
            <div class="dash-hero-left">
              <h2>Welcome, <?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></h2>
              <p>Ansh Properties Portfolio Summary — Monitor category inventory &amp; publish listings instantly.</p>
            </div>
            <div class="dash-hero-metrics">
              <div class="dash-hero-stat">
                <span>Total Properties</span>
                <strong><?= count($allProperties) ?></strong>
              </div>
              <div class="dash-hero-stat">
                <span>Categories</span>
                <strong><?= count(Config::CATEGORIES) ?></strong>
              </div>
            </div>
          </section>

          <!-- All 5 Categories in One Symmetrical Row -->
          <section class="cat-overview-grid">
            <?php foreach (Config::CATEGORIES as $cat):
              $cnt = $countsByCat[$cat] ?? 0;
              $pct = (int) round(($cnt / $totalAll) * 100);
              $icon = $categoryIcons[$cat] ?? 'fa-home';
            ?>
              <a href="<?= htmlspecialchars($buildPageUrl(1, $cat), ENT_QUOTES, 'UTF-8') ?>" class="cat-overview-card">
                <div class="cat-ov-top">
                  <div class="cat-ov-icon"><i class="fas <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i></div>
                  <div class="cat-ov-count"><?= $cnt ?></div>
                </div>
                <div>
                  <h3 class="cat-ov-name"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></h3>
                  <p class="cat-ov-sub"><?= $cnt ?> <?= $cnt === 1 ? 'Listing' : 'Listings' ?> (<?= $pct ?>%)</p>
                </div>
                <div class="cat-ov-bar">
                  <div class="cat-ov-bar-fill" style="width: <?= $pct ?>%;"></div>
                </div>
                <span class="cat-ov-link">Open Category <i class="fas fa-arrow-right"></i></span>
              </a>
            <?php endforeach; ?>
          </section>

          <!-- 2-Column Executive Insights: Chart + Recent Activity -->
          <section class="dash-panels">
            <div class="dash-panel">
              <div class="dash-panel-head">
                <h3><i class="fas fa-chart-pie"></i> Portfolio Distribution</h3>
                <span style="font-size:12px;color:var(--muted);">By Category</span>
              </div>
              <div class="chart-layout">
                <div class="chart-canvas-wrap">
                  <canvas id="portfolioChart"></canvas>
                </div>
                <div class="chart-legend">
                  <?php foreach (Config::CATEGORIES as $cat):
                    $cnt = $countsByCat[$cat] ?? 0;
                    $pct = (int) round(($cnt / $totalAll) * 100);
                    $col = $catColors[$cat] ?? '#142b4d';
                  ?>
                    <a href="<?= htmlspecialchars($buildPageUrl(1, $cat), ENT_QUOTES, 'UTF-8') ?>" class="legend-row">
                      <span class="legend-left">
                        <span class="legend-dot" style="background: <?= $col ?>;"></span>
                        <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                      </span>
                      <span class="legend-val"><?= $cnt ?> (<?= $pct ?>%)</span>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <div class="dash-panel">
              <div class="dash-panel-head">
                <h3><i class="fas fa-clock"></i> Recently Updated</h3>
                <span style="font-size:12px;color:var(--muted);">Latest 4</span>
              </div>
              <div class="recent-list">
                <?php foreach ($recentFour as $rec):
                  $recImg = $rec['image_path'] !== ''
                      ? '../../' . ltrim($rec['image_path'], '/')
                      : '../../assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png';
                  $rawP = trim((string) $rec['price']);
                  $fmtP = preg_match('/^(?:₹|rs\.?|inr|\$|€|£)/iu', $rawP) ? $rawP : '₹ ' . $rawP;
                ?>
                  <div class="recent-item">
                    <div class="recent-left">
                      <img class="recent-thumb" src="<?= htmlspecialchars($recImg, ENT_QUOTES, 'UTF-8') ?>" alt="">
                      <div class="recent-meta">
                        <strong><?= htmlspecialchars($rec['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars($rec['category'], ENT_QUOTES, 'UTF-8') ?><?= $rec['location'] !== '' ? ' · ' . htmlspecialchars($rec['location'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                      </div>
                    </div>
                    <span class="recent-price"><?= htmlspecialchars($fmtP, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </section>

          <script src="../../assets/external/cdn.jsdelivr.net/npm/chart.js"></script>
          <script>
            (function () {
              const ctx = document.getElementById('portfolioChart');
              if (!ctx || typeof Chart === 'undefined') return;
              new Chart(ctx, {
                type: 'doughnut',
                data: {
                  labels: <?= json_encode(Config::CATEGORIES, JSON_UNESCAPED_UNICODE) ?>,
                  datasets: [{
                    data: <?= json_encode(array_values(array_map(fn($c) => $countsByCat[$c] ?? 0, Config::CATEGORIES))) ?>,
                    backgroundColor: <?= json_encode(array_values(array_map(fn($c) => $catColors[$c] ?? '#142b4d', Config::CATEGORIES))) ?>,
                    borderWidth: 3,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                  }]
                },
                options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  cutout: '66%',
                  plugins: { legend: { display: false } }
                }
              });
            })();
          </script>
        <?php else: ?>
          <!-- Category / Search KPI Strip -->
          <section class="kpi-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="kpi-card">
              <div class="kpi-meta">
                <span>Total Properties</span>
                <strong><?= count($allProperties) ?></strong>
              </div>
              <div class="kpi-icon"><i class="fas fa-building"></i></div>
            </div>
            <div class="kpi-card gold">
              <div class="kpi-meta">
                <span>Categories</span>
                <strong><?= count(Config::CATEGORIES) ?></strong>
              </div>
              <div class="kpi-icon"><i class="fas fa-layer-group"></i></div>
            </div>
            <div class="kpi-card">
              <div class="kpi-meta">
                <span>In This View</span>
                <strong><?= $totalFiltered ?></strong>
              </div>
              <div class="kpi-icon"><i class="fas fa-filter"></i></div>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($isUpdatesView || $isDashboardHome): ?>
          <!-- Updates / Dashboard view rendered above -->
        <?php elseif (empty($pagedProperties)): ?>
          <div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:48px 24px;text-align:center;">
            <i class="fas fa-home" style="font-size:36px;color:#cbd5e1;margin-bottom:12px;"></i>
            <h3 style="margin:0 0 6px;color:var(--navy);">No Properties Found</h3>
            <p style="margin:0 0 18px;color:var(--muted);font-size:14px;">Click "+ Add New Property" to publish a listing in this category.</p>
            <button type="button" class="btn btn-gold" onclick="document.getElementById('openAddModalBtn').click()">+ Add New Property</button>
          </div>
        <?php else: ?>
          <section class="prop-grid">
            <?php foreach ($pagedProperties as $prop): ?>
              <?php
                $imgSrc = $prop['image_path'] !== ''
                    ? '../../' . ltrim($prop['image_path'], '/')
                    : '../../assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png';
                $frontUrl = $categoryPageMap[$prop['category']] ?? '../../index.html';
                $propJson = htmlspecialchars(json_encode($prop, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
              ?>
              <article class="prop-card">
                <div class="prop-card-media">
                  <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($prop['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                  <div class="prop-card-overlay-top">
                    <span class="pill <?= $prop['status'] === 'active' ? 'pill-status-active' : 'pill-status-inactive' ?>">
                      <i class="fas fa-circle" style="font-size:7px;"></i>
                      <?= htmlspecialchars(ucfirst($prop['status']), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="pill pill-cat"><?= htmlspecialchars($prop['category'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="prop-card-overlay-bottom">
                    <span class="pill pill-type"><?= htmlspecialchars($prop['property_type'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                </div>

                <div class="prop-card-body">
                  <div class="prop-card-head">
                    <h3><?= htmlspecialchars($prop['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="prop-card-price"><?php
                      $rawPrice = trim((string) $prop['price']);
                      echo htmlspecialchars(preg_match('/^(?:₹|rs\.?|inr|\$|€|£)/iu', $rawPrice) ? $rawPrice : '₹ ' . $rawPrice, ENT_QUOTES, 'UTF-8');
                    ?></p>
                  </div>

                  <div class="prop-specs-grid">
                    <?php if (!empty($prop['configuration'])): ?>
                      <div class="prop-spec"><i class="fas fa-bed"></i><span><?= htmlspecialchars($prop['configuration'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($prop['bathrooms'])): ?>
                      <div class="prop-spec"><i class="fas fa-shower"></i><span><?= htmlspecialchars($prop['bathrooms'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($prop['area'])): ?>
                      <div class="prop-spec"><i class="fas fa-th"></i><span><?= htmlspecialchars($prop['area'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($prop['parking'])): ?>
                      <div class="prop-spec"><i class="fas fa-car-alt"></i><span><?= htmlspecialchars($prop['parking'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($prop['possession'])): ?>
                      <div class="prop-spec full"><i class="fas fa-key"></i><span><?= htmlspecialchars($prop['possession'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($prop['location'])): ?>
                      <div class="prop-spec full"><i class="fas fa-map-marker-alt"></i><span><?= htmlspecialchars($prop['location'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="prop-card-actions">
                  <button type="button" class="btn btn-edit-full edit-prop-btn" data-prop="<?= $propJson ?>">
                    <i class="fas fa-pen"></i> <span>Edit Property</span>
                  </button>
                  <button type="button" class="btn btn-danger-soft btn-delete-chip delete-prop-btn" data-id="<?= (int) $prop['id'] ?>" data-title="<?= htmlspecialchars($prop['title'], ENT_QUOTES, 'UTF-8') ?>" title="Delete Property" aria-label="Delete Property">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                </div>
              </article>
            <?php endforeach; ?>
          </section>

          <!-- Pagination Bar (6 per page) -->
          <div class="pagination-bar">
            <div class="pagination-info">
              <span class="page-pill-badge">Page <?= $currentPage ?> of <?= $totalPages ?></span>
              <span>Showing <strong><?= $showStart ?>–<?= $showEnd ?></strong> of <strong><?= $totalFiltered ?></strong> properties</span>
            </div>
            <nav class="pagination-pages" aria-label="Properties Pagination">
              <a class="page-btn nav-arrow <?= $currentPage <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars($buildPageUrl(max(1, $currentPage - 1)), ENT_QUOTES, 'UTF-8') ?>">
                <i class="fas fa-chevron-left" style="font-size:11px;"></i> Prev
              </a>
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a class="page-btn <?= $p === $currentPage ? 'active' : '' ?>" href="<?= htmlspecialchars($buildPageUrl($p), ENT_QUOTES, 'UTF-8') ?>"><?= $p ?></a>
              <?php endfor; ?>
              <a class="page-btn nav-arrow <?= $currentPage >= $totalPages ? 'disabled' : '' ?>" href="<?= htmlspecialchars($buildPageUrl(min($totalPages, $currentPage + 1)), ENT_QUOTES, 'UTF-8') ?>">
                Next <i class="fas fa-chevron-right" style="font-size:11px;"></i>
              </a>
            </nav>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </div>

  <!-- Add New Property Popup Modal -->
  <div class="modal-backdrop <?= $openModalOnError ? 'open' : '' ?>" id="addPropertyModal" role="dialog" aria-modal="true" aria-labelledby="addModalTitle">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 id="addModalTitle"><i class="fas fa-plus-circle"></i> Add New Property</h2>
        <button type="button" class="modal-close" data-close-modal="addPropertyModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <?php if ($openModalOnError && $flashError !== ''): ?>
          <div class="alert alert-error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="index.php" enctype="multipart/form-data" class="form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="create">

          <div class="form-group">
            <label for="add_title">Property Name / Title *</label>
            <input type="text" id="add_title" name="title" required placeholder="e.g. Orchid Gold" value="<?= htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="form-group">
            <label for="add_category">Category *</label>
            <select id="add_category" name="category" required>
              <?php
                $preselectCat = (string) ($_POST['category'] ?? ($filterCategory !== 'All' ? $filterCategory : ''));
                foreach (Config::CATEGORIES as $cat):
              ?>
                <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>" <?= ($preselectCat === $cat) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="add_property_type">Property Type</label>
            <select id="add_property_type" name="property_type">
              <?php foreach (Config::PROPERTY_TYPES as $pt): ?>
                <option value="<?= htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="add_price">Price *</label>
            <input type="text" id="add_price" name="price" required placeholder="e.g. ₹ 1.55 Cr. Onwards" value="<?= htmlspecialchars($_POST['price'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="form-group">
            <label for="add_configuration">Bedrooms / BHK</label>
            <input type="text" id="add_configuration" name="configuration" placeholder="e.g. 3 &amp; 4 Bedroom">
          </div>

          <div class="form-group">
            <label for="add_bathrooms">Bathrooms</label>
            <input type="text" id="add_bathrooms" name="bathrooms" placeholder="e.g. 3 &amp; 4 Bathroom">
          </div>

          <div class="form-group">
            <label for="add_area">Area / Sqft</label>
            <input type="text" id="add_area" name="area" placeholder="e.g. 2,395 Sqft Onwards">
          </div>

          <div class="form-group">
            <label for="add_parking">Parking</label>
            <input type="text" id="add_parking" name="parking" placeholder="e.g. 1 to 2 Allotted Parking">
          </div>

          <div class="form-group">
            <label for="add_possession">Possession</label>
            <input type="text" id="add_possession" name="possession" placeholder="e.g. Possession - December 2027">
          </div>

          <div class="form-group">
            <label for="add_location">Location / Address</label>
            <input type="text" id="add_location" name="location" placeholder="e.g. Shela - SP Ring Road, Ahmedabad">
          </div>

          <div class="form-group full">
            <label for="add_image">Property Image (JPG, PNG, WebP)</label>
            <input type="file" id="add_image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <div class="preview-box" id="addPreviewBox"><img id="addPreviewImg" alt="Preview"></div>
          </div>

          <div class="form-group full" style="display:flex;flex-direction:row;gap:12px;margin-top:6px;">
            <button type="submit" class="btn btn-gold" style="flex:1;"><i class="fas fa-upload"></i> Upload &amp; Publish Property</button>
            <button type="button" class="btn btn-outline" data-close-modal="addPropertyModal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Property Popup Modal -->
  <div class="modal-backdrop" id="editPropertyModal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 id="editModalTitle"><i class="fas fa-pen"></i> Edit Property</h2>
        <button type="button" class="modal-close" data-close-modal="editPropertyModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <form method="post" action="<?= htmlspecialchars($buildPageUrl($currentPage), ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" class="form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" id="edit_id">

          <div class="form-group">
            <label for="edit_title">Property Name / Title *</label>
            <input type="text" id="edit_title" name="title" required>
          </div>

          <div class="form-group">
            <label for="edit_category">Category *</label>
            <select id="edit_category" name="category" required>
              <?php foreach (Config::CATEGORIES as $cat): ?>
                <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="edit_property_type">Property Type</label>
            <select id="edit_property_type" name="property_type">
              <?php foreach (Config::PROPERTY_TYPES as $pt): ?>
                <option value="<?= htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="edit_price">Price *</label>
            <input type="text" id="edit_price" name="price" required>
          </div>

          <div class="form-group">
            <label for="edit_configuration">Bedrooms / BHK</label>
            <input type="text" id="edit_configuration" name="configuration">
          </div>

          <div class="form-group">
            <label for="edit_bathrooms">Bathrooms</label>
            <input type="text" id="edit_bathrooms" name="bathrooms">
          </div>

          <div class="form-group">
            <label for="edit_area">Area / Sqft</label>
            <input type="text" id="edit_area" name="area">
          </div>

          <div class="form-group">
            <label for="edit_parking">Parking</label>
            <input type="text" id="edit_parking" name="parking">
          </div>

          <div class="form-group">
            <label for="edit_possession">Possession</label>
            <input type="text" id="edit_possession" name="possession">
          </div>

          <div class="form-group">
            <label for="edit_location">Location / Address</label>
            <input type="text" id="edit_location" name="location">
          </div>

          <div class="form-group full">
            <label for="edit_image">Replace Image (leave empty to keep current)</label>
            <input type="file" id="edit_image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <div class="preview-box" id="editPreviewBox"><img id="editPreviewImg" alt="Current"></div>
          </div>

          <div class="form-group full" style="display:flex;flex-direction:row;gap:12px;margin-top:6px;">
            <button type="submit" class="btn btn-gold" style="flex:1;"><i class="fas fa-save"></i> Save Changes</button>
            <button type="button" class="btn btn-outline" data-close-modal="editPropertyModal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal-backdrop" id="deletePropertyModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="modal-dialog" style="max-width:440px;">
      <div class="modal-header">
        <h2 id="deleteModalTitle"><i class="fas fa-trash-alt" style="color:#dc2626;"></i> Delete Property</h2>
        <button type="button" class="modal-close" data-close-modal="deletePropertyModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <p style="margin:0 0 18px;font-size:14px;color:var(--text);line-height:1.55;">
          Are you sure you want to delete <strong id="deletePropTitlePreview" style="color:var(--navy);">this property</strong>? This will remove it from both the Admin Panel and live website.
        </p>
        <form method="post" action="<?= htmlspecialchars($buildPageUrl($currentPage), ENT_QUOTES, 'UTF-8') ?>" style="display:flex;gap:10px;justify-content:flex-end;margin:0;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" id="delete_prop_id">
          <button type="button" class="btn btn-outline" data-close-modal="deletePropertyModal">Cancel</button>
          <button type="submit" class="btn btn-danger-soft" id="confirmDeleteSubmitBtn" style="background:#dc2626;color:#fff;border-color:#dc2626;"><i class="fas fa-trash-alt"></i> Delete Property</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Add YouTube Update Modal -->
  <div class="modal-backdrop" id="addUpdateModal" role="dialog" aria-modal="true" aria-labelledby="addUpdateModalTitle">
    <div class="modal-dialog" style="max-width:520px;">
      <div class="modal-header">
        <h2 id="addUpdateModalTitle"><i class="fab fa-youtube" style="color:#dc2626;"></i> Add YouTube Video</h2>
        <button type="button" class="modal-close" data-close-modal="addUpdateModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <form method="post" action="index.php?view=updates" class="form-grid" style="grid-template-columns:1fr;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="create_update">
          <div class="form-group">
            <label for="add_upd_url">YouTube Link / URL *</label>
            <input type="url" id="add_upd_url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=... or https://youtu.be/..." required>
          </div>
          <div class="form-group" style="display:flex;flex-direction:row;gap:12px;margin-top:6px;">
            <button type="submit" class="btn btn-gold" style="flex:1;"><i class="fas fa-plus"></i> Publish to Homepage</button>
            <button type="button" class="btn btn-outline" data-close-modal="addUpdateModal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit YouTube Update Modal -->
  <div class="modal-backdrop" id="editUpdateModal" role="dialog" aria-modal="true" aria-labelledby="editUpdateModalTitle">
    <div class="modal-dialog" style="max-width:520px;">
      <div class="modal-header">
        <h2 id="editUpdateModalTitle"><i class="fas fa-pen"></i> Edit YouTube Video</h2>
        <button type="button" class="modal-close" data-close-modal="editUpdateModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <form method="post" action="index.php?view=updates" class="form-grid" style="grid-template-columns:1fr;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="edit_update">
          <input type="hidden" name="id" id="edit_upd_id">
          <div class="form-group">
            <label for="edit_upd_url">YouTube Link / URL *</label>
            <input type="url" id="edit_upd_url" name="youtube_url" required>
          </div>
          <div class="form-group" style="display:flex;flex-direction:row;gap:12px;margin-top:6px;">
            <button type="submit" class="btn btn-gold" style="flex:1;"><i class="fas fa-save"></i> Save Video</button>
            <button type="button" class="btn btn-outline" data-close-modal="editUpdateModal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete YouTube Update Confirmation Modal -->
  <div class="modal-backdrop" id="deleteUpdateModal" role="dialog" aria-modal="true" aria-labelledby="deleteUpdateModalTitle">
    <div class="modal-dialog" style="max-width:440px;">
      <div class="modal-header">
        <h2 id="deleteUpdateModalTitle"><i class="fas fa-trash-alt" style="color:#dc2626;"></i> Remove Video</h2>
        <button type="button" class="modal-close" data-close-modal="deleteUpdateModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <p style="margin:0 0 18px;font-size:14px;color:var(--text);line-height:1.55;">
          Remove <strong id="deleteUpdTitlePreview" style="color:var(--navy);">this video</strong> from the Latest Updates section?
        </p>
        <form method="post" action="index.php?view=updates" style="display:flex;gap:10px;justify-content:flex-end;margin:0;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="delete_update">
          <input type="hidden" name="id" id="delete_upd_id">
          <button type="button" class="btn btn-outline" data-close-modal="deleteUpdateModal">Cancel</button>
          <button type="submit" class="btn btn-danger-soft" id="confirmDeleteUpdateBtn" style="background:#dc2626;color:#fff;border-color:#dc2626;"><i class="fas fa-trash-alt"></i> Delete Video</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Change Password Modal -->
  <div class="modal-backdrop" id="changePasswordModal" role="dialog" aria-modal="true" aria-labelledby="passModalTitle">
    <div class="modal-dialog" style="max-width:460px;">
      <div class="modal-header">
        <h2 id="passModalTitle"><i class="fas fa-key"></i> Change Admin Password</h2>
        <button type="button" class="modal-close" data-close-modal="changePasswordModal" aria-label="Close">×</button>
      </div>
      <div class="modal-body">
        <form method="post" action="index.php" class="form-grid" style="grid-template-columns:1fr;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="action" value="change_password">
          <div class="form-group">
            <label for="current_password">Current Password *</label>
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
          </div>
          <div class="form-group">
            <label for="new_password">New Password (min 6 chars) *</label>
            <input type="password" id="new_password" name="new_password" required minlength="6" autocomplete="new-password">
          </div>
          <div class="form-group">
            <label for="confirm_password">Confirm New Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password">
          </div>
          <div class="form-group" style="display:flex;flex-direction:row;gap:12px;margin-top:6px;">
            <button type="submit" class="btn btn-gold" style="flex:1;"><i class="fas fa-shield-alt"></i> Update Password</button>
            <button type="button" class="btn btn-outline" data-close-modal="changePasswordModal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    // Prevent browser back button from showing cached admin panel after logout
    window.addEventListener('pageshow', (e) => {
      if (e.persisted) window.location.reload();
    });

    const openModal = (id) => {
      const m = document.getElementById(id);
      if (m) {
        m.classList.add('open');
        document.body.style.overflow = 'hidden';
      }
    };
    const closeModal = (id) => {
      const m = document.getElementById(id);
      if (m) {
        m.classList.remove('open');
        document.body.style.overflow = '';
      }
    };

    document.addEventListener('click', (e) => {
      if (e.target.closest('#openAddModalBtn')) {
        openModal('addPropertyModal');
        return;
      }
      if (e.target.closest('#openAddUpdateModalBtn')) {
        openModal('addUpdateModal');
        return;
      }
      if (e.target.closest('#openPassModalBtn')) {
        openModal('changePasswordModal');
        return;
      }
      const closeBtn = e.target.closest('[data-close-modal]');
      if (closeBtn) {
        closeModal(closeBtn.getAttribute('data-close-modal'));
        return;
      }
      if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
        closeModal(e.target.id);
        return;
      }
      const editBtn = e.target.closest('.edit-prop-btn');
      if (editBtn) {
        const p = JSON.parse(editBtn.getAttribute('data-prop'));
        document.getElementById('edit_id').value = p.id || '';
        document.getElementById('edit_title').value = p.title || '';
        document.getElementById('edit_category').value = p.category || 'Residential';

        const ptSel = document.getElementById('edit_property_type');
        const ptVal = p.property_type || 'Apartment';
        if (ptVal && ![...ptSel.options].some(o => o.value === ptVal)) {
          ptSel.add(new Option(ptVal, ptVal));
        }
        ptSel.value = ptVal;

        document.getElementById('edit_price').value = p.price || '';
        document.getElementById('edit_configuration').value = p.configuration || '';
        document.getElementById('edit_bathrooms').value = p.bathrooms || '';
        document.getElementById('edit_area').value = p.area || '';
        document.getElementById('edit_parking').value = p.parking || '';
        document.getElementById('edit_possession').value = p.possession || '';
        document.getElementById('edit_location').value = p.location || '';

        const editBox = document.getElementById('editPreviewBox');
        const editImg = document.getElementById('editPreviewImg');
        if (p.image_path) {
          editImg.src = '../../' + p.image_path.replace(/^\/+/, '');
          editBox.style.display = 'block';
        } else {
          editBox.style.display = 'none';
        }
        openModal('editPropertyModal');
        return;
      }
      const delBtn = e.target.closest('.delete-prop-btn');
      if (delBtn) {
        document.getElementById('delete_prop_id').value = delBtn.getAttribute('data-id') || '';
        document.getElementById('deletePropTitlePreview').textContent = delBtn.getAttribute('data-title') || 'this property';
        openModal('deletePropertyModal');
        return;
      }
      const editUpdBtn = e.target.closest('.edit-update-btn');
      if (editUpdBtn) {
        const u = JSON.parse(editUpdBtn.getAttribute('data-update'));
        document.getElementById('edit_upd_id').value = u.id || '';
        document.getElementById('edit_upd_url').value = u.youtube_url || '';
        openModal('editUpdateModal');
        return;
      }
      const delUpdBtn = e.target.closest('.delete-update-btn');
      if (delUpdBtn) {
        document.getElementById('delete_upd_id').value = delUpdBtn.getAttribute('data-id') || '';
        document.getElementById('deleteUpdTitlePreview').textContent = delUpdBtn.getAttribute('data-title') || 'this video';
        openModal('deleteUpdateModal');
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal-backdrop.open').forEach(m => closeModal(m.id));
      }
    });

    const wirePreview = (inputId, boxId, imgId) => {
      const inp = document.getElementById(inputId);
      const box = document.getElementById(boxId);
      const img = document.getElementById(imgId);
      if (!inp) return;
      inp.addEventListener('change', () => {
        const file = inp.files && inp.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
          img.src = e.target.result;
          box.style.display = 'block';
        };
        reader.readAsDataURL(file);
      });
    };
    wirePreview('add_image', 'addPreviewBox', 'addPreviewImg');
    wirePreview('edit_image', 'editPreviewBox', 'editPreviewImg');
  </script>
</body>
</html>
