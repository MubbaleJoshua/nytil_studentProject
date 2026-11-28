<?php
// admin/news.php - News, Articles & Business Updates Manager
require_once __DIR__ . '/../includes/config.php';
require_auth();

$active_tab = 'news';
$msg = "";
$error = "";

// 1. Handle Delete News Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_news') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security verification failed.";
    } else {
        $post_id = intval($_POST['post_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM page_sections WHERE id = ? AND page_slug = 'resources' AND section_key != 'banner'");
            $stmt->execute([$post_id]);
            $msg = "News post successfully removed from the website.";
        } catch (Exception $e) {
            $error = "Failed to delete post: " . $e->getMessage();
        }
    }
}

// 2. Handle Add / Edit News Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_news') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF security verification failed.";
    } else {
        $post_id     = intval($_POST['post_id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $subtitle    = trim($_POST['subtitle'] ?? 'Company Update'); // Category / Tag
        $content     = trim($_POST['content'] ?? '');
        $button_text = trim($_POST['button_text'] ?? 'Read More');
        $button_link = trim($_POST['button_link'] ?? '');
        $image_url   = trim($_POST['existing_image'] ?? 'images/novel-covid19.jpg');

        try {
            $uploaded = handle_image_upload('news_image', 'images/');
            if ($uploaded) {
                $image_url = $uploaded;
            }
        } catch (Exception $e) {
            $error = "Image upload note: " . $e->getMessage();
        }

        if (empty($title)) {
            $error = "News post title is required.";
        } elseif (empty($content)) {
            $error = "News post description or article content is required.";
        } else {
            try {
                if ($post_id > 0) {
                    // Update existing post
                    $up = $pdo->prepare("
                        UPDATE page_sections SET 
                            title = ?, subtitle = ?, content = ?, image_url = ?, button_text = ?, button_link = ?, updated_at = NOW()
                        WHERE id = ? AND page_slug = 'resources'
                    ");
                    $up->execute([$title, $subtitle, $content, $image_url, $button_text, $button_link, $post_id]);
                    $msg = "News post '{$title}' successfully updated.";
                } else {
                    // Insert new post
                    $sec_key = 'article_' . time() . '_' . rand(100, 999);
                    $ins = $pdo->prepare("
                        INSERT INTO page_sections (page_slug, section_key, title, subtitle, content, image_url, button_text, button_link, updated_at)
                        VALUES ('resources', ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $ins->execute([$sec_key, $title, $subtitle, $content, $image_url, $button_text, $button_link]);
                    $msg = "New article '{$title}' successfully published to the website.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// 3. Handle Update Banner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_banner') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = "CSRF verification failed.";
    } else {
        $b_title   = trim($_POST['banner_title'] ?? 'Newsroom');
        $b_sub     = trim($_POST['banner_content'] ?? 'Get more information on Textile Innovation & Business Updates');
        $b_img_url = trim($_POST['existing_banner_image'] ?? 'images/manufacture.jpg');

        try {
            $uploaded_banner = handle_image_upload('banner_image', 'images/');
            if ($uploaded_banner) {
                $b_img_url = $uploaded_banner;
            }
        } catch (Exception $e) {
            $error = "Banner upload error: " . $e->getMessage();
        }

        try {
            $check = $pdo->query("SELECT id FROM page_sections WHERE page_slug = 'resources' AND section_key = 'banner' LIMIT 1")->fetch();
            if ($check) {
                $up = $pdo->prepare("UPDATE page_sections SET title = ?, content = ?, image_url = ?, updated_at = NOW() WHERE id = ?");
                $up->execute([$b_title, $b_sub, $b_img_url, $check['id']]);
            } else {
                $ins = $pdo->prepare("INSERT INTO page_sections (page_slug, section_key, title, content, image_url, updated_at) VALUES ('resources', 'banner', ?, ?, ?, NOW())");
                $ins->execute([$b_title, $b_sub, $b_img_url]);
            }
            $msg = "Newsroom banner settings updated successfully.";
        } catch (Exception $e) {
            $error = "Banner database error: " . $e->getMessage();
        }
    }
}

// Fetch all news posts
$news_posts = $pdo->query("
    SELECT * FROM page_sections 
    WHERE page_slug = 'resources' AND section_key != 'banner' 
    ORDER BY id DESC
")->fetchAll();

// Fetch banner
$banner = get_section('resources', 'banner');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News & Business Updates - NYTIL Operations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?php echo SITE_URL; ?>/images/nytil-logo.png">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', system-ui, sans-serif; }
        .news-card { border-radius: 12px; border: 1px solid #e2e8f0; transition: box-shadow .2s; height: 100%; display: flex; flex-direction: column; }
        .news-card:hover { box-shadow: 0 6px 18px rgba(0,0,0,0.08); }
        .news-thumb { height: 190px; object-fit: cover; width: 100%; border-top-left-radius: 12px; border-top-right-radius: 12px; background: #e2e8f0; }
        .category-badge { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- SIDEBAR -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN -->
        <div class="col-md-9 col-lg-10 p-4">
            <!-- HEADER -->
            <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom flex-wrap gap-2">
                <div>
                    <h3 class="fw-bold text-dark mb-0"><i class="fas fa-newspaper text-danger me-2"></i>News, Articles & Business Updates</h3>
                    <small class="text-muted">Publish, modify, or remove news posts and announcements displayed on the public Newsroom</small>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#addNewsModal">
                        <i class="fas fa-plus me-1"></i> Add New News Post
                    </button>
                    <button class="btn btn-outline-secondary fw-semibold" data-bs-toggle="modal" data-bs-target="#bannerModal">
                        <i class="fas fa-image me-1"></i> Edit Newsroom Banner
                    </button>
                    <a href="<?php echo SITE_URL; ?>/resources.php" target="_blank" class="btn btn-outline-primary fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i> View Live Newsroom
                    </a>
                </div>
            </div>

            <!-- ALERTS -->
            <?php if (!empty($msg)): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo e($msg); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?php echo e($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- STATS & SEARCH BAR -->
            <div class="card p-3 mb-4 border-0 shadow-sm" style="border-radius:12px;">
                <div class="row g-3 align-items-center">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-danger rounded-pill px-3 py-2 fs-6"><?php echo count($news_posts); ?></span>
                            <span class="text-dark fw-bold">Published News Articles & Updates</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="newsSearchInput" class="form-control border-start-0" placeholder="Filter articles by title or category...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- NEWS POSTS GRID -->
            <?php if (!empty($news_posts)): ?>
                <div class="row g-4" id="newsGrid">
                    <?php foreach ($news_posts as $post): ?>
                        <div class="col-md-6 col-xl-4 news-item" 
                             data-title="<?php echo strtolower(e($post['title'])); ?>" 
                             data-cat="<?php echo strtolower(e($post['subtitle'] ?? '')); ?>">
                            <div class="card news-card shadow-sm bg-white">
                                <!-- Image Preview -->
                                <div class="position-relative">
                                    <img src="<?php echo SITE_URL . '/' . e(!empty($post['image_url']) ? $post['image_url'] : 'images/novel-covid19.jpg'); ?>" 
                                         alt="<?php echo e($post['title']); ?>" 
                                         class="news-thumb">
                                    <span class="badge bg-danger position-absolute top-0 end-0 m-3 shadow-sm category-badge">
                                        <?php echo e(!empty($post['subtitle']) ? $post['subtitle'] : 'Company Update'); ?>
                                    </span>
                                </div>
                                
                                <div class="card-body d-flex flex-column p-4">
                                    <h5 class="fw-bold text-dark mb-2"><?php echo e($post['title']); ?></h5>
                                    <p class="text-muted small mb-3 flex-grow-1" style="line-height: 1.6;">
                                        <?php echo e(mb_strimwidth($post['content'] ?? '', 0, 160, '...')); ?>
                                    </p>

                                    <?php if (!empty($post['button_link'])): ?>
                                        <div class="mb-3">
                                            <a href="<?php echo e($post['button_link']); ?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">
                                                <i class="fas fa-link me-1"></i> <?php echo e(!empty($post['button_text']) ? $post['button_text'] : 'Read More'); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="far fa-clock me-1"></i> <?php echo date('M d, Y', strtotime($post['updated_at'] ?? 'now')); ?>
                                        </small>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-sm btn-outline-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#editNewsModal<?php echo $post['id']; ?>" title="Edit Post">
                                                <i class="fas fa-edit me-1"></i> Edit
                                            </button>
                                            <form method="POST" action="news.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this news post?');">
                                                <input type="hidden" name="action" value="delete_news">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Post">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- EDIT MODAL FOR POST #<?php echo $post['id']; ?> -->
                        <div class="modal fade" id="editNewsModal<?php echo $post['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form method="POST" action="news.php" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="save_news">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <input type="hidden" name="existing_image" value="<?php echo e($post['image_url']); ?>">

                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-danger"></i>Edit News Post</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label class="form-label fw-semibold">Article / Post Title <span class="text-danger">*</span></label>
                                                    <input type="text" name="title" class="form-control" value="<?php echo e($post['title']); ?>" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Category / Tag</label>
                                                    <input type="text" name="subtitle" class="form-control" value="<?php echo e($post['subtitle'] ?? 'Company Update'); ?>" placeholder="e.g. Press Release, Innovation">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Article Content / Description <span class="text-danger">*</span></label>
                                                    <textarea name="content" class="form-control" rows="5" required><?php echo e($post['content']); ?></textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Action Button / Link Text</label>
                                                    <input type="text" name="button_text" class="form-control" value="<?php echo e(!empty($post['button_text']) ? $post['button_text'] : 'Read More'); ?>" placeholder="e.g. Read Guidance, Watch Video">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Destination URL / External Link</label>
                                                    <input type="text" name="button_link" class="form-control" value="<?php echo e($post['button_link'] ?? ''); ?>" placeholder="https://... or about.php">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Change Featured Image</label>
                                                    <input type="file" name="news_image" class="form-control" accept="image/*">
                                                    <small class="text-muted">Leave empty to keep existing image</small>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold d-block">Current Image Preview</label>
                                                    <img src="<?php echo SITE_URL . '/' . e(!empty($post['image_url']) ? $post['image_url'] : 'images/novel-covid19.jpg'); ?>" 
                                                         alt="Preview" style="height: 70px; border-radius: 6px; border: 1px solid #dee2e6; object-fit: cover;">
                                                    <small class="text-muted d-block mt-1"><code><?php echo e($post['image_url']); ?></code></small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary fw-bold"><i class="fas fa-save me-1"></i> Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card p-5 text-center bg-white shadow-sm border-0" style="border-radius:12px;">
                    <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                    <h5 class="fw-bold text-dark">No News Posts Found</h5>
                    <p class="text-muted mb-3">Get started by publishing your first business news article, press release, or update.</p>
                    <div>
                        <button class="btn btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#addNewsModal">
                            <i class="fas fa-plus me-1"></i> Add First News Post
                        </button>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- MODAL: ADD NEW POST -->
<div class="modal fade" id="addNewsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="news.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_news">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="post_id" value="0">
                <input type="hidden" name="existing_image" value="images/novel-covid19.jpg">

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Publish New News Post</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Article / Post Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Nytil Unveils Eco-Friendly Cotton Fabric Line" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Category / Tag</label>
                            <input type="text" name="subtitle" class="form-control" placeholder="e.g. Press Release, Corporate News, Innovation" value="Company Update">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Article Content / Description <span class="text-danger">*</span></label>
                            <textarea name="content" class="form-control" rows="5" placeholder="Write full article description, event summary, or announcement..." required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Action Button / Link Text</label>
                            <input type="text" name="button_text" class="form-control" value="Read More" placeholder="e.g. Read Article, Watch Video">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Destination URL / External Link (Optional)</label>
                            <input type="text" name="button_link" class="form-control" placeholder="https://youtube.com/... or about.php">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Featured Image</label>
                            <input type="file" name="news_image" class="form-control" accept="image/*">
                            <small class="text-muted">Choose a featured image to represent this news article on the website.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold"><i class="fas fa-paper-plane me-1"></i> Publish Post</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: EDIT BANNER -->
<div class="modal fade" id="bannerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="news.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_banner">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="existing_banner_image" value="<?php echo e(!empty($banner['image_url']) ? $banner['image_url'] : 'images/manufacture.jpg'); ?>">

                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-image me-2 text-danger"></i>Edit Newsroom Banner</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Banner Headline</label>
                        <input type="text" name="banner_title" class="form-control" value="<?php echo e(!empty($banner['title']) ? $banner['title'] : 'Newsroom'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Banner Subtitle / Statement</label>
                        <input type="text" name="banner_content" class="form-control" value="<?php echo e(!empty($banner['content']) ? $banner['content'] : 'Get more information on Textile Innovation & Business Updates'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Change Banner Image</label>
                        <input type="file" name="banner_image" class="form-control" accept="image/*">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold d-block">Current Banner Preview</label>
                        <img src="<?php echo SITE_URL . '/' . e(!empty($banner['image_url']) ? $banner['image_url'] : 'images/manufacture.jpg'); ?>" 
                             alt="Banner" style="max-height: 90px; border-radius: 6px; width: 100%; object-fit: cover;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold"><i class="fas fa-save me-1"></i> Save Banner</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Search Filter
    document.getElementById('newsSearchInput')?.addEventListener('input', function (e) {
        const query = e.target.value.toLowerCase().trim();
        document.querySelectorAll('.news-item').forEach(item => {
            const title = item.getAttribute('data-title') || '';
            const cat = item.getAttribute('data-cat') || '';
            if (title.includes(query) || cat.includes(query)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });
</script>
</body>
</html>
