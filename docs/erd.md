# Database diagram

![Main tables](erd.png)

`erd.png` shows the tables behind orders, the catalogue, customers, reviews, Glow points and
combo packages, with their keys (PK, FK) and links. Its source is `erd.mmd` (Mermaid); redraw it
with `npx @mermaid-js/mermaid-cli -i docs/erd.mmd -o docs/erd.png`. The full schema, every table
with its primary key, foreign keys and indexes, is `database/schema.sql`.

## Table names

| In the feature list | Table |
| --- | --- |
| Customers | `users` (addresses: `customer_addresses`; admins are separate, in `admins`) |
| Orders, order lines | `orders`, `order_items` (payments, fulfilments, refunds, returns hang off `orders`) |
| Products | `products`, `product_variants` (shades and sizes), `categories`, `brands` |
| Reviews | `product_reviews` (photos: `media_product_review`) |
| Loyalty transactions (Glow points) | `reward_points`: one row per earn, spend, bonus or adjustment |
| Combo sets | `combos`, `combo_items` |
| Bag | `carts`, `cart_items` |
