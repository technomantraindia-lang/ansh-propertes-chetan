<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Auth.php';
require_once __DIR__ . '/../app/Config.php';
require_once __DIR__ . '/../app/PropertyRepository.php';

use App\Auth;
use App\Config;
use App\PropertyRepository;

Auth::requireAuth();

$id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
$property = PropertyRepository::find($id);
if (!$property) {
    header('Location: index.php');
    exit;
}

$flashError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!Auth::verifyCsrf($token)) {
        $flashError = 'Security token mismatch.';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $price = trim((string) ($_POST['price'] ?? ''));
        if ($title === '' || $category === '' || $price === '') {
            $flashError = 'Title, Category, and Price are required.';
        } else {
            $imagePath = $property['image_path'];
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
                    'listing_type' => (string) ($_POST['listing_type'] ?? 'For Sale'),
                    'property_type' => (string) ($_POST['property_type'] ?? 'Apartment'),
                    'price' => $price,
                    'configuration' => (string) ($_POST['configuration'] ?? ''),
                    'bathrooms' => (string) ($_POST['bathrooms'] ?? ''),
                    'area' => (string) ($_POST['area'] ?? ''),
                    'parking' => (string) ($_POST['parking'] ?? ''),
                    'possession' => (string) ($_POST['possession'] ?? ''),
                    'location' => (string) ($_POST['location'] ?? ''),
                    'description' => (string) ($_POST['description'] ?? ''),
                    'image_path' => $imagePath,
                    'is_featured' => !empty($_POST['is_featured']) ? 1 : 0,
                    'status' => (string) ($_POST['status'] ?? 'active'),
                ]);
                header('Location: index.php');
                exit;
            }
        }
    }
}
$csrf = Auth::csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Property – Ansh Properties</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="topbar">
    <a href="index.php" class="topbar-brand">
      <div class="topbar-brand-logo">
        <img src="../../assets/wp-content/uploads/2025/03/ansh-properties-logo-hd.png" alt="Ansh Properties">
      </div>
      <div class="topbar-brand-text">
        <strong>Ansh Properties</strong>
        <span>Edit Property</span>
      </div>
    </a>
    <div class="topbar-actions">
      <a href="index.php" class="btn btn-ghost-light btn-sm">← Back to Dashboard</a>
    </div>
  </header>

  <main class="container" style="max-width:760px;">
    <?php if ($flashError !== ''): ?>
      <div class="alert alert-error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="card">
      <h2>Update: <?= htmlspecialchars($property['title'], ENT_QUOTES, 'UTF-8') ?></h2>
      <form method="post" action="edit.php?id=<?= (int) $property['id'] ?>" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id" value="<?= (int) $property['id'] ?>">

        <div class="form-group full">
          <label for="title">Property Name / Title *</label>
          <input type="text" id="title" name="title" required value="<?= htmlspecialchars($property['title'], ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-group">
          <label for="category">Category *</label>
          <select id="category" name="category" required>
            <?php foreach (Config::CATEGORIES as $cat): ?>
              <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>" <?= $property['category'] === $cat ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="listing_type">Listing Status</label>
          <select id="listing_type" name="listing_type">
            <?php foreach (Config::LISTING_TYPES as $lt): ?>
              <option value="<?= htmlspecialchars($lt, ENT_QUOTES, 'UTF-8') ?>" <?= $property['listing_type'] === $lt ? 'selected' : '' ?>>
                <?= htmlspecialchars($lt, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="property_type">Property Type</label>
          <select id="property_type" name="property_type">
            <?php foreach (Config::PROPERTY_TYPES as $pt): ?>
              <option value="<?= htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') ?>" <?= $property['property_type'] === $pt ? 'selected' : '' ?>>
                <?= htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="price">Price *</label>
          <input type="text" id="price" name="price" required value="<?= htmlspecialchars($property['price'], ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-group">
          <label for="configuration">Bedrooms / BHK</label>
          <input type="text" id="configuration" name="configuration" value="<?= htmlspecialchars($property['configuration'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 3 Bedroom">
        </div>

        <div class="form-group">
          <label for="bathrooms">Bathrooms</label>
          <input type="text" id="bathrooms" name="bathrooms" value="<?= htmlspecialchars($property['bathrooms'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 3 Bathroom">
        </div>

        <div class="form-group">
          <label for="area">Area / Sqft</label>
          <input type="text" id="area" name="area" value="<?= htmlspecialchars($property['area'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 1,769 Sqft">
        </div>

        <div class="form-group">
          <label for="parking">Parking</label>
          <input type="text" id="parking" name="parking" value="<?= htmlspecialchars($property['parking'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 1 Allotted parking">
        </div>

        <div class="form-group">
          <label for="possession">Possession</label>
          <input type="text" id="possession" name="possession" value="<?= htmlspecialchars($property['possession'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Possession - December 2028">
        </div>

        <div class="form-group">
          <label for="location">Location / Address</label>
          <input type="text" id="location" name="location" value="<?= htmlspecialchars($property['location'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Sindhubhavan Extension Road, Ahmedabad">
        </div>

        <div class="form-group full">
          <label for="image">Replace Property Image (leave empty to keep current)</label>
          <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if ($property['image_path'] !== ''): ?>
            <img src="../../<?= htmlspecialchars(ltrim($property['image_path'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="Current" style="margin-top:8px;max-height:140px;border-radius:8px;object-fit:cover;">
          <?php endif; ?>
        </div>

        <div class="form-group full">
          <label for="description">Property Details / Description</label>
          <textarea id="description" name="description" rows="4"><?= htmlspecialchars($property['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="form-group">
          <label for="status">Visibility</label>
          <select id="status" name="status">
            <option value="active" <?= $property['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $property['status'] === 'inactive' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>

        <div class="form-group" style="justify-content:flex-end;">
          <label class="checkbox-row">
            <input type="checkbox" name="is_featured" value="1" <?= !empty($property['is_featured']) ? 'checked' : '' ?>>
            Show on Homepage too
          </label>
        </div>

        <div class="form-group full" style="display:flex;flex-direction:row;gap:12px;">
          <button type="submit" class="btn btn-gold" style="flex:1;">Save Changes</button>
          <a href="index.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </section>
  </main>
  <script>
    window.addEventListener('pageshow', (e) => {
      if (e.persisted) window.location.reload();
    });
  </script>
</body>
</html>
