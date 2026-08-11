CREATE TABLE IF NOT EXISTS Categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO Categories (name) VALUES 
('Beverages'), 
('Snacks'), 
('Electronics');

ALTER TABLE Products DROP COLUMN category;
ALTER TABLE Products ADD COLUMN category_id INT AFTER name;
ALTER TABLE Products ADD FOREIGN KEY (category_id) REFERENCES Categories(id) ON DELETE SET NULL ON UPDATE CASCADE;
