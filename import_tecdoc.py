#!/usr/bin/env python3
"""
Imports TecDoc Q1 2019 CSV dump into PostgreSQL.
The CSVs are tab-separated with headers on the first row.
Split files (*.csv.000, *.csv.001 …) are merged before import.
"""

import subprocess
import sys
import glob
import os

DB_NAME = "tecdoc_db"

_base = os.path.dirname(os.path.abspath(__file__))
DATA_DIR = os.path.join(_base, "dump")

MERGED_DIR = os.path.join(_base, "merged_csv")

# (csv_basename, table_name) — order matters: referenced tables first
TABLES = [
    ("countries",                   "countries"),
    ("suppliers",                   "suppliers"),
    ("manufacturers",               "manufacturers"),
    ("models",                      "models"),
    ("engines",                     "engines"),
    ("products",                    "products"),
    ("search_trees",                "search_trees"),
    ("passengercars",               "passengercars"),
    ("items_atributes",             "items_atributes"),
    ("articles",                    "articles"),
    ("tree_node_products",          "tree_node_products"),
    ("articles_linkages",           "articles_linkages"),
    ("article_oe_numbers",          "article_oe_numbers"),
    ("article_attributes",          "article_attributes"),
    ("article_cross_list",          "article_cross_list"),
    ("article_utility_numbers",     "article_utility_numbers"),
    ("article_ea_numbers",          "article_ea_numbers"),
    ("article_informations",        "article_informations"),
    ("article_mediainformation",    "article_mediainformation"),
    ("article_parts_list",          "article_parts_list"),
    ("article_parts_list_parents",  "article_parts_list_parents"),
    ("article_accessory_lists",     "article_accessory_lists"),
    ("article_accessory_list_parents", "article_accessory_list_parents"),
    ("article_replace_numbers",     "article_replace_numbers"),
    ("article_new_numbers",         "article_new_numbers"),
]


def merge_split_files(base_name):
    """Merge *.csv.000 … → merged_csv/<base_name>.csv. Returns path or None."""
    split_files = sorted(glob.glob(os.path.join(DATA_DIR, f"{base_name}.csv.*")))
    if split_files:
        dest = os.path.join(MERGED_DIR, f"{base_name}.csv")
        if os.path.exists(dest):
            print(f"    (cached)")
            return dest
        print(f"    merging {len(split_files)} chunks …", end=" ", flush=True)
        with open(dest, "wb") as out:
            for path in split_files:
                with open(path, "rb") as fh:
                    out.write(fh.read())
        print("done")
        return dest

    # No split files — use plain .csv directly (no copy needed)
    single = os.path.join(DATA_DIR, f"{base_name}.csv")
    if os.path.exists(single):
        return single

    return None


def run_psql(sql, db=None):
    cmd = ["psql", "-d", db or "postgres", "-c", sql]
    r = subprocess.run(cmd, capture_output=True, text=True)
    return r


def create_database():
    run_psql(f"DROP DATABASE IF EXISTS {DB_NAME}")
    r = run_psql(f"CREATE DATABASE {DB_NAME}")
    if r.returncode != 0:
        print(f"  ERROR: {r.stderr.strip()}")
        sys.exit(1)
    print(f"  ✓ database '{DB_NAME}' created")


def create_schema():
    schema_path = os.path.join(_base, "schema.sql")
    r = subprocess.run(["psql", "-d", DB_NAME, "-f", schema_path],
                       capture_output=True, text=True)
    if r.returncode != 0:
        print(f"  ERROR: {r.stderr.strip()}")
        sys.exit(1)
    print("  ✓ schema applied")


def import_csv(merged_path, table_name):
    if not merged_path or not os.path.exists(merged_path):
        print(f"  SKIP  {table_name} — file not found")
        return False

    abs_path = os.path.abspath(merged_path)
    sql = (
        f"COPY {table_name} FROM '{abs_path}' "
        f"WITH (FORMAT csv, DELIMITER E'\\t', HEADER false, NULL '', ENCODING 'UTF8')"
    )
    r = subprocess.run(["psql", "-d", DB_NAME, "-c", sql],
                       capture_output=True, text=True)
    if r.returncode != 0:
        print(f"  FAIL  {table_name}: {r.stderr.strip()[:300]}")
        return False
    rows = r.stdout.strip()
    print(f"  ✓  {table_name:40s} {rows}")
    return True


def main():
    print("=" * 62)
    print("  TECDOC Q1 2019  →  PostgreSQL importer")
    print(f"  Data dir : {DATA_DIR}")
    print(f"  Merge dir: {MERGED_DIR}")
    print("=" * 62)

    os.makedirs(MERGED_DIR, exist_ok=True)

    print("\n[1/3] Creating database …")
    create_database()

    print("\n[2/3] Applying schema …")
    create_schema()

    print("\n[3/3] Importing tables …")
    ok = fail = 0
    for base_name, table_name in TABLES:
        print(f"\n  → {table_name}")
        merged = merge_split_files(base_name)
        if import_csv(merged, table_name):
            ok += 1
        else:
            fail += 1

    print(f"\n{'='*62}")
    print(f"  Done: {ok} succeeded, {fail} failed")
    print(f"  Connect: psql -d {DB_NAME}")
    print(f"{'='*62}")


if __name__ == "__main__":
    main()
