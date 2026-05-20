<?php
include("includes/db.php");

// Clear old products
$conn->exec("DELETE FROM products");

// Insert products with corrected categories
$sql = <<<'SQL'
INSERT INTO products(name,description,price,image,category) VALUES
-- Seeds category
('Organic Oats','High-fiber breakfast oats',250,'images/oats.jpg','seeds'),
('Chia Seeds','Superfood with omega-3 and fiber',450,'images/chia.jpg','seeds'),
('Pumpkin Seeds','Rich source of zinc and protein',300,'images/pumpkin_seeds.jpg','seeds'),

-- Nuts category
('Almonds','Rich in protein and healthy fats',600,'images/almonds.jpg','nuts'),
('Peanut Butter','Natural protein spread',350,'images/peanut.jpg','nuts'),
('Pista','Crunchy and nutritious pistachios',550,'images/pista.jpg','nuts'),
('Walnuts','Heart-healthy walnut kernels',700,'images/walnuts.jpg','nuts'),

-- Juices category
('Orange Juice','Freshly squeezed orange juice',200,'images/orange_juice.jpg','juices'),
('Apple Juice','Refreshing apple juice',220,'images/apple_juice.jpg','juices'),
('Mango Juice','Sweet tropical mango juice',250,'images/mango_juice.jpg','juices');
SQL;

$conn->exec($sql);

echo "✅ Products updated with seeds, nuts, and juices categories.";
?>
