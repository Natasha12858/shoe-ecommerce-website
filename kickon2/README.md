# KickOn PHP v2 — Multi-Page with Image Upload

## File Structure
```
kickon2/
├── index.php                     ← Home page
├── schema.sql                    ← Run first to create DB
├── includes/
│   ├── db.php                    ← DB config + helpers
│   ├── header.php                ← Shared navbar + head
│   └── footer.php                ← Shared footer + scripts
├── pages/
│   ├── products.php              ← Product listing (search/filter/sort)
│   ├── product-detail.php        ← Single product with image path display
│   ├── cart.php                  ← Shopping cart
│   ├── checkout.php              ← Checkout with payment options
│   ├── login.php                 ← Login form
│   ├── register.php              ← Registration form
│   ├── dashboard.php             ← User dashboard + profile
│   ├── orders.php                ← My orders with expandable details
│   ├── tracking.php              ← Order tracking
│   ├── about.php                 ← About us
│   ├── contact.php               ← Contact form (saves to DB)
│   └── admin-products.php        ← Add/edit/delete products + upload images
├── api/
│   ├── handler.php               ← AJAX: cart, tracking, cancel order
│   └── logout.php                ← Logout redirect
├── assets/
│   ├── css/main.css              ← All styles
│   ├── js/main.js                ← Client-side interactions
│   └── img/placeholder.svg       ← Fallback image
└── uploads/
    └── products/                 ← ⬅ Product images go HERE
```

---

## Setup

### 1. Create Database
```bash
mysql -u root -p < schema.sql
```
Or import `schema.sql` in phpMyAdmin.

### 2. Configure DB
Edit `includes/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kickon_db');
define('BASE_URL', '/kickon2');   // adjust to your folder name
```

### 3. Set Write Permissions
The `uploads/products/` folder must be writable by the web server:
```bash
chmod 775 uploads/products/
# or on shared hosting:
chmod 777 uploads/products/
```

### 4. Place Files
Copy the folder to your web root, e.g. `htdocs/kickon2/`.
Access: `http://localhost/kickon2/`

---

## Image Upload (How It Works)

### Via Admin Panel
Go to `pages/admin-products.php` → Add or Edit a product → Upload image.

- **Accepted formats:** JPG, JPEG, PNG, WEBP
- **Max file size:** 3 MB
- **Saved to:** `uploads/products/product_{id}_{timestamp}.jpg`
- **DB stores:** just the filename (e.g. `product_1_1708000000.jpg`)
- **Full path shown on product page:** `uploads/products/product_1_1708000000.jpg`

### Manual Upload
1. Copy your image file into `uploads/products/`
2. In phpMyAdmin, update the product row:
   ```sql
   UPDATE products SET image_path = 'your-filename.jpg' WHERE id = 1;
   ```

### Image Path Display
On the **Product Detail page**, you'll see:
```
Image Path
uploads/products/product_1_1708000000.jpg
http://localhost/kickon2/uploads/products/product_1_1708000000.jpg
```

On the **Admin page**, every product card shows its current image path.

---

## Pages Overview

| Page                    | URL                                       | Auth Required |
|-------------------------|-------------------------------------------|---------------|
| Home                    | `/kickon2/`                               | No            |
| Shop                    | `/kickon2/pages/products.php`             | No            |
| Product Detail          | `/kickon2/pages/product-detail.php?id=1`  | No            |
| Cart                    | `/kickon2/pages/cart.php`                 | Yes           |
| Checkout                | `/kickon2/pages/checkout.php`             | Yes           |
| Login                   | `/kickon2/pages/login.php`                | No            |
| Register                | `/kickon2/pages/register.php`             | No            |
| Dashboard               | `/kickon2/pages/dashboard.php`            | Yes           |
| My Orders               | `/kickon2/pages/orders.php`               | Yes           |
| Track Order             | `/kickon2/pages/tracking.php`             | No            |
| About                   | `/kickon2/pages/about.php`                | No            |
| Contact                 | `/kickon2/pages/contact.php`              | No            |
| **Admin — Products**    | `/kickon2/pages/admin-products.php`       | Yes (login)   |
