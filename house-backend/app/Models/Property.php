<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'address',
        'city',
        'district',
        'lat',
        'lon',
        'longitude',
        'latitude',
        'type_id',
        'price',
        'size',
        'bedrooms',
        'bathrooms',
        'construction_year',
        'floor',
        'total_floors',
        'lease_type',
        'move_in_date',
        'gender_requirement',
        'view_count',
        'price_per_ping',
        'monthly_rent',
        'business_type',
        'included_equipment',
        'reason_for_transfer',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'type_id' => 'integer',
            'user_id' => 'integer',
            'lat' => 'decimal:7',
            'lon' => 'decimal:7',
            'price' => 'integer',
            'size' => 'float',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'construction_year' => 'integer',
            'floor' => 'integer',
            'total_floors' => 'integer',
            'move_in_date' => 'date:Y-m-d',
            'view_count' => 'integer',
            'price_per_ping' => 'decimal:2',
            'monthly_rent' => 'integer',
        ];
    }

    /**
     * 將虛擬屬性附加到模型的 JSON 格式中。
     *
     * @var array
     */
    protected $appends = ['is_newly_listed'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(PropertyCategory::class);
    }

    public function type()
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function images()
    {
        return $this->hasMany(PropertyImage::class);
    }

    public function features()
    {
        return $this->belongsToMany(Feature::class, 'property_feature');
    }

    public function furniture()
    {
        return $this->belongsToMany(Furniture::class, 'property_furniture');
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity');
    }

    public function livingConveniences()
    {
        return $this->belongsToMany(LivingConvenience::class, 'property_living_convenience');
    }

    public function transportationOptions()
    {
        return $this->belongsToMany(TransportationOption::class, 'property_transportation');
    }

    public function identityRequirements()
    {
        return $this->belongsToMany(IdentityRequirement::class, 'property_identity_requirement');
    }

    /**
     * 收藏此物件的使用者。
     */
    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'user_property_favorites');
    }

    /**
     * getIsNewlyListedAttribute
     * 判斷此物件是否為一週內新上架的 accessor。
     *
     * @return bool
     */
    public function getIsNewlyListedAttribute()
    {
        return $this->created_at?->gt(now()->subDays(3)) ?? false;
    }
}
