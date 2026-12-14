<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An item category (table `categories`), with a computed `items_count`. */
final class Category extends Model
{
    protected $table = 'categories';
    public $timestamps = false;
    protected $guarded = [];
}
