#!/usr/bin/env python3
"""
Fix and re-import the tables that failed in the first import run:
  - suppliers   → schema was missing DataVersion column
  - models      → 0000-00-00 dates
  - engines     → 0000-00-00 dates
  - passengercars → 0000-00-00 dates
  - articles    → embedded double-quotes broke CSV parser
  - tree_node_products → may have failed too; retry with FORMAT text
"""
import subprocess, glob, os, sys, re

DB_NAME  = "tecdoc_db"
_base    = os.path.dirname(os.path.abspath(__file__))
DATA_DIR = os.path.join(_base, "dump")
MERGED   = os.path.join(_base, "merged_csv")
FIXED    = os.path.join(_base, "fixed_csv")

os.makedirs(FIXED, exist_ok=True)


# ── helpers ──────────────────────────────────────────────────────────────────

def psql(sql, db=DB_NAME):
    r = subprocess.run(["psql", "-d", db, "-c", sql], capture_output=True, text=True)
    if r.returncode != 0:
        print(f"  SQL ERROR: {r.stderr.strip()[:400]}")
    return r

def copy_in(table, path):
    """COPY using FORMAT text (no quoting — safe for data that contains " chars)."""
    abs_path = os.path.abspath(path)
    sql = (
        f"COPY {table} FROM '{abs_path}' "
        f"WITH (FORMAT text, DELIMITER E'\\t', NULL '')"
    )
    r = subprocess.run(["psql", "-d", DB_NAME, "-c", sql], capture_output=True, text=True)
    if r.returncode != 0:
        print(f"  FAIL {table}: {r.stderr.strip()[:400]}")
        return False
    print(f"  ✓  {table:40s} {r.stdout.strip()}")
    return True

def merge(base_name):
    dest = os.path.join(MERGED, f"{base_name}.csv")
    if os.path.exists(dest):
        return dest
    parts = sorted(glob.glob(os.path.join(DATA_DIR, f"{base_name}.csv.*")))
    if parts:
        print(f"    merging {len(parts)} chunks …", end=" ", flush=True)
        with open(dest, "wb") as out:
            for p in parts:
                with open(p, "rb") as fh:
                    out.write(fh.read())
        print("done")
        return dest
    single = os.path.join(DATA_DIR, f"{base_name}.csv")
    return single if os.path.exists(single) else None

def fix_dates(src_path, dest_path):
    """Replace 0000-00-00 with empty string (→ NULL) in a TSV file."""
    if os.path.exists(dest_path):
        print(f"    (cached)")
        return
    print(f"    fixing dates …", end=" ", flush=True)
    with open(src_path, "rb") as fin, open(dest_path, "wb") as fout:
        for line in fin:
            fout.write(line.replace(b"0000-00-00", b""))
    print("done")


# ── 1. Fix suppliers schema ───────────────────────────────────────────────────
print("\n[1] Fixing suppliers (add DataVersion column) …")
psql("DROP TABLE IF EXISTS suppliers")
psql("""
CREATE TABLE suppliers (
  "DataVersion" INT,
  id INT,
  "internalID" INT,
  "MatchCode" VARCHAR(255),
  "NbrOfArticles" INT,
  "HasNewVersionArticles" BOOLEAN,
  "Description" TEXT
)
""")
psql('CREATE INDEX idx_suppliers_international ON suppliers("internalID")')
src = merge("suppliers")
copy_in("suppliers", src)


# ── 2. Fix date tables ────────────────────────────────────────────────────────
DATE_TABLES = ["models", "engines", "passengercars"]
print("\n[2] Fixing 0000-00-00 dates and re-importing …")
for tbl in DATE_TABLES:
    print(f"\n  → {tbl}")
    src = merge(tbl)
    if not src:
        print(f"  SKIP — source not found")
        continue
    fixed = os.path.join(FIXED, f"{tbl}.csv")
    fix_dates(src, fixed)
    psql(f"TRUNCATE TABLE {tbl}")
    copy_in(tbl, fixed)


# ── 3. Re-import articles with FORMAT text ────────────────────────────────────
print("\n[3] Re-importing articles (FORMAT text, no quoting) …")
src = merge("articles")
if src:
    psql("TRUNCATE TABLE articles")
    copy_in("articles", src)


# ── 4. Re-import tree_node_products with FORMAT text ─────────────────────────
print("\n[4] Re-importing tree_node_products (FORMAT text) …")
src = merge("tree_node_products")
if src:
    psql("TRUNCATE TABLE tree_node_products")
    copy_in("tree_node_products", src)


# ── 5. Summary ────────────────────────────────────────────────────────────────
print("\n[5] Row counts …")
r = subprocess.run(
    ["psql", "-d", DB_NAME, "-c", """
SELECT tablename, n_live_tup
FROM pg_stat_user_tables
ORDER BY n_live_tup DESC;
"""],
    capture_output=True, text=True
)
print(r.stdout)
print("Done.")
