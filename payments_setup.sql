-- Create payments table
CREATE TABLE IF NOT EXISTS payment_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    property_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_type ENUM('full', 'installment') NOT NULL,
    installment_count INT DEFAULT 1,
    remaining_installments INT DEFAULT 0,
    remaining_amount DECIMAL(10, 2) DEFAULT 0,
    status ENUM('pending', 'in_progress', 'completed', 'expired') DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    last_payment_date DATETIME DEFAULT NULL,
    next_due_date DATETIME DEFAULT NULL,
    FOREIGN KEY (tenant_id) REFERENCES tenant(tenant_id),
    FOREIGN KEY (property_id) REFERENCES property(property_id)
);

-- Create payment_installments table
CREATE TABLE IF NOT EXISTS payment_installments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    transaction_id VARCHAR(255) NOT NULL,
    paid_at DATETIME NOT NULL,
    FOREIGN KEY (payment_id) REFERENCES payment_queue(id)
);

-- Add a status column to properties table if it doesn't exist
ALTER TABLE property
ADD COLUMN IF NOT EXISTS status ENUM('active', 'pending_deletion', 'deleted') DEFAULT 'active'; 