<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A landing-page section (table `sections`). `data` is JSON text; SectionService decodes it. */
final class Section extends Model
{
    protected $table = 'sections';
    public $timestamps = false;
    protected $guarded = [];
}
