<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A catalog item/product (table `items`), optionally joined with its category name. */
final class Item extends Model
{
    protected $table = 'items';
    public $timestamps = false;
    protected $guarded = [];
}
