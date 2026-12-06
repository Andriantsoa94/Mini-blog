<?php
namespace app\controllers;

use app\models\ProductModel;
use flight\Engine;
use Flight;

class ProductController {

    public function allProducts(){
        $productmodel=new ProductModel(Flight::db());
        $products=$productmodel->getAll();
        Flight::render('liste', ['products' => $products]);
    }

    public function produit($id){
        $productmodel=new ProductModel(Flight::db());
        $product=$productmodel->getProduct($id);
        Flight::render('produit', ['product' => $product]);
    }
}

?>