<?php

// Connexion à la base de données
try {
    $pdo = new PDO("mysql:host=localhost;dbname=newchic;charset=utf8mb4", "root", "your_new_password");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Récupérer les types de produits
$stmt_types = $pdo->query("SELECT * FROM product_types ORDER BY name");
$product_types = $stmt_types->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les catégories
$stmt_cats = $pdo->query("SELECT c.id, c.name, t.name AS type_name 
                          FROM categories c 
                          JOIN product_types t ON c.product_type_id = t.id
                          ORDER BY t.name, c.name");
$categories = $stmt_cats->fetchAll(PDO::FETCH_ASSOC);

// Paramètres de recherche
$type = $_GET['type'] ?? '';
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'name_asc';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 24; // 24 produits par page
$offset = ($page - 1) * $per_page;

$params = [];

//compter le nombre de produits(pour la pagination)
$sql_count = "
    SELECT COUNT(DISTINCT p.id) AS total 
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN product_types t ON c.product_type_id = t.id
    WHERE p.is_available = 1
";

$sql = "
    SELECT 
        p.id,
        p.name,
        p.price_min,
        p.price_max,
        p.discount_percent,
        p.stock_quantity,
        p.brand,
        c.name AS category_name,
        t.name AS type_name,
        (SELECT GROUP_CONCAT(DISTINCT color_name SEPARATOR ', ') 
         FROM colors WHERE product_id = p.id LIMIT 3) AS colors,
        (SELECT image_list_url FROM product_images 
         WHERE product_id = p.id LIMIT 1) AS image_url
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN product_types t ON c.product_type_id = t.id
    WHERE p.is_available = 1
";

if ($type) {
    $sql .= " AND t.name = :type";
    $sql_count .= " AND t.name = :type";
    $params[':type'] = $type;
}

if ($category) {
    $sql .= " AND c.id = :category";
    $sql_count .= " AND c.id = :category";
    $params[':category'] = $category;
}

if ($search) {
    $sql .= " AND (p.name LIKE :search OR p.brand LIKE :search)";
    $sql_count .= " AND (p.name LIKE :search OR p.brand LIKE :search)";
    $params[':search'] = "%$search%";
}

// Tri
switch($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price_min ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price_min DESC";
        break;
    case 'discount':
        $sql .= " ORDER BY p.discount_percent DESC";
        break;
    case 'name_asc':
    default:
        $sql .= " ORDER BY p.name ASC";
        break;
}

// Pagination
$sql .= " LIMIT :limit OFFSET :offset";

// COUNT
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_products = (int)$stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = $total_products ? ceil($total_products / $per_page) : 1;

// PRODUITS
$stmt = $pdo->prepare($sql);

// Bind pagination EN ENTIER
$stmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

// Bind filtres (noms avec ':' tels qu'initialisés)
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = $pdo->query("
    SELECT 
        COUNT(*) AS total_products,
        AVG(price_min) AS avg_price,
        MAX(discount_percent) AS max_discount
    FROM products 
    WHERE is_available = 1
")->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NewChic - Boutique en Ligne</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛍️</text></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-shopping-bag"></i>
                    <span>NewChic</span>
                </div>
                <nav class="nav">
                    <a href="?">Accueil</a>
                    <a href="#products">Produits</a>
                    <a href="#about">À propos</a>
                </nav>
                <div class="header-actions">
                    <button class="icon-btn" onclick="showWishlist()" title="Mes favoris">
                        <i class="fas fa-heart"></i>
                        <span class="badge-count" id="wishlist-count">0</span>
                    </button>
                    <button class="icon-btn" onclick="showCart()" title="Mon panier">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="badge-count" id="cart-count">0</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Découvrez notre collection</h1>
                <p class="hero-subtitle"><?= number_format($stats['total_products'] ?? 0) ?> produits | Jusqu'à <?= $stats['max_discount'] ?? 0 ?>% de réduction</p>
            </div>
        </div>
    </section>

    <!-- Filters Section -->
    <section class="filters-section" id="products">
        <div class="container">
            <form method="GET" id="filterForm" class="filters-form">
                <div class="filters-grid">
                    <!-- Recherche -->
                    <div class="filter-group">
                        <label><i class="fas fa-search"></i> Rechercher</label>
                        <input type="text" name="search" placeholder="Nom ou marque..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <!-- Type -->
                    <div class="filter-group">
                        <label><i class="fas fa-tag"></i> Type</label>
                        <select name="type" id="typeSelect">
                            <option value="">Tous les types</option>
                            <?php foreach ($product_types as $t): ?>
                                <option value="<?= htmlspecialchars($t['name']) ?>" <?= $type === $t['name'] ? 'selected' : '' ?>>
                                    <?= ucfirst($t['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Catégorie -->
                    <div class="filter-group">
                        <label><i class="fas fa-list"></i> Catégorie</label>
                        <select name="category">
                            <option value="">Toutes les catégories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $category == $c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?> (<?= $c['type_name'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Tri -->
                    <div class="filter-group">
                        <label><i class="fas fa-sort"></i> Trier par</label>
                        <select name="sort">
                            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Nom (A-Z)</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                            <option value="discount" <?= $sort === 'discount' ? 'selected' : '' ?>>Meilleure réduction</option>
                        </select>
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Appliquer les filtres
                    </button>
                    <a href="?" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </a>
                </div>
            </form>

            <!-- Résultats -->
            <div class="results-info">
                <p><?= count($products) ?> produit(s) sur <?= number_format($total_products) ?> | Page <?= $page ?> / <?= $total_pages ?></p>
            </div>
        </div>
    </section>

    <!-- Products Grid -->
    <section class="products-section">
        <div class="container">
            <?php if (count($products) === 0): ?>
                <div class="no-results">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucun produit trouvé</h3>
                    <p>Essayez de modifier vos critères de recherche</p>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $p): ?>
                        <div class="product-card">
                            <?php if (!empty($p['discount_percent']) && $p['discount_percent'] > 0): ?>
                                <div class="product-badge">-<?= htmlspecialchars($p['discount_percent']) ?>%</div>
                            <?php endif; ?>
                            
                            <div class="product-image">
                                <?php 
                                // Icônes et couleurs par type
                                $icons = [
                                    'jewelry' => '💎',
                                    'bags' => '👜',
                                    'shoes' => '👟',
                                    'women' => '👗',
                                    'men' => '👔',
                                    'kids' => '🧸',
                                    'house' => '🏠',
                                    'beauty' => '💄',
                                    'accessories' => '👓'
                                ];
                                $colors = [
                                    'jewelry' => 'F0E68C',
                                    'bags' => '8B4513',
                                    'shoes' => 'B0C4DE',
                                    'women' => 'FFDEAD',
                                    'men' => '2F4F4F',
                                    'kids' => 'FF6347',
                                    'house' => '556B2F',
                                    'beauty' => 'BC8F8F',
                                    'accessories' => 'D8BFD8'
                                ];
                                $icon = $icons[$p['type_name']] ?? '📦';
                                $color = $colors[$p['type_name']] ?? '95A5A6';
                                
                                // SVG placeholder
                                $svgData = "<svg xmlns='http://www.w3.org/2000/svg' width='300' height='300' viewBox='0 0 300 300'><rect width='300' height='300' fill='#{$color}'/><text x='150' y='120' text-anchor='middle' font-size='80' fill='white'>{$icon}</text><text x='150' y='200' text-anchor='middle' font-size='20' fill='white' font-family='Arial'>" . strtoupper($p['type_name']) . "</text></svg>";
                                $imageUrl = 'data:image/svg+xml;base64,' . base64_encode($svgData);
                                
                                // Préparer objet produit pour JS (échappement)
                                $productData = [
                                    'id' => $p['id'],
                                    'name' => $p['name'],
                                    'price' => $p['price_min'],
                                    'image' => $imageUrl,
                                    'type' => $p['type_name'],
                                    'category' => $p['category_name'],
                                    'brand' => $p['brand'] ?? 'N/A',
                                    'colors' => $p['colors'] ?? 'N/A',
                                    'stock' => $p['stock_quantity']
                                ];
                                $productJson = htmlspecialchars(json_encode($productData), ENT_QUOTES, 'UTF-8');
                                ?>
                                <img src="<?= $imageUrl ?>" 
                                     alt="<?= htmlspecialchars($p['name']) ?>"
                                     loading="lazy"
                                     style="width: 100%; height: 100%; object-fit: cover;">
                                <div class="product-overlay">
                                    <button class="overlay-btn" onclick='viewProductData(<?= $productJson ?>)' title="Voir détails">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="overlay-btn wishlist-btn" data-product-id="<?= $p['id'] ?>" onclick='toggleWishlistData(<?= $productJson ?>)' title="Ajouter aux favoris">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="product-info">
                                <div class="product-category">
                                    <span class="badge badge-type"><?= ucfirst(htmlspecialchars($p['type_name'])) ?></span>
                                    <span class="badge badge-cat"><?= htmlspecialchars($p['category_name']) ?></span>
                                </div>
                                
                                <h3 class="product-title"><?= htmlspecialchars($p['name']) ?></h3>
                                
                                <?php if (!empty($p['brand'])): ?>
                                    <p class="product-brand"><i class="fas fa-certificate"></i> <?= htmlspecialchars($p['brand']) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($p['colors'])): ?>
                                    <p class="product-colors">
                                        <i class="fas fa-palette"></i> 
                                        <?= htmlspecialchars($p['colors']) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="product-footer">
                                    <div class="product-price">
                                        <?php if (!empty($p['discount_percent']) && $p['discount_percent'] > 0): ?>
                                            <span class="price-original">$<?= number_format($p['price_max'], 2) ?></span>
                                            <span class="price-final">$<?= number_format($p['price_min'], 2) ?></span>
                                        <?php else: ?>
                                            <span class="price-final">$<?= number_format($p['price_min'], 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn-add-cart" onclick="addToCart(<?= (int)$p['id'] ?>, '<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>', <?= (float)$p['price_min'] ?>)" title="Ajouter au panier">
                                        <i class="fas fa-shopping-cart"></i>
                                    </button>
                                </div>

                                <div class="product-stock">
                                    <i class="fas fa-box"></i> 
                                    <span><?= (int)$p['stock_quantity'] ?> en stock</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="pagination-btn">
                            <i class="fas fa-chevron-left"></i> Précédent
                        </a>
                    <?php endif; ?>
                    
                    <div class="pagination-numbers">
                        <?php 
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        if ($start > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pagination-number">1</a>
                            <?php if ($start > 2): ?>
                                <span class="pagination-dots">...</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                               class="pagination-number <?= $i === $page ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($end < $total_pages): ?>
                            <?php if ($end < $total_pages - 1): ?>
                                <span class="pagination-dots">...</span>
                            <?php endif; ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pagination-number"><?= $total_pages ?></a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="pagination-btn">
                            Suivant <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>NewChic</h4>
                    <p>Votre boutique en ligne de confiance</p>
                </div>
                <div class="footer-section">
                    <h4>Informations</h4>
                    <ul>
                        <li><a href="#">À propos</a></li>
                        <li><a href="#">Contact</a></li>
                        <li><a href="#">Livraison</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Statistiques</h4>
                    <ul>
                        <li><?= number_format($stats['total_products'] ?? 0) ?> produits</li>
                        <li>Prix moyen: $<?= number_format($stats['avg_price'] ?? 0, 2) ?></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 NewChic. Projet universitaire - Dataset Kaggle</p>
            </div>
        </div>
    </footer>

    <!-- Modal Panier -->
    <div id="cartModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-shopping-cart"></i> Mon Panier</h2>
                <button class="modal-close" onclick="closeModal('cartModal')">&times;</button>
            </div>
            <div id="cartItems" class="modal-body">
                <p class="empty-message">Votre panier est vide</p>
            </div>
            <div class="modal-footer">
                <div class="total-price">
                    <strong>Total:</strong> <span id="cartTotal">0.00</span> USD
                </div>
                <button class="btn btn-primary" onclick="checkout()">
                    <i class="fas fa-credit-card"></i> Commander
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Favoris -->
    <div id="wishlistModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-heart"></i> Mes Favoris</h2>
                <button class="modal-close" onclick="closeModal('wishlistModal')">&times;</button>
            </div>
            <div id="wishlistItems" class="modal-body">
                <p class="empty-message">Aucun favori ajouté</p>
            </div>
        </div>
    </div>

    <!-- Modal Détails Produit -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-info-circle"></i> Détails du Produit</h2>
                <button class="modal-close" onclick="closeModal('productModal')">&times;</button>
            </div>
            <div id="productDetails" class="modal-body">
                <!-- Contenu dynamique -->
            </div>
        </div>
    </div>

    <!-- Notifications Toast -->
    <div id="toast" class="toast"></div>

    <script>
        // ===== DONNÉES LOCALES =====
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        // normaliser wishlist : peut contenir des ids anciens ou des objets
        const rawWishlist = JSON.parse(localStorage.getItem('wishlist')) || [];
        let wishlist = rawWishlist.map(item => (typeof item === 'object' && item !== null) ? item : { id: Number(item), name: null, price: null, image: null });

        // ===== INITIALISATION =====
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            updateWishlistCount();
        });

        // ===== FONCTIONS PANIER =====
        function addToCart(id, name, price) {
            const existingItem = cart.find(item => item.id === id);
            if (existingItem) {
                existingItem.quantity++;
            } else {
                cart.push({ id, name, price, quantity: 1 });
            }
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            showToast('✓ Produit ajouté au panier', 'success');
        }

        function removeFromCart(id) {
            cart = cart.filter(item => item.id !== id);
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            showCart();
            showToast('Produit retiré du panier', 'info');
        }

        function updateCartCount() {
            const count = cart.reduce((sum, item) => sum + item.quantity, 0);
            const el = document.getElementById('cart-count');
            if (el) el.textContent = count;
        }

        function showCart() {
            const modal = document.getElementById('cartModal');
            const cartItems = document.getElementById('cartItems');
            if (cart.length === 0) {
                cartItems.innerHTML = '<p class="empty-message">Votre panier est vide</p>';
                document.getElementById('cartTotal').textContent = '0.00';
            } else {
                let total = 0;
                let html = '<div class="cart-list">';
                cart.forEach(item => {
                    const itemTotal = item.price * item.quantity;
                    total += itemTotal;
                    html += `
                        <div class="cart-item">
                            <div class="cart-item-info">
                                <h4>${escapeHtml(item.name)}</h4>
                                <p>${item.price.toFixed(2)} × ${item.quantity}</p>
                            </div>
                            <div class="cart-item-actions">
                                <span class="cart-item-total">${itemTotal.toFixed(2)}</span>
                                <button class="btn-remove" onclick="removeFromCart(${item.id})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                cartItems.innerHTML = html;
                document.getElementById('cartTotal').textContent = total.toFixed(2);
            }
            modal.style.display = 'block';
        }

        // ===== FONCTIONS FAVORIS =====
        function updateWishlistCount() {
            const el = document.getElementById('wishlist-count');
            if (el) el.textContent = wishlist.length;
        }

        // Ajoute/retire des favoris en recevant l'objet produit depuis onclick (toggleWishlistData)
        function toggleWishlistData(product) {
            if (!product || product.id === undefined) return;
            const id = Number(product.id);
            const idx = wishlist.findIndex(p => Number(p.id) === id);

            if (idx > -1) {
                // supprimer
                wishlist.splice(idx, 1);
                showToast('Retiré des favoris', 'info');
            } else {
                // ajouter l'objet complet (fiable pour affichage)
                wishlist.push({
                    id: id,
                    name: product.name || null,
                    price: product.price || null,
                    image: product.image || null
                });
                showToast('✓ Ajouté aux favoris', 'success');
            }

            localStorage.setItem('wishlist', JSON.stringify(wishlist));
            updateWishlistCount();
        }

        // Suppression explicite par id (utilisée depuis modal)
        function removeFromWishlistById(id) {
            const num = Number(id);
            const idx = wishlist.findIndex(p => Number(p.id) === num);
            if (idx > -1) {
                wishlist.splice(idx, 1);
                localStorage.setItem('wishlist', JSON.stringify(wishlist));
                updateWishlistCount();
                showToast('Retiré des favoris', 'info');
            }
            showWishlist(); // refresh modal si affiché
        }

        // Affiche la liste des favoris en reconstruisant l'UI à partir des objets wishlist
        function showWishlist() {
            const modal = document.getElementById('wishlistModal');
            const wishlistItems = document.getElementById('wishlistItems');

            if (!wishlist || wishlist.length === 0) {
                wishlistItems.innerHTML = '<p class="empty-message">Aucun favori ajouté</p>';
                modal.style.display = 'block';
                return;
            }

            let html = '<div class="wishlist-list">';

            wishlist.forEach(item => {
                let name = item.name || '';
                let price = item.price || '';
                let img = item.image || '';

                // fallback: si nom manquant, essayer récupérer depuis DOM via data-product-id
                if (!name) {
                    const card = document.querySelector(`[data-product-id="${item.id}"]`)?.closest('.product-card');
                    if (card) {
                        name = card.querySelector('.product-title')?.textContent?.trim() || 'Produit';
                        price = price || card.querySelector('.price-final')?.textContent?.trim() || '';
                        img = img || card.querySelector('img')?.src || '';
                    } else {
                        name = 'Produit';
                    }
                }

                html += `
                    <div class="wishlist-item" style="display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid rgba(0,0,0,0.04);">
                        ${img ? `<img src="${img}" alt="${escapeHtml(name)}" style="width:60px;height:60px;object-fit:cover;border-radius:6px;">` : ''}
                        <div style="flex:1;">
                            <h4 style="margin:0;font-size:14px;">${escapeHtml(name)}</h4>
                            <div style="color:#666;font-size:13px;margin-top:6px;">${price ? escapeHtml(String(price)) : ''}</div>
                        </div>
                        <div>
                            <button class="wishlist-remove-btn" data-wishlist-id="${item.id}" title="Retirer"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `;
            });

            html += '</div>';
            wishlistItems.innerHTML = html;
            modal.style.display = 'block';
        }

        // Delegate click inside wishlist modal to handle removals (evite collisions avec btn-remove du panier)
        document.addEventListener('click', (e) => {
            const removeBtn = e.target.closest('.wishlist-remove-btn');
            if (removeBtn) {
                const id = removeBtn.dataset.wishlistId;
                removeFromWishlistById(id);
            }
        });

        // ===== DÉTAILS PRODUIT =====
        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, function(m) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
            });
        }

        function viewProductData(product) {
            if (!product) return;
            const modal = document.getElementById('productModal');
            const details = document.getElementById('productDetails');

            const name = escapeHtml(product.name || 'N/A');
            const price = product.price !== undefined ? ('$' + Number(product.price).toFixed(2)) : 'N/A';
            const type = escapeHtml(product.type || 'N/A');
            const category = escapeHtml(product.category || 'N/A');
            const brand = escapeHtml(product.brand || 'N/A');
            const colors = escapeHtml(product.colors || 'N/A');
            const stock = product.stock !== undefined ? product.stock : 'N/A';
            const image = product.image || '';

            details.innerHTML = `
                <div class="product-detail">
                    <div style="display:flex;gap:16px;align-items:flex-start;">
                        <div style="flex:0 0 160px;">
                            ${image ? `<img src="${image}" alt="${name}" style="width:160px;height:160px;object-fit:cover;border-radius:6px;">` : ''}
                        </div>
                        <div style="flex:1;">
                            <h3 style="margin-top:0;">${name}</h3>
                            <div class="detail-grid" style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;">
                                <div class="detail-item"><strong>Prix:</strong> ${price}</div>
                                <div class="detail-item"><strong>Type:</strong> ${type}</div>
                                <div class="detail-item"><strong>Catégorie:</strong> ${category}</div>
                                <div class="detail-item"><strong>Marque:</strong> ${brand}</div>
                                <div class="detail-item"><strong>Couleurs:</strong> ${colors}</div>
                                <div class="detail-item"><strong>Stock:</strong> ${stock}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            modal.style.display = 'block';
        }

        // ===== CHECKOUT / MODAL / TOAST =====
        function checkout() {
            if (cart.length === 0) {
                showToast('Votre panier est vide', 'error');
                return;
            }
            showToast('Fonctionnalité de paiement à venir !', 'info');
        }

        function closeModal(modalId) {
            const m = document.getElementById(modalId);
            if (m) m.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            if (!toast) return;
            toast.textContent = message;
            toast.className = 'toast toast-' + type + ' show';
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // ===== FILTRES AUTO-SUBMIT =====
        document.querySelectorAll('#filterForm select, #filterForm input').forEach(el => {
            el.addEventListener('change', () => {
                document.getElementById('filterForm').submit();
            });
        });

        // ===== ANIMATION AU SCROLL =====
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.product-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.5s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>