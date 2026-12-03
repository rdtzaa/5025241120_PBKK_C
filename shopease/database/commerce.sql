CREATE TABLE IF NOT EXISTS carts (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE,
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cart_items (
 id INT AUTO_INCREMENT PRIMARY KEY, cart_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL,
 UNIQUE(cart_id,product_id), FOREIGN KEY(cart_id) REFERENCES carts(id), FOREIGN KEY(product_id) REFERENCES products(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS addresses (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, recipient VARCHAR(100) NOT NULL,
 phone VARCHAR(30) NOT NULL, address TEXT NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payments (
 id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL UNIQUE, amount DECIMAL(12,2) NOT NULL,
 payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid', proof_file VARCHAR(100),
 verified_by INT, verified_at DATETIME, FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(verified_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS shipments (
 id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL UNIQUE, address_id INT, courier VARCHAR(100), tracking_number VARCHAR(100),
 shipment_status VARCHAR(30) DEFAULT 'pending', shipped_at DATETIME, delivered_at DATETIME, updated_by INT,
 FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(address_id) REFERENCES addresses(id), FOREIGN KEY(updated_by) REFERENCES users(id)
) ENGINE=InnoDB;
ALTER TABLE products MODIFY image TEXT;

CREATE TABLE IF NOT EXISTS order_events (
 id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, actor_id INT NOT NULL,
 order_status VARCHAR(30) NOT NULL, occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES orders(id), FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB;
