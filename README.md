# 🛍️ NewChic - Système de Gestion de Boutique E-Commerce

**Projet universitaire de base de données**  
**Dataset** : [NewChic.com 2020 - Kaggle](https://www.kaggle.com/datasets/thedevastator/popular-products-from-newchic-com-a-2020-dataset)

---

## 📖 Table des Matières

1. [Vue d'ensemble](#-vue-densemble)
2. [Architecture](#️-architecture-de-la-base-de-données)
3. [Installation](#-installation)
4. [Utilisation](#-utilisation)
5. [Fonctionnalités](#-fonctionnalités)
6. [Technologies](#-technologies)

---

## 🎯 Vue d'Ensemble

NewChic est une application web e-commerce complète comprenant :
- **Base de données relationnelle** normalisée (3NF)
- **5 tables** interconnectées
- **Interface web** moderne et responsive
- **900 produits** répartis en 9 catégories
- **Panier et favoris** fonctionnels avec persistance

### Objectifs Pédagogiques

✅ Modélisation de base de données  
✅ Requêtes SQL complexes (JOIN, GROUP BY, sous-requêtes)  
✅ Interface utilisateur interactive  
✅ Gestion d'état côté client (localStorage)

---

## 🗄️ Architecture de la Base de Données

### Schéma Relationnel

```
product_types (1) ──→ (N) categories (1) ──→ (N) products
                                                  ↓
                                                (1:N)
                                             ↙        ↘
                                        colors    product_images
```

### Tables

#### 1. **product_types** - Types de produits
| Champ | Type | Description |
|-------|------|-------------|
| id | INT | Clé primaire |
| name | VARCHAR(50) | Nom du type (jewelry, bags...) |

**Exemple** : `(1, 'jewelry')`, `(2, 'bags')`

---

#### 2. **categories** - Catégories détaillées
| Champ | Type | Description |
|-------|------|-------------|
| id | INT | Clé primaire |
| product_type_id | INT | FK → product_types |
| name | VARCHAR(100) | Nom de la catégorie |

**Exemple** : `(1, 1, 'Colliers')` → Type "jewelry", catégorie "Colliers"

---

#### 3. **products** - Produits
| Champ | Type | Description |
|-------|------|-------------|
| id | INT | Clé primaire |
| category_id | INT | FK → categories |
| name | VARCHAR(255) | Nom du produit |
| price_min | DECIMAL(10,2) | Prix après réduction |
| price_max | DECIMAL(10,2) | Prix original |
| currency | CHAR(3) | Devise (USD) |
| discount_percent | INT | % de réduction |
| stock_quantity | INT | Quantité en stock |
| is_available | BOOLEAN | Disponibilité |
| brand | VARCHAR(100) | Marque |
| product_url | VARCHAR(500) | URL (nullable) |

---

#### 4. **colors** - Couleurs disponibles
| Champ | Type | Description |
|-------|------|-------------|
| id | INT | Clé primaire |
| product_id | INT | FK → products |
| color_name | VARCHAR(50) | Nom de la couleur |

---

#### 5. **product_images** - Images
| Champ | Type | Description |
|-------|------|-------------|
| id | INT | Clé primaire |
| product_id | INT | FK → products |
| image_list_url | VARCHAR(500) | URL miniature |
| image_view_url | VARCHAR(500) | URL vue détaillée |

---

### Vue SQL : `popular_products`

```sql
CREATE VIEW popular_products AS
SELECT 
    p.id,
    p.name AS product_name,
    c.name AS category,
    t.name AS product_type,
    p.price_min,
    p.discount_percent,
    p.stock_quantity
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN product_types t ON c.product_type_id = t.id
WHERE p.discount_percent >= 40 
  AND p.is_available = 1;
```

**Utilité** : Simplifie l'accès aux produits en forte promotion (≥40%)

---

## 🚀 Installation

### Prérequis

- XAMPP (Apache + MySQL)
- PHP ≥ 7.4
- Python 3.x
- Navigateur moderne

### Étape 1 : Télécharger le Projet

```bash
git clone <repository>
cd newchic
```

### Étape 2 : Créer la Base de Données

```bash
mysql -u root -p < newchic.sql
```

### Étape 3 : Préparer les Données CSV

Placer les 9 fichiers CSV dans le dossier :
- `jewelry.csv`
- `bags.csv`
- `women.csv`
- `men.csv`
- `shoes.csv`
- `kids.csv`
- `house.csv`
- `beauty.csv`
- `accessories.csv`

### Étape 4 : Générer les Données (100/CSV)

```bash
python generate_sql.py
```

**Sortie** :
```
✅ Fichiers trouvés : 9
📊 Limite : 100 produits par CSV
🎉 Fichier SQL généré : newchic_data.sql
```

### Étape 5 : Importer les Données

```bash
mysql -u root -p newchic < newchic_data.sql
```

⏱️ **Temps** : 1-2 minutes

### Étape 6 : Configurer l'Application

Éditer `index.php` ligne 3 :
```php
$pdo = new PDO("mysql:host=localhost;dbname=newchic;charset=utf8mb4", 
               "root", 
               "votre_mot_de_passe");
```

### Étape 7 : Lancer

#### Dans le terminal
```
$ php -S localhost:8000
```
#### Dans le navigateur
```
http://localhost:8000/newchic/index.php
```

---

## 📖 Utilisation

### Filtrer les Produits

1. **Par Type** : Sélectionner jewelry, bags, shoes, etc.
2. **Par Catégorie** : Colliers, Sacs à main, Chaussures, etc.
3. **Recherche** : Taper un nom ou une marque
4. **Tri** : Alphabétique, Prix, Réduction

### Ajouter au Panier

1. Cliquer sur 🛒 d'une carte produit
2. Notification de confirmation
3. Badge panier s'incrémente
4. Voir le panier : Cliquer sur 🛒 en haut

### Gérer les Favoris

1. Survoler une carte → Cliquer sur ❤️
2. Le cœur devient rouge
3. Badge favoris s'incrémente
4. Voir favoris : Cliquer sur ❤️ en haut
5. Supprimer : Cliquer sur 🗑️ dans la grille

### Voir les Détails

1. Survoler une carte → Cliquer sur 👁️
2. Modal avec toutes les infos
3. Ajouter au panier depuis la modal

---

## ✨ Fonctionnalités

### Interface Utilisateur

- ✅ **Design moderne** : Gradient, animations, effets hover
- ✅ **Responsive** : Adapté mobile, tablette, desktop
- ✅ **Images SVG** : Émojis colorés par type (💎👜👟👗👔🧸🏠💄👓)
- ✅ **Pagination** : 24 produits par page
- ✅ **Filtrage dynamique** : Auto-submit des filtres
- ✅ **Recherche** : Par nom ou marque

### Panier

- ✅ Ajouter/retirer des produits
- ✅ Calcul automatique du total
- ✅ Badge avec compteur
- ✅ Persistance localStorage
- ✅ Modal avec liste complète

### Favoris

- ✅ Ajouter/retirer des favoris
- ✅ Surlignage (cœurs rouges)
- ✅ Grille visuelle avec images
- ✅ Ajouter au panier depuis favoris
- ✅ Badge avec compteur
- ✅ Persistance localStorage

### Base de Données

- ✅ 17 requêtes SQL variées (queries.sql)
- ✅ Vue `popular_products`
- ✅ Jointures multiples
- ✅ Agrégations (COUNT, AVG, SUM)
- ✅ Sous-requêtes
- ✅ Optimisation avec index

---

## 💻 Technologies

### Backend
- **PHP 7.4+** : Logique serveur
- **MySQL 5.7+** : Base de données
- **PDO** : Accès base de données sécurisé

### Frontend
- **HTML5** : Structure
- **CSS3** : Styles (Grid, Flexbox, Animations)
- **JavaScript ES6** : Interactivité
- **Font Awesome 6.4** : Icônes
- **Google Fonts** : Police Poppins

### Outils
- **Python 3** : Génération SQL
- **XAMPP** : Environnement de développement

---

## 📊 Statistiques

```
┌──────────────────────────────────┐
│ Produits totaux    : ~900        │
│ Types              : 9            │
│ Catégories         : ~40          │
│ Requêtes SQL       : 17           │
│ Tables             : 5            │
│ Vue SQL            : 1            │
│ Produits/page      : 24           │
└──────────────────────────────────┘
```

---

## 📁 Structure du Projet

```
accesoire.zip              # contient tout les fichiers .csv venant de kaggle
newchic/
├── index.php              # Application principale
├── style.css              # Styles CSS
├── newchic.sql            # Structure BDD
├── generate_sql.py        # Générateur de données
├── queries.sql            # 17 requêtes SQL
├── README.md              # Documentation
├── *.csv                  # Données source (9 fichiers)
└── newchic_data.sql       # Données générées
```

---


## 🐛 Dépannage

### Images ne s'affichent pas
→ Rechargement forcé : `Ctrl + Shift + R`

### Favoris disparaissent
→ Vérifier Console (F12) : `localStorage.getItem('newchic_wishlist')`

### Erreur connexion BDD
→ Vérifier identifiants dans `index.php` ligne 3

### Import trop lent
→ Utiliser ligne de commande au lieu de phpMyAdmin

---

## 📝 Licence

Projet à usage éducatif uniquement.  
Dataset : [Kaggle NewChic 2020](https://www.kaggle.com/datasets/thedevastator/popular-products-from-newchic-com-a-2020-dataset)

---

## 👥 Auteur

**RAZAFIMAHARO Tiavina Herimiaina Gabrielle**  
Projet Universitaire - Base de Données  
Année : 2025

---
