import csv
import os

# Liste des noms de fichiers CSV attendus (sans extension)
EXPECTED_TYPES = ['jewelry', 'bags', 'house', 'beauty', 'accessories', 'men', 'women', 'kids', 'shoes']

# Dossier courant
DATA_DIR = '.'

OUTPUT_SQL = 'newchic_data.sql'

# LIMITE DE PRODUITS PAR CSV
MAX_PRODUCTS_PER_CSV = 100

def clean(s):
    if not s or s.strip() == '':
        return None
    return s.strip().replace("'", "''")

def safe_float(x, default=0.0):
    try:
        return float(x)
    except:
        return default

def safe_int(x, default=0):
    try:
        return int(float(x))
    except:
        return default

def main():
    # Trouver tous les fichiers CSV présents et valides
    available_types = []
    for t in EXPECTED_TYPES:
        if os.path.isfile(os.path.join(DATA_DIR, f"{t}.csv")):
            available_types.append(t)
    
    if not available_types:
        print("❌ Aucun fichier CSV trouvé !")
        return

    print(f"✅ Fichiers trouvés : {available_types}")
    print(f"📊 Limite : {MAX_PRODUCTS_PER_CSV} produits par CSV\n")

    # Créer un mapping type → id (1, 2, 3...)
    product_type_ids = {name: i+1 for i, name in enumerate(available_types)}

    with open(OUTPUT_SQL, 'w', encoding='utf-8') as f:
        f.write("-- Généré par generate_sql.py\n")
        f.write(f"-- Limite : {MAX_PRODUCTS_PER_CSV} produits par CSV\n")
        f.write("USE newchic;\n\n")

        # 1. Insérer les product_types présents
        f.write("-- Insertion des types de produits\n")
        for name in available_types:
            f.write(f"INSERT IGNORE INTO product_types (name) VALUES ('{name}');\n")
        f.write("\n")

        # Structures pour éviter les doublons de catégories
        seen_categories = {}  # (ptype_name, cat_name) -> category_id (simulé)
        next_cat_id = 1
        next_color_id = 1
        next_img_id = 1
        seen_product_ids = set()

        for ptype_name in available_types:
            filepath = os.path.join(DATA_DIR, f"{ptype_name}.csv")
            ptype_id = product_type_ids[ptype_name]

            print(f"📦 Traitement de {ptype_name}.csv...")
            
            with open(filepath, 'r', encoding='utf-8') as csvfile:
                reader = csv.reader(csvfile)
                row_count = 0
                products_added = 0
                
                for row in reader:
                    # LIMITE : Arrêter après MAX_PRODUCTS_PER_CSV produits
                    if products_added >= MAX_PRODUCTS_PER_CSV:
                        print(f"   ✅ Limité à {MAX_PRODUCTS_PER_CSV} produits pour {ptype_name}")
                        break
                    
                    row_count += 1
                    
                    if len(row) < 13:
                        continue

                    # Extraire les champs (13 minimum + 6 optionnels)
                    product_id_str = row[0].strip()
                    category_group = row[1]  # ex: jewelry
                    category = row[2]        # ex: Colliers
                    name = row[3]
                    price_min = row[4]
                    price_max = row[5]
                    currency = row[6] or 'USD'
                    discount = row[7]
                    stock = '100'  # fictif
                    is_available = '1'
                    brand = row[10] if len(row) > 10 else ''
                    # Couleurs
                    color1 = row[13] if len(row) > 13 else ''
                    color2 = row[14] if len(row) > 14 else ''
                    # Images
                    img_list1 = row[15] if len(row) > 15 else ''
                    img_view1 = row[16] if len(row) > 16 else ''
                    img_list2 = row[17] if len(row) > 17 else ''
                    img_view2 = row[18] if len(row) > 18 else ''

                    # Validation ID produit
                    if not product_id_str.isdigit():
                        continue
                    product_id = int(product_id_str)
                    if product_id in seen_product_ids:
                        continue
                    seen_product_ids.add(product_id)

                    # Nettoyage
                    category_clean = clean(category)
                    name_clean = clean(name)
                    brand_clean = clean(brand)
                    color1_clean = clean(color1)
                    color2_clean = clean(color2)

                    price_min = safe_float(price_min)
                    price_max = safe_float(price_max)
                    discount = safe_int(discount)

                    # 2. Catégorie
                    cat_key = (ptype_name, category_clean)
                    if category_clean and cat_key not in seen_categories:
                        f.write(f"INSERT IGNORE INTO categories (product_type_id, name) "
                                f"SELECT id, '{category_clean}' FROM product_types WHERE name = '{ptype_name}';\n")
                        seen_categories[cat_key] = next_cat_id
                        next_cat_id += 1

                    # 3. Produit
                    brand_sql = f"'{brand_clean}'" if brand_clean else 'NULL'
                    f.write(
                        f"INSERT INTO products (id, category_id, name, price_min, price_max, currency, "
                        f"discount_percent, stock_quantity, is_available, brand, product_url) "
                        f"VALUES ({product_id}, "
                        f"(SELECT c.id FROM categories c JOIN product_types t ON c.product_type_id = t.id "
                        f"WHERE t.name = '{ptype_name}' AND c.name = '{category_clean}' LIMIT 1), "
                        f"'{name_clean}', {price_min}, {price_max}, '{currency}', {discount}, 100, 1, {brand_sql}, NULL);\n"
                    )

                    # 4. Couleurs
                    if color1_clean:
                        f.write(f"INSERT INTO colors (product_id, color_name) VALUES ({product_id}, '{color1_clean}');\n")
                        next_color_id += 1
                    if color2_clean and color2_clean != color1_clean:
                        f.write(f"INSERT INTO colors (product_id, color_name) VALUES ({product_id}, '{color2_clean}');\n")
                        next_color_id += 1

                    # 5. Images
                    if img_list1 and img_view1:
                        f.write(f"INSERT INTO product_images (product_id, image_list_url, image_view_url) "
                                f"VALUES ({product_id}, '{img_list1}', '{img_view1}');\n")
                        next_img_id += 1
                    if img_list2 and img_view2 and (img_list2 != img_list1 or img_view2 != img_view1):
                        f.write(f"INSERT INTO product_images (product_id, image_list_url, image_view_url) "
                                f"VALUES ({product_id}, '{img_list2}', '{img_view2}');\n")
                        next_img_id += 1
                    
                    products_added += 1

        print(f"\n🎉 Fichier SQL généré : {OUTPUT_SQL}")
        print(f"📊 Statistiques :")
        print(f"   - Types traités : {len(available_types)}")
        print(f"   - Produits max : ~{len(available_types) * MAX_PRODUCTS_PER_CSV}")
        print(f"\n💡 Prochaine étape :")
        print(f"   mysql -u root -p newchic < {OUTPUT_SQL}")

if __name__ == '__main__':
    main()
