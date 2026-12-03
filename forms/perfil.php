<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('SHIZEN_CLIENTE_SESSION');
    session_start();
}
if (empty($_SESSION['id_usuario'])) {
    header('Location: ../index.php?login_redirect=forms%2Fperfil.php#login');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../clases/Perfil.php';
require_once __DIR__ . '/../funciones/funciones.php';

$userId = (int)($_SESSION['id_usuario'] ?? 0);

$nombrePerfil = trim(($_SESSION['usuario_nombre'] ?? '') . ' ' . ($_SESSION['usuario_apellido'] ?? ''));
$correoPerfil = $_SESSION['usuario_email'] ?? '';
$avatarFiles = glob(__DIR__ . '/../assets/Perfil/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [];
$defaultAvatar = $avatarFiles ? 'assets/Perfil/' . basename($avatarFiles[0]) : '';
$avatarPerfil = $_SESSION['usuario_avatar'] ?? $defaultAvatar;

$profileData = Perfil::obtenerDatos($userId);
$orders = $profileData['orders'];
$reviews = $profileData['reviews'];
foreach ($reviews as &$r) $r['logo_url'] = resolverImagenUrl($r['logo_url'] ?? '');
unset($r);

$businesses = $profileData['businesses'];
foreach ($businesses as &$b) $b['logo_url'] = resolverImagenUrl($b['logo_url'] ?? '');
unset($b);

$dishes = $profileData['dishes'];
foreach ($dishes as &$d) $d['imagen_url'] = resolverImagenUrl($d['imagen_url'] ?? '');
unset($d);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mi perfil | Shizen</title>
    <base href="../">
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="css/styles.css?v=20261130-central-report" />
    <link rel="stylesheet" href="css/nav.css?v=20260930-ingreso-icon-1" />
    <link rel="stylesheet" href="css/pages.css" />
    <link rel="stylesheet" href="css/modals.css?v=20261124-modal-1" />
    <link rel="stylesheet" href="css/perfil.css?v=20261124-fav-btn-1" />
</head>

<body>
    <header id="navigation">
        <?php include __DIR__ . '/navegacion.php'; ?>
    </header>

    <main id="app-content">
        <div class="view active" id="view-user-profile">
            <div class="profile-page">
                <div class="profile-banner profile-banner--user">
                    <?php $volverHref = 'index.php'; $volverClass = 'profile-back'; $volverLabel = 'Volver al inicio'; include __DIR__ . '/boton_volver.php'; ?>
                    <div class="profile-banner-overlay"></div>
                </div>
                <div class="profile-header-wrap">
                    <div class="profile-avatar-ring profile-avatar-ring--user">
                        <div class="profile-avatar" id="uprofileEmoji">
                            <?php if ($avatarPerfil !== ''): ?>
                            <img src="<?= htmlspecialchars($avatarPerfil, ENT_QUOTES, 'UTF-8') ?>"
                                alt="Avatar de perfil">
                            <?php else: ?>
                            <span aria-hidden="true">&#128100;</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-meta">
                        <div class="profile-name-row">
                            <h1 class="profile-name" id="uprofileName">
                                <?= htmlspecialchars($nombrePerfil ?: 'Mi cuenta', ENT_QUOTES, 'UTF-8') ?></h1>
                            <span class="profile-badge">&#128100; Usuario</span>
                        </div>
                        <div class="profile-handle" id="uprofileEmail">
                            <?= htmlspecialchars($correoPerfil, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="profile-handle" id="uprofileJoined" style="margin-top:2px">&#127807; Cliente Shizen
                        </div>
                        <p class="profile-bio" id="uprofileBio" style="display:none"></p>
                        <div class="profile-links" id="uprofileLinks"></div>
                        <div class="uprofile-quick-links">
                        </div>
                    </div>
                    <button class="btn-follow profile-edit-button" type="button"
                        onclick="openEditProfileModal()">&#9998; Editar perfil</button>
                </div>

                <div class="profile-stats-bar">
                    <div class="profile-stat">
                        <div class="profile-stat-num" id="ustatPurchases"><?= count($orders) ?></div>
                        <div class="profile-stat-label">Pedidos</div>
                    </div>
                    <div class="profile-stat">
                        <div class="profile-stat-num" id="ustatReviews"><?= count($reviews) ?></div>
                        <div class="profile-stat-label">Reseñas</div>
                    </div>
                    <div class="profile-stat">
                        <div class="profile-stat-num" id="ustatFollowing"><?= count($businesses) + count($dishes) ?>
                        </div>
                        <div class="profile-stat-label">Favoritos</div>
                    </div>
                </div>

                <div class="profile-tabs-wrap">
                    <div class="profile-tabs">
                        <button class="profile-tab active" data-section="purchases" type="button"
                            onclick="openUprofileSection('purchases', this)">🧾 Facturas</button>
                        <button class="profile-tab" data-section="reviews" type="button"
                            onclick="openUprofileSection('reviews', this)">&#11088; Reseñas</button>
                        <button class="profile-tab" data-section="following" type="button"
                            onclick="openUprofileSection('following', this)"><?php include __DIR__ . '/icono_corazon.php'; ?>
                            Favoritos</button>
                    </div>
                </div>

                <div class="profile-tab-content active" id="uprofile-purchases">
                    <div class="profile-section">
                        <?php if ($orders): ?>
                        <div class="orders-list" style="display:grid;gap:12px;">
                            <?php foreach ($orders as $order): ?>
                            <a class="order-card" href="php/factura.php?id=<?= (int)$order['id_pedido'] ?>"
                                style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;text-decoration:none;color:inherit;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                                <div>
                                    <strong style="color:#1b3a1d;display:block;">Pedido #<?= (int)$order['id_pedido'] ?>
                                        · <?= htmlspecialchars($order['negocio_nombre'] ?? 'Shizen') ?></strong>
                                    <small
                                        style="color:#6b7280;"><?= htmlspecialchars($order['descripcion'] ?? '') ?></small>
                                </div>
                                <div style="text-align:right;">
                                    <span
                                        style="font-weight:700;color:#16a34a;display:block;"><?= htmlspecialchars($order['entrega_estado'] === 'en camino' ? 'Ver factura' : $order['estado']) ?></span>
                                    <small
                                        style="color:#9ca3af;"><?= htmlspecialchars($order['fecha_creacion'] ?? '') ?></small>
                                </div>
                            </a>
                            <?php endforeach; unset($order); ?>
                        </div>
                        <?php else: ?>
                        <div class="uprofile-empty" id="upurchasesEmpty">
                            <div class="uprofile-empty-icon">&#128722;</div>
                            <p>Aún no has realizado pedidos.</p>
                            <a class="btn-primary-full" href="index.php">Explorar platos y restaurantes</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="profile-tab-content" id="uprofile-reviews">
                    <div class="profile-section">
                        <?php if ($reviews): ?>
                        <div class="reviews-list" style="display:grid;gap:12px;">
                            <?php foreach ($reviews as $rev): ?>
                            <div class="review-card"
                                style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 18px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                                <div
                                    style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                                    <strong
                                        style="color:#1b3a1d;"><?= htmlspecialchars($rev['negocio_nombre']) ?></strong>
                                    <span style="color:#f59e0b;font-weight:700;">&#9733;
                                        <?= (int)$rev['puntuacion'] ?>/5</span>
                                </div>
                                <?php if (!empty($rev['comentario'])): ?>
                                <p style="color:#4b5563;font-size:0.95rem;margin:4px 0;">
                                    <?= htmlspecialchars($rev['comentario']) ?></p>
                                <?php endif; ?>
                                <small style="color:#9ca3af;"><?= htmlspecialchars($rev['fecha'] ?? '') ?></small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="uprofile-empty" id="ureviewsEmpty">
                            <div class="uprofile-empty-icon">&#11088;</div>
                            <p>Aún no tienes calificaciones.<br>Cuando califiques un negocio, aparecerán aquí.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="profile-tab-content" id="uprofile-following">
                    <div class="profile-section">
                        <?php if ($businesses || $dishes): ?>
                        <?php if ($businesses): ?>
                        <section aria-labelledby="fav-rest" class="fav-section" style="margin-bottom:28px;">
                            <h2 id="fav-rest" style="margin:0 0 12px;font-size:18px;font-weight:700;color:var(--ink,#14301f);">Restaurantes favoritos</h2>
                            <div class="fav-grid">
                                <?php foreach ($businesses as $b): ?>
                                <div class="fav" data-fav-card>
                                    <a class="fav-link" href="php/negocio.php?id=<?= (int)$b['id_negocio'] ?>">
                                        <span class="thumb">
                                            <img src="<?= htmlspecialchars($b['logo_url'] ?: 'assets/logo.png') ?>" alt="Logo de <?= htmlspecialchars($b['nombre']) ?>">
                                        </span>
                                        <span class="info">
                                            <h3><?= htmlspecialchars($b['nombre']) ?></h3>
                                            <p class="sub"><?php if ((float)$b['rating'] > 0): ?>
                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3 6.5 7 .8-5.2 4.8 1.5 7L12 17.5 5.7 21.1l1.5-7L2 9.3l7-.8z"/></svg>
                                                <span class="score"><?= number_format((float)$b['rating'], 1) ?></span>
                                            <?php else: ?>
                                                Sin calificaciones
                                            <?php endif; ?></p>
                                        </span>
                                    </a>
                                    <form class="fav-remove-form" method="post" action="php/favorito.php" onsubmit="return removeProfileFavorite(event, this)">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id_negocio" value="<?= (int)$b['id_negocio'] ?>">
                                        <input type="hidden" name="redirect" value="../forms/perfil.php">
                                        <button class="fav-remove-btn" type="submit" aria-label="Eliminar de favoritos" title="Eliminar de favoritos">
                                            <svg class="heart" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.3C.9 8.3 2.7 4.5 6.4 4.5c2 0 3.7 1.1 5.6 3.2 1.9-2.1 3.6-3.2 5.6-3.2 3.7 0 5.5 3.8 4 7.2C19.5 16.4 12 21 12 21z"/></svg>
                                        </button>
                                    </form>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <?php endif; ?>

                        <?php if ($dishes): ?>
                        <section aria-labelledby="fav-platos" class="fav-section">
                            <h2 id="fav-platos" style="margin:0 0 12px;font-size:18px;font-weight:700;color:var(--ink,#14301f);">Platos favoritos</h2>
                            <div class="fav-grid">
                                <?php foreach ($dishes as $d): ?>
                                <?php
                                $dishModalJson = htmlspecialchars(json_encode([
                                    "id" => (int)$d['id_menu_item'],
                                    "name" => $d['plato_nombre'],
                                    "price" => (float)$d['precio'],
                                    "restaurant" => $d['negocio_nombre'] ?: 'Shizen',
                                    "businessId" => (int)($d['id_negocio'] ?? 0),
                                    "img" => $d['imagen_url'] ?: 'assets/logo.png'
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                ?>
                                <div class="fav" data-fav-card>
                                    <a class="fav-link" href="php/categorias.php?categoria=<?= (int)($d['id_categoria'] ?? 1) ?>" onclick="event.preventDefault(); if (typeof openProductModal === 'function') openProductModal(<?= $dishModalJson ?>, false);">
                                        <span class="thumb">
                                            <img src="<?= htmlspecialchars($d['imagen_url'] ?: 'assets/logo.png') ?>" alt="Imagen de <?= htmlspecialchars($d['plato_nombre']) ?>">
                                        </span>
                                        <span class="info">
                                            <h3><?= htmlspecialchars($d['plato_nombre']) ?></h3>
                                            <p class="sub"><span class="price">$<?= number_format((float)$d['precio'], 0, ',', '.') ?></span></p>
                                        </span>
                                    </a>
                                    <form class="fav-remove-form" method="post" action="php/favorito.php" onsubmit="return removeProfileFavorite(event, this)">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id_menu_item" value="<?= (int)$d['id_menu_item'] ?>">
                                        <input type="hidden" name="id_negocio" value="<?= (int)($d['id_negocio'] ?? 0) ?>">
                                        <input type="hidden" name="redirect" value="../forms/perfil.php">
                                        <button class="fav-remove-btn" type="submit" aria-label="Eliminar de favoritos" title="Eliminar de favoritos">
                                            <svg class="heart" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.3C.9 8.3 2.7 4.5 6.4 4.5c2 0 3.7 1.1 5.6 3.2 1.9-2.1 3.6-3.2 5.6-3.2 3.7 0 5.5 3.8 4 7.2C19.5 16.4 12 21 12 21z"/></svg>
                                        </button>
                                    </form>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <?php endif; ?>
                        <?php else: ?>
                        <div class="uprofile-empty" id="ufollowingEmpty">
                            <div class="uprofile-empty-icon"><?php include __DIR__ . '/icono_corazon.php'; ?></div>
                            <p>Aún no tienes favoritos.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="modal-overlay" id="editProfileModal" onclick="handleEditProfileOverlay(event)" aria-hidden="true">
        <div class="modal-card edit-profile-card" role="dialog" aria-modal="true" aria-labelledby="editProfileTitle">
            <button class="modal-close" type="button" onclick="closeEditProfileModal()"
                aria-label="Cerrar">&#10005;</button>
            <h2 class="edit-profile-title" id="editProfileTitle">Editar perfil</h2>
            <form method="post" action="php/perfil.php" id="editProfileForm">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="avatar" id="editProfileAvatar"
                    value="<?= htmlspecialchars($avatarPerfil, ENT_QUOTES, 'UTF-8') ?>">
                <div class="edit-profile-label">Avatar</div>
                <div class="edit-emoji-picker" id="editEmojiPicker">
                    <?php foreach ($avatarFiles as $avatarFile): ?>
                    <?php $avatarPath = 'assets/Perfil/' . basename($avatarFile); ?>
                    <button class="edit-emoji-opt" type="button"
                        data-avatar="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Elegir avatar <?= htmlspecialchars(pathinfo($avatarFile, PATHINFO_FILENAME), ENT_QUOTES, 'UTF-8') ?>">
                        <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" alt="">
                    </button>
                    <?php endforeach; ?>
                </div>

                <label class="edit-profile-label" for="editProfileName">Nombre</label>
                <input class="form-input" id="editProfileName" name="nombre" type="text"
                    value="<?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Tu nombre" maxlength="100" required>

                <label class="edit-profile-label" for="editProfileLastName">Apellido</label>
                <input class="form-input" id="editProfileLastName" name="apellido" type="text"
                    value="<?= htmlspecialchars($_SESSION['usuario_apellido'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Tu apellido" maxlength="100" required>

                <label class="edit-profile-label" for="editProfileAddress">Dirección</label>
                <input class="form-input" id="editProfileAddress" name="direccion" type="text"
                    value="<?= htmlspecialchars($_SESSION['usuario_direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Dirección de entrega" maxlength="255">

                <div class="edit-profile-readonly">
                    <span>&#128274; Cuenta:
                        <strong><?= htmlspecialchars($correoPerfil, ENT_QUOTES, 'UTF-8') ?></strong></span>
                </div>

                <button class="btn-dish-pedir edit-profile-save" type="submit">Guardar cambios</button>
            </form>
        </div>
    </div>

    <div id="overlays"><?php include __DIR__ . '/modales.php'; ?></div>
    <script>
    (function() {
        var selectedAvatar = <?= json_encode($avatarPerfil) ?>;
        var modal = document.getElementById('editProfileModal');
        var picker = document.getElementById('editEmojiPicker');

        window.removeProfileFavorite = function(event, form) {
            event.preventDefault();
            var card = form.closest('[data-fav-card]');
            var section = form.closest('.fav-section');
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin'
            }).then(function(res) {
                if (!res.ok) { form.submit(); return; }
                if (card) card.remove();
                var stat = document.getElementById('ustatFollowing');
                if (stat) {
                    var n = Math.max(0, (parseInt(stat.textContent, 10) || 1) - 1);
                    stat.textContent = n;
                }
                if (section && !section.querySelector('[data-fav-card]')) {
                    section.remove();
                }
                var panel = document.getElementById('uprofile-following');
                if (panel && !panel.querySelector('[data-fav-card]')) {
                    var wrap = panel.querySelector('.profile-section');
                    if (wrap && !document.getElementById('ufollowingEmpty')) {
                        wrap.innerHTML = '<div class="uprofile-empty" id="ufollowingEmpty"><p>Aún no tienes favoritos.</p></div>';
                    }
                }
            }).catch(function() {
                form.submit();
            });
            return false;
        };

        window.openUprofileSection = function(section, button) {
            document.querySelectorAll('#view-user-profile .profile-tab-content').forEach(function(panel) {
                panel.classList.remove('active');
            });
            document.querySelectorAll('#view-user-profile .profile-tab').forEach(function(tab) {
                tab.classList.remove('active');
            });
            var panel = document.getElementById('uprofile-' + section);
            if (panel) panel.classList.add('active');
            var activeTab = button || document.querySelector('#view-user-profile .profile-tab[data-section="' +
                section + '"]');
            if (activeTab) activeTab.classList.add('active');
        };

        window.openEditProfileModal = function() {
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
        };

        window.closeEditProfileModal = function() {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
        };

        window.handleEditProfileOverlay = function(event) {
            if (event.target === modal) window.closeEditProfileModal();
        };

        var avatarInput = document.getElementById('editProfileAvatar');
        picker.addEventListener('click', function(event) {
            var option = event.target.closest('[data-avatar]');
            if (!option) return;
            selectedAvatar = option.getAttribute('data-avatar');
            avatarInput.value = selectedAvatar;
            picker.querySelectorAll('.edit-emoji-opt').forEach(function(item) {
                item.classList.remove('selected');
            });
            option.classList.add('selected');
        });

        picker.querySelectorAll('[data-avatar]').forEach(function(option) {
            if (option.getAttribute('data-avatar') === selectedAvatar) option.classList.add('selected');
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && modal.classList.contains('open')) window.closeEditProfileModal();
        });
    })();
    </script>
      <script src="js/cart.js?v=20261127-split-1"></script>
      <script src="js/notifications.js?v=20261127-split-1"></script>
      <script src="js/modals.js?v=20261127-split-1"></script>
      <script src="js/ui.js?v=20261127-split-1"></script>
      <script src="js/ratings.js?v=20261127-split-1"></script>
      <script src="js/member-bento.js?v=20261127-split-1"></script>
      <script src="js/app.js?v=20261127-split-1"></script>
</body>

</html>