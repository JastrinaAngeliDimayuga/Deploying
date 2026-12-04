<?php

// db.php is in the project root, two folders above this file
require_once dirname(__DIR__, 2) . '/db.php';

// Who is logged in? (set by the login page)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId === 0) {
    echo '<p>Please <a href="login.php">log in</a> to see your portfolio.</p>';
    return;
}

// Path as the browser sees it (the page is loaded through dashboard.php in the root)
$portfolioCss = 'assets/css/portfolio.css';

$artist = [
    'name'      => 'Artist Name',
    'username'  => '@username',
    'tags'      => 'Chibi, Pixel Art, Fullbody',
    'followers' => 0,
    'orders'    => 0,
    'rating'    => 0.0,
    'avatar'    => 'assets/img/avatar.png',
];

$filters = [
    'All',
    'Chibi',
    'Pixel Art',
    'Fullbody'
];

function pf_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

/* ---------- Handle the upload (the form posts to this same page) ---------- */

$uploadStatus = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pf_upload'])) {

    $uploadStatus = 'error';
    $savedFile    = null;

    try {
        $title       = trim($_POST['title'] ?? '');
        $category    = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($title === '' || mb_strlen($title) > 120) {
            throw new RuntimeException('invalid title');
        }

        if (!in_array($category, array_diff($filters, ['All']), true)) {
            throw new RuntimeException('invalid category');
        }

        if (!isset($_FILES['artwork'])) {
            throw new RuntimeException('no file received (check post_max_size in php.ini)');
        }

        if ($_FILES['artwork']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('upload error code ' . $_FILES['artwork']['error']);
        }

        if ($_FILES['artwork']['size'] > 10 * 1024 * 1024) {
            throw new RuntimeException('file larger than 10 MB');
        }

        // Check the real file type, not just the file name
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['artwork']['tmp_name']);

        if (!isset($allowedTypes[$mime])) {
            throw new RuntimeException('file type not allowed: ' . $mime);
        }

        // Images are saved in the project root: Artify_Deployment/uploads/artworks
        $folder = dirname(__DIR__, 2) . '/uploads/artworks';

        if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
            throw new RuntimeException('could not create uploads folder');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];

        if (!move_uploaded_file($_FILES['artwork']['tmp_name'], $folder . '/' . $fileName)) {
            throw new RuntimeException('could not save the file');
        }

        $savedFile = $folder . '/' . $fileName;

        $stmt = db()->prepare(
            'INSERT INTO artworks (user_id, title, category, description, image_path)
             VALUES (:user_id, :title, :category, :description, :image_path)'
        );

        $stmt->execute([
            ':user_id'     => $userId,
            ':title'       => $title,
            ':category'    => $category,
            ':description' => $description,
            ':image_path'  => 'uploads/artworks/' . $fileName,
        ]);

        $uploadStatus = 'success';

    } catch (Throwable $e) {
        // Remove the image if the database insert failed
        if ($savedFile && is_file($savedFile)) {
            @unlink($savedFile);
        }

        error_log('portfolio upload: ' . $e->getMessage());
    }
}

/* ---------- Handle edit and delete ---------- */

$actionStatus  = '';
$actionMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pf_action'])) {

    $newFile = null;

    try {
        $action = $_POST['pf_action'];
        $id     = (int) ($_POST['id'] ?? 0);

        // Only finds the artwork if it belongs to this user
        $find = db()->prepare(
            'SELECT image_path FROM artworks WHERE id = :id AND user_id = :user_id'
        );
        $find->execute([':id' => $id, ':user_id' => $userId]);
        $imagePath = $find->fetchColumn();

        if ($imagePath === false) {
            throw new RuntimeException('artwork not found');
        }

        if ($action === 'delete') {

            db()->prepare('DELETE FROM artworks WHERE id = :id AND user_id = :user_id')
                ->execute([':id' => $id, ':user_id' => $userId]);

            $file = dirname(__DIR__, 2) . '/uploads/artworks/' . basename($imagePath);

            if (is_file($file)) {
                @unlink($file);
            }

            $actionMessage = 'Artwork deleted.';

        } elseif ($action === 'edit') {

            $title       = trim($_POST['title'] ?? '');
            $category    = trim($_POST['category'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if ($title === '' || mb_strlen($title) > 120
                || !in_array($category, array_diff($filters, ['All']), true)) {
                throw new RuntimeException('invalid input');
            }

            $newPath = $imagePath;
            $upload  = $_FILES['artwork'] ?? null;

            // A new image is optional
            if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {

                if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 10 * 1024 * 1024) {
                    throw new RuntimeException('bad image upload');
                }

                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

                if (!isset($allowedTypes[$mime])) {
                    throw new RuntimeException('file type not allowed: ' . $mime);
                }

                $name   = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
                $target = dirname(__DIR__, 2) . '/uploads/artworks/' . $name;

                if (!move_uploaded_file($upload['tmp_name'], $target)) {
                    throw new RuntimeException('could not save the file');
                }

                $newFile = $target;
                $newPath = 'uploads/artworks/' . $name;
            }

            db()->prepare(
                'UPDATE artworks
                 SET title = :title, category = :category,
                     description = :description, image_path = :image_path
                 WHERE id = :id AND user_id = :user_id'
            )->execute([
                ':user_id'     => $userId,
                ':title'       => $title,
                ':category'    => $category,
                ':description' => $description,
                ':image_path'  => $newPath,
                ':id'          => $id,
            ]);

            // Remove the old image once the new one is saved
            if ($newFile) {
                $oldFile = dirname(__DIR__, 2) . '/uploads/artworks/' . basename($imagePath);

                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }

                $newFile = null;
            }

            $actionMessage = 'Artwork updated.';

        } else {
            throw new RuntimeException('unknown action');
        }

        $actionStatus = 'success';

    } catch (Throwable $e) {
        if ($newFile && is_file($newFile)) {
            @unlink($newFile);
        }

        error_log('portfolio action: ' . $e->getMessage());
        $actionStatus  = 'error';
        $actionMessage = 'Something went wrong. Please try again.';
    }
}

/* ---------- Load artworks (after any changes, so they show) ---------- */

$artworks = [];

try {
    $stmt = db()->prepare(
        'SELECT id, title, category, description, image_path AS image, likes
         FROM artworks
         WHERE user_id = :user_id
         ORDER BY created_at DESC'
    );
    $stmt->execute([':user_id' => $userId]);
    $artworks = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log($e->getMessage());
}

?>

<link rel="stylesheet" href="<?= pf_escape($portfolioCss) ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/' . $portfolioCss) ?: time() ?>">

<div class="portfolio">

<?php if ($uploadStatus === 'success'): ?>
    <div class="pf-notice pf-notice-success" id="pfNotice">
        <i class="fa-solid fa-circle-check"></i>
        Artwork uploaded successfully.
    </div>
<?php elseif ($uploadStatus === 'error'): ?>
    <div class="pf-notice pf-notice-error" id="pfNotice">
        <i class="fa-solid fa-circle-exclamation"></i>
        The artwork could not be uploaded. Please try again.
    </div>
<?php elseif ($actionStatus !== ''): ?>
    <div class="pf-notice pf-notice-<?= pf_escape($actionStatus) ?>" id="pfNotice">
        <?= pf_escape($actionMessage) ?>
    </div>
<?php endif; ?>

<div class="pf-head">

    <div>
        <h1>Portfolio</h1>
        <p>Show your best work to clients.</p>
    </div>

</div>


<section class="pf-profile">

    <div class="pf-banner"></div>

    <div class="pf-profile-body">

        <img
            src="<?= pf_escape($artist['avatar']) ?>"
            alt="Artist Avatar"
            class="pf-avatar"
            onerror="this.style.visibility='hidden'"
        >

        <div class="pf-who">
            <strong><?= pf_escape($artist['name']) ?></strong>
            <span>
                <?= pf_escape($artist['username']) ?>
                &middot;
                <?= pf_escape($artist['tags']) ?>
            </span>
        </div>

        <div class="pf-stats">

            <div>
                <b><?= str_pad((string) $artist['followers'], 3, '0', STR_PAD_LEFT) ?></b>
                <small>Followers</small>
            </div>

            <div>
                <b><?= str_pad((string) $artist['orders'], 3, '0', STR_PAD_LEFT) ?></b>
                <small>Orders</small>
            </div>

            <div>
                <b><?= number_format((float) $artist['rating'], 1) ?></b>
                <small>Rating</small>
            </div>

        </div>

    </div>

</section>

<div class="pf-toolbar">

    <div class="pf-filters" id="pfFilters">

        <?php foreach ($filters as $i => $filter): ?>
            <button
                type="button"
                class="pf-chip<?= $i === 0 ? ' active' : '' ?>"
                data-filter="<?= pf_escape($filter) ?>"
            >
                <?= pf_escape($filter) ?>
            </button>
        <?php endforeach; ?>

    </div>

    <span class="pf-count">
        <span id="pfCount"><?= count($artworks) ?></span>
        artworks
    </span>

</div>


<div class="pf-grid" id="pfGrid">

    <!-- Upload Artwork Card -->
    <button type="button" class="pf-upload" data-pf-upload>
        <i class="fa-solid fa-arrow-up-from-bracket"></i>
        <span>Upload artwork</span>
    </button>

    <?php foreach ($artworks as $artwork): ?>

        <article class="pf-card" data-category="<?= pf_escape($artwork['category']) ?>">

            <div class="pf-thumb">
                <img
                    src="<?= pf_escape($artwork['image']) ?>"
                    alt="<?= pf_escape($artwork['title']) ?>"
                    loading="lazy"
                >

                <div class="pf-card-actions">
                    <button type="button" class="pf-icon-btn pf-edit"
                        aria-label="Edit artwork" title="Edit"
                        data-id="<?= (int) $artwork['id'] ?>"
                        data-title="<?= pf_escape($artwork['title']) ?>"
                        data-category="<?= pf_escape($artwork['category']) ?>"
                        data-description="<?= pf_escape($artwork['description']) ?>"
                        data-image="<?= pf_escape($artwork['image']) ?>">
                        <i class="fa-solid fa-pen"></i>
                    </button>

                    <button type="button" class="pf-icon-btn pf-icon-danger pf-delete"
                        aria-label="Delete artwork" title="Delete"
                        data-id="<?= (int) $artwork['id'] ?>"
                        data-title="<?= pf_escape($artwork['title']) ?>">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </div>

            <div class="pf-meta">

                <strong><?= pf_escape($artwork['title']) ?></strong>

                <div>
                    <small><?= pf_escape($artwork['category']) ?></small>

                    <span class="pf-likes">
                        <i class="fa-regular fa-heart"></i>
                        <?= str_pad((string) $artwork['likes'], 3, '0', STR_PAD_LEFT) ?>
                    </span>
                </div>

            </div>

        </article>

    <?php endforeach; ?>

</div>

</div><!-- /.portfolio -->


<!-- Upload Artwork Modal -->
<div class="pf-modal" id="pfModal" role="dialog" aria-modal="true"
    aria-labelledby="pfModalTitle" aria-hidden="true">

    <div class="pf-modal-box">

        <div class="pf-modal-head">
            <div>
                <small>Portfolio</small>
                <h2 id="pfModalTitle">Upload artwork</h2>
            </div>

            <button type="button" class="pf-modal-close" id="pfModalClose" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- action="" posts back to this same page, so no separate upload file is needed -->
        <form id="pfUploadForm" action="" method="post"
            enctype="multipart/form-data" novalidate>

            <input type="hidden" name="pf_upload" value="1">

            <div class="pf-modal-body">

                <div class="pf-error" id="pfError"></div>

                <!-- Drop zone -->
                <div class="pf-drop" id="pfDrop" tabindex="0" role="button"
                    aria-label="Choose an artwork image">

                    <div class="pf-drop-hint">
                        <i class="fa-regular fa-image"></i>
                        <b>Drag &amp; drop your artwork here</b>
                        <span>or click to browse &middot; JPG, PNG, WEBP, GIF &middot; max 10 MB</span>
                    </div>

                    <img id="pfPreview" alt="Artwork preview">

                    <button type="button" class="pf-drop-remove" id="pfRemoveFile"
                        aria-label="Remove image">
                        <i class="fa-solid fa-trash"></i>
                    </button>

                    <input type="file" id="pfFile" name="artwork"
                        accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                </div>

                <div class="pf-file-name" id="pfFileName"></div>

                <div class="pf-fields">

                    <div class="pf-field">
                        <label for="pfTitle">Title</label>
                        <input type="text" id="pfTitle" name="title"
                            maxlength="120" placeholder="Artwork title" required>
                    </div>

                    <div class="pf-field">
                        <label for="pfCategory">Category</label>
                        <select id="pfCategory" name="category" required>
                            <option value="">Select category</option>
                            <?php foreach ($filters as $filter): ?>
                                <?php if ($filter === 'All') continue; ?>
                                <option value="<?= pf_escape($filter) ?>">
                                    <?= pf_escape($filter) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="pf-field">
                        <label for="pfDesc">Description</label>
                        <textarea id="pfDesc" name="description" maxlength="500"
                            placeholder="Optional description"></textarea>
                    </div>

                </div>

                <div class="pf-modal-actions">
                    <button type="button" class="pf-btn pf-btn-ghost" id="pfCancel">
                        Cancel
                    </button>

                    <button type="submit" class="pf-btn pf-btn-primary" id="pfSubmit">
                        <i class="fa-solid fa-arrow-up-from-bracket"></i>
                        Upload
                    </button>
                </div>

            </div>

        </form>

    </div>
</div>


<!-- Edit Artwork Modal -->
<div class="pf-modal" id="pfEditModal" role="dialog" aria-modal="true"
    aria-labelledby="pfEditHeading">

    <div class="pf-modal-box">

        <div class="pf-modal-head">
            <div>
                <small>Portfolio</small>
                <h2 id="pfEditHeading">Edit artwork</h2>
            </div>

            <button type="button" class="pf-modal-close" data-pf-close aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="pfEditForm" action="" method="post" enctype="multipart/form-data">

            <input type="hidden" name="pf_action" value="edit">
            <input type="hidden" name="id">

            <div class="pf-modal-body">

                <div class="pf-edit-image">
                    <img id="pfEditPreview" alt="Current artwork">

                    <div>
                        <button type="button" class="pf-btn pf-btn-ghost" id="pfReplace">
                            <i class="fa-regular fa-image"></i> Replace image
                        </button>
                        <p class="pf-file-name pf-file-name-edit" id="pfEditFileName"></p>
                    </div>

                    <input type="file" name="artwork" id="pfEditFile"
                        accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                </div>

                <div class="pf-fields">

                    <div class="pf-field">
                        <label for="pfEditTitle">Title</label>
                        <input type="text" id="pfEditTitle" name="title" maxlength="120" required>
                    </div>

                    <div class="pf-field">
                        <label for="pfEditCategory">Category</label>
                        <select id="pfEditCategory" name="category" required>
                            <?php foreach (array_diff($filters, ['All']) as $filter): ?>
                                <option value="<?= pf_escape($filter) ?>"><?= pf_escape($filter) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="pf-field">
                        <label for="pfEditDesc">Description</label>
                        <textarea id="pfEditDesc" name="description" maxlength="500"></textarea>
                    </div>

                </div>

                <div class="pf-modal-actions">
                    <button type="button" class="pf-btn pf-btn-ghost" data-pf-close>Cancel</button>
                    <button type="submit" class="pf-btn pf-btn-primary">Save changes</button>
                </div>

            </div>

        </form>

    </div>
</div>


<!-- Delete Artwork Modal -->
<div class="pf-modal" id="pfDeleteModal" role="dialog" aria-modal="true"
    aria-labelledby="pfDeleteHeading">

    <div class="pf-modal-box pf-modal-small">

        <div class="pf-modal-head">
            <h2 id="pfDeleteHeading">Delete artwork?</h2>

            <button type="button" class="pf-modal-close" data-pf-close aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="" method="post" id="pfDeleteForm">

            <input type="hidden" name="pf_action" value="delete">
            <input type="hidden" name="id">

            <div class="pf-modal-body">

                <p class="pf-delete-text">
                    <b id="pfDeleteName"></b> will be permanently removed.
                </p>

                <div class="pf-modal-actions">
                    <button type="button" class="pf-btn pf-btn-ghost" data-pf-close>Cancel</button>
                    <button type="submit" class="pf-btn pf-btn-danger">
                        <i class="fa-solid fa-trash"></i> Delete
                    </button>
                </div>

            </div>

        </form>

    </div>
</div>


<script>
(function () {

    // Prevent "resubmit form" when the page is refreshed after an upload
    if (window.history.replaceState) {
        window.history.replaceState(null, '', window.location.href);
    }


    /* ---------- Notice ---------- */

    const notice = document.getElementById('pfNotice');

    if (notice) {
        setTimeout(() => notice.remove(), 4000);
    }


    /* ---------- Filters ---------- */

    const chips = document.querySelectorAll('.pf-chip');
    const cards = document.querySelectorAll('.pf-card');
    const count = document.getElementById('pfCount');

    chips.forEach(chip => {

        chip.addEventListener('click', () => {

            chips.forEach(item => item.classList.remove('active'));
            chip.classList.add('active');

            const filter = chip.dataset.filter;
            let total = 0;

            cards.forEach(card => {

                const show =
                    filter === 'All' ||
                    card.dataset.category === filter;

                card.style.display = show ? '' : 'none';

                if (show) {
                    total++;
                }

            });

            count.textContent = total;

        });

    });


    /* ---------- Upload artwork modal ---------- */

    const modal      = document.getElementById('pfModal');
    const form       = document.getElementById('pfUploadForm');
    const openBtns   = document.querySelectorAll('[data-pf-upload]');
    const closeBtn   = document.getElementById('pfModalClose');
    const cancelBtn  = document.getElementById('pfCancel');
    const submitBtn  = document.getElementById('pfSubmit');
    const errorBox   = document.getElementById('pfError');
    const drop       = document.getElementById('pfDrop');
    const fileInput  = document.getElementById('pfFile');
    const preview    = document.getElementById('pfPreview');
    const removeBtn  = document.getElementById('pfRemoveFile');
    const fileName   = document.getElementById('pfFileName');
    const titleInput = document.getElementById('pfTitle');
    const catInput   = document.getElementById('pfCategory');

    const ALLOWED  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    const MAX_SIZE = 10 * 1024 * 1024;

    let lastOpener = null;

    function showError(message) {
        errorBox.textContent = message;
        errorBox.classList.add('show');
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.classList.remove('show');
        titleInput.classList.remove('invalid');
        catInput.classList.remove('invalid');
    }

    function clearFile() {
        fileInput.value = '';
        preview.removeAttribute('src');
        drop.classList.remove('has-image');
        fileName.textContent = '';
    }

    function openModal(opener) {
        lastOpener = opener || null;

        form.reset();
        clearFile();
        clearError();
        submitBtn.disabled = false;

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        titleInput.focus();
    }

    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

        if (lastOpener) {
            lastOpener.focus();
        }
    }

    function handleFile(file) {
        clearError();

        if (!file) {
            return;
        }

        if (!ALLOWED.includes(file.type)) {
            clearFile();
            showError('Please choose a JPG, PNG, WEBP or GIF image.');
            return;
        }

        if (file.size > MAX_SIZE) {
            clearFile();
            showError('Please choose an image under 10 MB.');
            return;
        }

        const reader = new FileReader();

        reader.onload = e => {
            preview.src = e.target.result;
            drop.classList.add('has-image');
            fileName.textContent = file.name;
        };

        reader.onerror = () => {
            clearFile();
            showError('Unable to read the selected image.');
        };

        reader.readAsDataURL(file);
    }

    openBtns.forEach(btn =>
        btn.addEventListener('click', () => openModal(btn))
    );

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('mousedown', e => {
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && modal.classList.contains('open')) {
            closeModal();
        }
    });

    drop.addEventListener('click', e => {
        if (e.target.closest('#pfRemoveFile')) {
            return;
        }
        fileInput.click();
    });

    drop.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            fileInput.click();
        }
    });

    fileInput.addEventListener('change', () => handleFile(fileInput.files[0]));

    removeBtn.addEventListener('click', e => {
        e.stopPropagation();
        clearFile();
    });

    ['dragenter', 'dragover'].forEach(evt =>
        drop.addEventListener(evt, e => {
            e.preventDefault();
            drop.classList.add('drag');
        })
    );

    ['dragleave', 'drop'].forEach(evt =>
        drop.addEventListener(evt, e => {
            e.preventDefault();
            drop.classList.remove('drag');
        })
    );

    drop.addEventListener('drop', e => {
        const file = e.dataTransfer.files[0];

        if (!file) {
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;

        handleFile(file);
    });

    form.addEventListener('submit', e => {
        clearError();

        if (!fileInput.files.length) {
            e.preventDefault();
            showError('Please choose an artwork image to upload.');
            return;
        }

        if (!titleInput.value.trim()) {
            e.preventDefault();
            titleInput.classList.add('invalid');
            showError('Please enter a title for the artwork.');
            titleInput.focus();
            return;
        }

        if (!catInput.value) {
            e.preventDefault();
            catInput.classList.add('invalid');
            showError('Please select a category.');
            catInput.focus();
            return;
        }

        submitBtn.disabled = true;
    });


    /* ---------- Edit and delete modals ---------- */

    const editModal    = document.getElementById('pfEditModal');
    const editForm     = document.getElementById('pfEditForm');
    const editPreview  = document.getElementById('pfEditPreview');
    const editFile     = document.getElementById('pfEditFile');
    const editFileName = document.getElementById('pfEditFileName');
    const deleteModal  = document.getElementById('pfDeleteModal');
    const deleteForm   = document.getElementById('pfDeleteForm');

    let currentImage = '';

    function showModal(el) {
        el.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function hideModal(el) {
        el.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.pf-edit').forEach(btn => {
        btn.addEventListener('click', () => {
            editForm.reset();
            ['id', 'title', 'category', 'description'].forEach(key => {
                editForm.elements.namedItem(key).value = btn.dataset[key];
            });
            currentImage = btn.dataset.image;
            editPreview.src = currentImage;
            editFileName.textContent = '';
            showModal(editModal);
        });
    });

    document.querySelectorAll('.pf-delete').forEach(btn => {
        btn.addEventListener('click', () => {
            deleteForm.elements.namedItem('id').value = btn.dataset.id;
            document.getElementById('pfDeleteName').textContent = btn.dataset.title;
            showModal(deleteModal);
        });
    });

    document.getElementById('pfReplace')
        .addEventListener('click', () => editFile.click());

    editFile.addEventListener('change', () => {
        const file = editFile.files[0];

        if (!file || !ALLOWED.includes(file.type) || file.size > MAX_SIZE) {
            editFile.value = '';
            editPreview.src = currentImage;
            editFileName.textContent = file ? 'Use a JPG, PNG, WEBP or GIF under 10 MB.' : '';
            return;
        }

        editPreview.src = URL.createObjectURL(file);
        editFileName.textContent = file.name;
    });

    [editModal, deleteModal].forEach(el => {
        el.addEventListener('mousedown', e => {
            if (e.target === el) {
                hideModal(el);
            }
        });

        el.querySelectorAll('[data-pf-close]').forEach(btn =>
            btn.addEventListener('click', () => hideModal(el))
        );

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && el.classList.contains('open')) {
                hideModal(el);
            }
        });
    });

})();
</script>