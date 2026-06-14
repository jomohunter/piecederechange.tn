# autoparts.tn — Project Rules

## Performance Rules

1. **14KB first TCP rule** — Initial HTML response must be under 14KB. No inline data sets (dropdowns, lists) in the first response. Load secondary data via AJAX after paint.

2. **Estimated counts everywhere** — Use `pg_class.reltuples` for any display number. Never run `COUNT(*)` on `articles` or `articles_linkages` for UI. Exact count only when result is already filtered to < 10K rows (use `LIMIT 10001` trick).

3. **Prefix search, not wildcard** — Use `~* '^term'` (regex prefix) or `LIKE 'term%'` instead of `ILIKE '%term%'`. If full-text needed, use `pg_trgm` + GIN index. Never `ILIKE '%...%'` without a trigram index.

4. **Empty state = no query** — Any listing page shows an empty state with a prompt when no filters are set. Zero DB hit on initial load.

5. **Always paginate at DB level** — `LIMIT 50 OFFSET n` on every query. Never `SELECT *` without a limit.

6. **AJAX for all dynamic content** — No full page reloads for search, filters, pagination. Use fetch + debounce (300ms on text input).

7. **Lazy load secondary data** — Dropdowns, brand lists, autocomplete data loaded via `requestIdleCallback` after page paint. Separate API endpoints with `Cache-Control` headers.

## Database Rules

- Never join `articles` (6.7M rows) to get distinct suppliers — query `suppliers` table directly (705 rows).
- Log every query with timing to `admin/logs/query.log`.
- Prices table is the source of truth for visibility — parts without a price are hidden on the frontend.

## Stack

- Backend: PHP (vanilla for now)
- Database: PostgreSQL 15, database `tecdoc_db`
- Frontend: Bootstrap 5 via CDN
- PHP dev server: `php -S localhost:8080` from `admin/`
