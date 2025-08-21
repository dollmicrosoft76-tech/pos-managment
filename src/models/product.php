<?php
class Product {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getAllProducts() {
        $conn = $this->db->getConnection();
        $stmt = $conn->query("SELECT * FROM products");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getProductById($id) {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function addProduct($data) {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("
            INSERT INTO products 
            (name, description, category_id, barcode, price, cost, quantity, region_id) 
            VALUES 
            (:name, :description, :category_id, :barcode, :price, :cost, :quantity, :region_id)
        ");
        
        return $stmt->execute([
            ':name' => $data['name'],
            ':description' => $data['description'],
            ':category_id' => $data['category_id'],
            ':barcode' => $data['barcode'],
            ':price' => $data['price'],
            ':cost' => $data['cost'],
            ':quantity' => $data['quantity'],
            ':region_id' => $data['region_id']
        ]);
    }
    
    public function updateProduct($id, $data) {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("
            UPDATE products SET 
            name = :name,
            description = :description,
            category_id = :category_id,
            barcode = :barcode,
            price = :price,
            cost = :cost,
            quantity = :quantity,
            region_id = :region_id
            WHERE id = :id
        ");
        
        $data['id'] = $id;
        return $stmt->execute($data);
    }
    
    public function deleteProduct($id) {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
    
    public function searchProducts($term) {
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("
            SELECT * FROM products 
            WHERE name LIKE :term 
            OR barcode LIKE :term
        ");
        $stmt->bindValue(':term', "%$term%");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}