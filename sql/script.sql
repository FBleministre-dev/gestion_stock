-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS gestion_stock_db;
USE gestion_stock_db;

-- Table for users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'proprio', 'fournisseur', 'utilisateur_simple') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for partners (fournisseur/utilisateur_simple could be linked here)
CREATE TABLE IF NOT EXISTS partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE, -- Link to users table if partner is also a system user
    name VARCHAR(100) NOT NULL,
    site VARCHAR(100), -- Corresponds to 'SITE' in the Excel sheet
    contact_email VARCHAR(100),
    contact_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS fournisseurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    site VARCHAR(100), -- Corresponds to 'SITE' in the Excel sheet
    contact_email VARCHAR(100),
    contact_phone VARCHAR(20),
    tonnage DECIMAL(10, 3),
    price_per_ton DECIMAL(10, 2),
    total_price DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for expenses
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_date DATE NOT NULL,
    loading_site VARCHAR(100),
    unloading_site VARCHAR(100),
    tonnage DECIMAL(10, 3),
    handling_cost DECIMAL(10, 2),
    price_per_ton DECIMAL(10, 2),
    total_price DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for transactions (could be for both incoming and outgoing products)
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partner_id INT, -- Link to partners table
    transaction_date DATE NOT NULL,
    site VARCHAR(100), -- Site of transaction (e.g., S-PEDRO DRAMERA, ABI COT RAN)
    quantity_kg DECIMAL(15, 3),
    unit_price DECIMAL(10, 2),
    total_price DECIMAL(15, 2),
    amount_received DECIMAL(15, 2),
    remaining_amount DECIMAL(15, 2),
    transaction_type ENUM('purchase', 'sale', 'other') NOT NULL, -- e.g., 'purchase' from supplier, 'sale' to simple user
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (partner_id) REFERENCES partners(id) ON DELETE SET NULL
);

-- Table for received amounts (from the 'MONTANTS RECUS LG' sheet)
CREATE TABLE IF NOT EXISTS received_amounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    received_date DATE NOT NULL,
    amount_fcfa DECIMAL(15, 2) NOT NULL,
    payment_mode VARCHAR(50), -- e.g., 'Cash', 'Cash Transfer'
    supplier_name VARCHAR(100), -- Can be linked to partners or stored as string
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for stock (simplified, could be more complex with product types)
CREATE TABLE IF NOT EXISTS stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) UNIQUE,
    current_quantity DECIMAL(10, 3) NOT NULL DEFAULT 0,
    unit_of_measure VARCHAR(20) DEFAULT 'kg', -- or 'tonnes'
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

