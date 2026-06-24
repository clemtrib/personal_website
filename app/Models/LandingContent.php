<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingContent extends Model
{
    protected $fillable = [
        'badge_text',
        'hero_title_line2',
        'hero_description',
        'cta_text',
        'card1_title',
        'card1_description',
        'card2_title',
        'card2_description',
        'card3_title',
        'card3_description',
        'pricing_title',
        'pricing_subtitle',
    ];
}
