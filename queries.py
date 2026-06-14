#!/usr/bin/env python3
"""
Query the TecDoc database — replicates the autopart.tn vehicle→parts flow.

Usage:
  python3 queries.py                        # VW Golf II (default)
  python3 queries.py vw "golf ii"
  python3 queries.py renault megane
  python3 queries.py peugeot 206
  python3 queries.py --oe 03C115539A       # look up by OE number
"""

import sys

try:
    import psycopg2
    import psycopg2.extras
except ImportError:
    sys.exit("psycopg2 not installed — run: pip3 install psycopg2-binary")

conn = psycopg2.connect(dbname="tecdoc_db")
conn.autocommit = True


def cur():
    return conn.cursor(cursor_factory=psycopg2.extras.DictCursor)


# ── OE number lookup ──────────────────────────────────────────────────────────

def lookup_by_oe(oe_number):
    c = cur()
    c.execute("""
        SELECT a.id, a."DataSupplierArticleNumber", s."MatchCode" AS supplier,
               a."Description", o."OENbr", o."Manufacturer"
        FROM article_oe_numbers o
        JOIN articles a ON a.id = o."article_id"
        JOIN suppliers s ON s.id = a."Supplier"
        WHERE o."OENbr" = %s
        LIMIT 20
    """, (oe_number,))
    rows = c.fetchall()
    if not rows:
        print(f"No articles found for OE number: {oe_number}")
        return
    print(f"\nArticles matching OE {oe_number}:")
    for r in rows:
        print(f"  [{r['supplier']}]  {r['DataSupplierArticleNumber']:25s}  {r['Description'] or ''}")


# ── Vehicle → Parts flow ──────────────────────────────────────────────────────

def find_car_parts(make_pattern="vw", model_pattern="golf ii"):
    c = cur()

    # 1. Manufacturer
    c.execute("""
        SELECT id, "Matchcode", "Description"
        FROM manufacturers
        WHERE "Description" ILIKE %s AND "IsPassengerCar" = true
        ORDER BY id LIMIT 10
    """, (f"%{make_pattern}%",))
    mans = c.fetchall()
    if not mans:
        sys.exit(f"No manufacturer found matching: {make_pattern}")

    man = next((m for m in mans if make_pattern.lower() in m["Description"].lower()), mans[0])
    print(f"\n✓ Manufacturer: {man['Description']} (ID {man['id']})")

    # 2. Models
    c.execute("""
        SELECT id, "Description", "From", "To"
        FROM models
        WHERE "ManufacturerId" = %s AND "IsPassengerCar" = true AND "Description" ILIKE %s
        ORDER BY id LIMIT 10
    """, (man["id"], f"%{model_pattern}%"))
    models = c.fetchall()
    if not models:
        sys.exit(f"No model found matching: {model_pattern}")

    # Pick first model that has a displayable car variant
    car_row = None
    chosen_model = None
    for m in models:
        c.execute("""
            SELECT id, "InternalID", "FullDescription"
            FROM passengercars
            WHERE "Model" = %s AND "CanBeDisplayed" = true
            LIMIT 1
        """, (m["id"],))
        car_row = c.fetchone()
        if car_row:
            chosen_model = m
            break

    if not car_row:
        sys.exit("No displayable car variant found for that model.")

    yf = chosen_model["From"].year if chosen_model["From"] else "?"
    yt = chosen_model["To"].year  if chosen_model["To"]  else "present"
    print(f"✓ Model     : {chosen_model['Description']} ({yf}–{yt})")
    print(f"✓ Variant   : {car_row['FullDescription']} (ID {car_row['id']})")

    car_id      = car_row["id"]
    car_int_id  = car_row["InternalID"] or car_id   # linkages use InternalID

    # 3. Part categories available for this car
    c.execute("""
        SELECT st."Description" AS category,
               tnp."product_id",
               COUNT(DISTINCT al."supplier") AS supplier_count
        FROM tree_node_products tnp
        LEFT JOIN search_trees st
               ON st.node_id = tnp.node_id AND st.tree_id = 1
        LEFT JOIN articles_linkages al
               ON al."product" = tnp."product_id"
              AND al.item_type = 1
              AND al.item = %s
        WHERE tnp.tree_id = 1
          AND tnp."itemId" = %s
          AND tnp.valid_state = 1
        GROUP BY st."Description", tnp."product_id"
        ORDER BY supplier_count DESC, st."Description"
    """, (car_int_id, car_int_id))
    categories = c.fetchall()

    print(f"\n── Part categories ({len(categories)}) ──────────────────────────")
    for cat, prod_id, count in categories[:40]:
        bar = "█" * min(count, 20)
        print(f"  {(cat or 'N/A'):45s} {count:4d} suppliers  {bar}")
    if len(categories) > 40:
        print(f"  … and {len(categories)-40} more")

    # 4. Sample: Brake Discs
    brake_cat = next(
        (cat for cat, prod_id, _ in categories if cat and "brake disc" in cat.lower()),
        None,
    )
    if brake_cat:
        prod_id = next(p for cat, p, _ in categories if cat == brake_cat)
        c.execute("""
            SELECT s."MatchCode" AS supplier,
                   al.article AS part_number,
                   a."Description"
            FROM articles_linkages al
            JOIN suppliers s ON s."internalID" = al.supplier
            LEFT JOIN articles a
                   ON a."Supplier" = s.id
                  AND a."DataSupplierArticleNumber" = al.article
            WHERE al.item_type = 1
              AND al.item = %s
              AND al.product = %s
              AND (a."IsValid" IS NULL OR a."IsValid" = true)
            LIMIT 15
        """, (car_int_id, prod_id))
        parts = c.fetchall()
        print(f"\n── {brake_cat} ──────────────────────────────────────────────")
        for p in parts:
            desc = (p["Description"] or "")[:55]
            print(f"  [{p['supplier']:10s}]  {p['part_number']:20s}  {desc}")
    else:
        print("\n(No 'Brake Disc' category found for this vehicle)")

    print("\n✓ Done")


# ── Entry point ───────────────────────────────────────────────────────────────

if __name__ == "__main__":
    args = sys.argv[1:]
    if args and args[0] == "--oe":
        if len(args) < 2:
            sys.exit("Usage: python3 queries.py --oe <OE_NUMBER>")
        lookup_by_oe(args[1])
    else:
        make  = args[0] if len(args) > 0 else "vw"
        model = args[1] if len(args) > 1 else "golf ii"
        find_car_parts(make, model)
