<?php
namespace App\Models;
use CodeIgniter\Model;
class ProductModel extends Model
{
    protected $table='products';
    public function catalog() {
        return $this->select('products.*, categories.name AS category')->join('categories','categories.id=products.category_id')->where('products.status','active');
    }
}
