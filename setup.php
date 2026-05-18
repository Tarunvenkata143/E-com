<?php
include("includes/db.php");

// Reset tables
$conn->exec("DROP TABLE IF EXISTS users");
$conn->exec("DROP TABLE IF EXISTS products");
$conn->exec("DROP TABLE IF EXISTS cart");
$conn->exec("DROP TABLE IF EXISTS orders");

// Create schema
$conn->exec("CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    phone TEXT,
    address TEXT,
    height REAL,
    weight REAL
)");

$conn->exec("CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    description TEXT,
    price REAL,
    image TEXT,
    category TEXT
)");

$conn->exec("CREATE TABLE cart (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    product_id INTEGER,
    quantity INTEGER,
    FOREIGN KEY(user_id) REFERENCES users(id),
    FOREIGN KEY(product_id) REFERENCES products(id)
)");

$conn->exec("CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL,
    total_price REAL NOT NULL,             -- per product line
    total_amount REAL DEFAULT 0,           -- overall order total
    status TEXT DEFAULT 'Pending',         -- order status
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id),
    FOREIGN KEY(product_id) REFERENCES products(id)
)");

echo "✅ Database setup complete!";
?>
