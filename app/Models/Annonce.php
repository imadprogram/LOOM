<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Annonce extends Model
{
    protected $fillable = ['title' , 'description' , 'price' , 'location' , 'status' , 'user_id' , 'category_id' , 'is_boosted' , 'boosted_until'];

    public function coverUrl(): string
    {
        if ($image = $this->images->first()) {
            return asset('storage/'.$image->file_path);
        }

        // The original demo seeder creates these listings without attachments.
        if (preg_match('/^Admin Premium Item ([1-4])$/', $this->title, $match)) {
            return asset('discover/'.(5 - $match[1]).'.webp');
        }
        if (preg_match('/^Imad Product ([1-5])$/', $this->title, $match)) {
            return asset('discover/'.(10 - $match[1]).'.webp');
        }

        return asset('discover/placeholder.svg');
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function images() {
        return $this->hasMany(Image::class)->orderBy('id');
    }

    public function category(){
        return $this->belongsTo(Category::class);
    }
}
