-- ============================================
-- REQUÊTES SQL - PROJET NEWCHIC
-- 15 requêtes variées et commentées
-- ============================================

USE newchic;

-- ============================================
-- REQUÊTES SIMPLES
-- ============================================

-- 1. Top 5 des produits les plus chers
-- Affiche les produits avec le prix maximum le plus élevé
SELECT 
    name AS produit, 
    price_max AS prix_maximum,
    brand AS marque,
    discount_percent AS reduction
FROM products 
ORDER BY price_max DESC 
LIMIT 5;

-- 2. Nombre de produits par type
-- Compte combien de produits existent pour chaque type (jewelry, bags, etc.)
SELECT 
    t.name AS type_produit, 
    COUNT(*) AS nombre_produits
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN product_types t ON c.product_type_id = t.id
GROUP BY t.name
ORDER BY nombre_produits DESC;

-- 3. Liste des produits indisponibles
-- Identifie les produits en rupture de stock ou non disponibles
SELECT 
    p.name AS produit,
    c.name AS categorie,
    p.stock_quantity AS stock
FROM products p
JOIN categories c ON p.category_id = c.id
WHERE p.is_available = FALSE OR p.stock_quantity = 0;

-- ============================================
-- REQUÊTES AVEC JOINTURES MULTIPLES
-- ============================================

-- 4. Produits avec couleurs spécifiques
-- Recherche tous les produits disponibles dans une couleur donnée
SELECT DISTINCT 
    p.name AS produit,
    p.price_min AS prix,
    col.color_name AS couleur,
    c.name AS categorie
FROM products p
JOIN colors col ON p.id = col.product_id
JOIN categories c ON p.category_id = c.id
WHERE col.color_name LIKE '%Noir%'
ORDER BY p.price_min;

-- 5. Produits avec leurs images
-- Liste les produits ayant au moins une image avec URL complète
SELECT 
    p.name AS produit,
    p.price_min AS prix,
    img.image_list_url AS image_miniature,
    img.image_view_url AS image_complete,
    c.name AS categorie
FROM products p
JOIN product_images img ON p.id = img.product_id
JOIN categories c ON p.category_id = c.id
WHERE img.image_list_url IS NOT NULL
LIMIT 15;

-- ============================================
-- REQUÊTES D'AGRÉGATION
-- ============================================

-- 6. Prix moyen par catégorie
-- Calcule le prix moyen minimal pour chaque catégorie
SELECT 
    c.name AS categorie,
    t.name AS type,
    COUNT(*) AS nb_produits,
    AVG(p.price_min) AS prix_moyen,
    MIN(p.price_min) AS prix_min,
    MAX(p.price_max) AS prix_max
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN product_types t ON c.product_type_id = t.id
GROUP BY c.id, c.name, t.name
HAVING COUNT(*) >= 5
ORDER BY prix_moyen DESC;

-- 7. Top 3 des catégories les plus fournies
-- Identifie les catégories avec le plus grand nombre de produits
SELECT 
    c.name AS categorie,
    t.name AS type,
    COUNT(*) AS total_produits,
    AVG(p.discount_percent) AS reduction_moyenne
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN product_types t ON c.product_type_id = t.id
GROUP BY c.id, c.name, t.name
ORDER BY total_produits DESC
LIMIT 3;

-- 8. Statistiques des marques
-- Analyse les marques les plus présentes avec leurs prix moyens
SELECT 
    brand AS marque,
    COUNT(*) AS nb_produits,
    AVG(price_min) AS prix_moyen,
    AVG(discount_percent) AS reduction_moyenne,
    SUM(stock_quantity) AS stock_total
FROM products
WHERE brand IS NOT NULL AND brand != ''
GROUP BY brand
HAVING COUNT(*) >= 3
ORDER BY nb_produits DESC
LIMIT 10;

-- ============================================
-- REQUÊTES AVANCÉES
-- ============================================

-- 9. Produits avec forte réduction et bon stock
-- Trouve les meilleures offres disponibles
SELECT 
    p.name AS produit,
    p.price_min AS prix,
    p.discount_percent AS reduction,
    p.stock_quantity AS stock,
    c.name AS categorie,
    t.name AS type
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN product_types t ON c.product_type_id = t.id
WHERE p.discount_percent > 30 
    AND p.stock_quantity > 50
    AND p.is_available = TRUE
ORDER BY p.discount_percent DESC, p.price_min ASC
LIMIT 20;

-- 10. Utilisation de la vue : Produits populaires
-- Exploite la vue créée pour les produits à forte réduction
SELECT 
    product_name,
    category,
    product_type,
    price_min,
    discount_percent,
    stock_quantity
FROM popular_products
ORDER BY discount_percent DESC, price_min ASC;

-- 11. Analyse des prix par devise
-- Compare les statistiques de prix selon la devise utilisée
SELECT 
    currency AS devise,
    COUNT(*) AS nb_produits,
    AVG(price_min) AS prix_moyen,
    MIN(price_min) AS prix_minimum,
    MAX(price_max) AS prix_maximum
FROM products
GROUP BY currency
ORDER BY nb_produits DESC;

-- ============================================
-- REQUÊTES AVEC SOUS-REQUÊTES
-- ============================================

-- 12. Produits plus chers que la moyenne de leur catégorie
-- Identifie les produits premium dans chaque catégorie
SELECT 
    p.name AS produit,
    p.price_min AS prix,
    c.name AS categorie,
    (SELECT AVG(p2.price_min) 
     FROM products p2 
     WHERE p2.category_id = p.category_id) AS prix_moyen_categorie
FROM products p
JOIN categories c ON p.category_id = c.id
WHERE p.price_min > (
    SELECT AVG(p2.price_min) 
    FROM products p2 
    WHERE p2.category_id = p.category_id
)
ORDER BY c.name, p.price_min DESC;

-- 13. Catégories sans produits (ou avec peu de produits)
-- Détecte les catégories sous-représentées
SELECT 
    c.name AS categorie,
    t.name AS type,
    COUNT(p.id) AS nb_produits
FROM categories c
JOIN product_types t ON c.product_type_id = t.id
LEFT JOIN products p ON c.id = p.category_id
GROUP BY c.id, c.name, t.name
HAVING COUNT(p.id) < 5
ORDER BY nb_produits ASC;

-- ============================================
-- REQUÊTES DE RECHERCHE
-- ============================================

-- 14. Recherche full-text simulée
-- Recherche dans le nom et la marque des produits
SELECT 
    p.name AS produit,
    p.brand AS marque,
    p.price_min AS prix,
    c.name AS categorie,
    p.discount_percent AS reduction
FROM products p
JOIN categories c ON p.category_id = c.id
WHERE p.name LIKE '%collar%' 
   OR p.name LIKE '%necklace%'
   OR p.brand LIKE '%charm%'
ORDER BY p.discount_percent DESC;

-- 15. Analyse complète d'un type de produit
-- Rapport détaillé sur un type spécifique (exemple: jewelry)
SELECT 
    t.name AS type,
    COUNT(DISTINCT c.id) AS nb_categories,
    COUNT(DISTINCT p.id) AS nb_produits,
    AVG(p.price_min) AS prix_moyen,
    AVG(p.discount_percent) AS reduction_moyenne,
    SUM(p.stock_quantity) AS stock_total,
    COUNT(DISTINCT col.color_name) AS nb_couleurs_differentes
FROM product_types t
LEFT JOIN categories c ON t.id = c.product_type_id
LEFT JOIN products p ON c.id = p.category_id
LEFT JOIN colors col ON p.id = col.product_id
WHERE t.name = 'jewelry'
GROUP BY t.id, t.name;

-- ============================================
-- BONUS : REQUÊTES UTILES POUR L'INTERFACE
-- ============================================

-- 16. Filtres dynamiques : Obtenir toutes les couleurs disponibles
SELECT DISTINCT color_name 
FROM colors 
ORDER BY color_name;

-- 17. Statistiques globales du catalogue
SELECT 
    (SELECT COUNT(*) FROM products WHERE is_available = TRUE) AS produits_disponibles,
    (SELECT COUNT(DISTINCT brand) FROM products WHERE brand IS NOT NULL) AS nb_marques,
    (SELECT COUNT(*) FROM product_types) AS nb_types,
    (SELECT COUNT(*) FROM categories) AS nb_categories,
    (SELECT AVG(discount_percent) FROM products) AS reduction_moyenne_globale,
    (SELECT COUNT(*) FROM product_images) AS nb_images_total;

-- ============================================
-- FIN DU FICHIER
-- ============================================
