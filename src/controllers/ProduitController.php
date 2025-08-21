<?php
require_once '../models/Product.php';

class ProductController {
    private $productModel;
    
    public function __construct() {
        $this->productModel = new Product();
    }
    
    public function index() {
        $products = $this->productModel->getAllProducts();
        include '../views/products.php';
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'name' => $_POST['name'],
                'description' => $_POST['description'],
                'category_id' => $_POST['category_id'],
                'barcode' => $_POST['barcode'],
                'price' => $_POST['price'],
                'cost' => $_POST['cost'],
                'quantity' => $_POST['quantity'],
                'region_id' => $_POST['region_id']
            ];
            
            if ($this->productModel->addProduct($data)) {
                header('Location: products.php?success=1');
                exit;
            } else {
                $error = "Erreur lors de l'ajout du produit";
            }
        }
        include '../views/add_product.php';
    }
    
    public function edit($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'name' => $_POST['name'],
                'description' => $_POST['description'],
                'category_id' => $_POST['category_id'],
                'barcode' => $_POST['barcode'],
                'price' => $_POST['price'],
                'cost' => $_POST['cost'],
                'quantity' => $_POST['quantity'],
                'region_id' => $_POST['region_id']
            ];
            
            if ($this->productModel->updateProduct($id, $data)) {
                header('Location: products.php?success=1');
                exit;
            } else {
                $error = "Erreur lors de la mise à jour du produit";
            }
        }
        
        $product = $this->productModel->getProductById($id);
        include '../views/edit_product.php';
    }
    
    public function delete($id) {
        if ($this->productModel->deleteProduct($id)) {
            header('Location: products.php?success=1');
            exit;
        } else {
            $error = "Erreur lors de la suppression du produit";
            include '../views/products.php';
        }
    }
    
    public function search() {
        $term = $_GET['term'] ?? '';
        $products = $this->productModel->searchProducts($term);
        include '../views/products.php';
    }
}