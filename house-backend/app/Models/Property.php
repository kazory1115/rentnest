<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * @var list<string>
     */
    protected $appends = ['is_newly_listed'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PropertyCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PropertyCategory::class);
    }

    /** @return BelongsTo<PropertyType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    /** @return HasMany<PropertyImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class);
    }

    /** @return BelongsToMany<Feature, $this> */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'property_feature');
    }

    /** @return BelongsToMany<Furniture, $this> */
    public function furniture(): BelongsToMany
    {
        return $this->belongsToMany(Furniture::class, 'property_furniture');
    }

    /** @return BelongsToMany<Amenity, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity');
    }

    /** @return BelongsToMany<LivingConvenience, $this> */
    public function livingConveniences(): BelongsToMany
    {
        return $this->belongsToMany(LivingConvenience::class, 'property_living_convenience');
    }

    /** @return BelongsToMany<TransportationOption, $this> */
    public function transportationOptions(): BelongsToMany
    {
        return $this->belongsToMany(TransportationOption::class, 'property_transportation');
    }

    /** @return BelongsToMany<IdentityRequirement, $this> */
    public function identityRequirements(): BelongsToMany
    {
        return $this->belongsToMany(IdentityRequirement::class, 'property_identity_requirement');
    }

    /**
     * 收藏此物件的使用者。
     *
     * @return BelongsToMany<User, $this>
     */
    public function favoritedBy(): BelongsToMany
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
