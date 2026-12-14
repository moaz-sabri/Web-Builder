<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A customer inquiry/order/booking (table `inquiries`), optionally joined with the item title. */
final class Inquiry extends Model
{
    protected $table = 'inquiries';
    public $timestamps = false;
    protected $guarded = [];
}
