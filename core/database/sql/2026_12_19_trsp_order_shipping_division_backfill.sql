-- TRSP: backfill order_shippings.division_id from the selected city.
-- POS shipping forms send only city/upazila, so older rows have an empty division.
-- Safe to re-run: only rows with an empty division and a known city are touched.

UPDATE order_shippings s
JOIN cities c ON c.id = s.city_id
SET s.division_id = c.division_id
WHERE s.division_id IS NULL
  AND c.division_id IS NOT NULL;
