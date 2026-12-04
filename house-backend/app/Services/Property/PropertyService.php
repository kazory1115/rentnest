<?php

namespace App\Services\Property;

use App\Enums\UserRole;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

class PropertyService
{
    /** @var array<int, string> */
    private const WRITABLE_FIELDS = [
        'category_id',
        'type_id',
        'title',
        'description',
        'address',
        'city',
        'district',
        'lat',
        'lon',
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
        'price_per_ping',
        'monthly_rent',
        'business_type',
        'included_equipment',
        'reason_for_transfer',
    ];

    /** @var array<int, string> */
    private const NULLABLE_FIELDS = [
        'description',
        'construction_year',
        'floor',
        'total_floors',
        'lease_type',
        'move_in_date',
        'price_per_ping',
        'monthly_rent',
        'business_type',
        'included_equipment',
        'reason_for_transfer',
    ];

    public function __construct(
        private readonly PropertyQueryService $queries,
        private readonly PropertyRelationshipService $relationships,
        private readonly PropertyImageService $images,
    ) {}

    public function create(User $owner, array $data): Property
    {
        $this->assertOwnTransactionBoundary();
        $this->ensureCanCreate($owner);

        $newPaths = [];

        try {
            DB::beginTransaction();

            $property = $owner->properties()->create($this->writableAttributes($data));
            $this->relationships->sync($property, $data);

            $files = $data['images'] ?? [];
            $this->images->ensureCapacity($property, count($files));
            $this->images->storeMany($property, $files, $newPaths);

            $result = $this->queries->loadAfterWrite($property);

            DB::commit();
        } catch (Throwable $exception) {
            $this->rollbackSafely($exception);
            $this->images->deleteRelativePaths($newPaths);

            throw $exception;
        }

        return $result;
    }

    public function update(User $actor, Property $property, array $data): Property
    {
        $this->assertOwnTransactionBoundary();
        $this->ensureCanManage($actor, $property);

        $newPaths = [];
        $oldStoredValues = [];
        $queuedOldPaths = [];

        try {
            DB::beginTransaction();

            $lockedProperty = Property::query()->lockForUpdate()->findOrFail($property->getKey());
            $this->ensureCanManage($actor, $lockedProperty);

            $deleteIds = $data['delete_images'] ?? [];
            $imagesToDelete = $deleteIds === []
                ? collect()
                : $lockedProperty->images()->whereKey($deleteIds)->lockForUpdate()->get();
            $newFiles = $data['images'] ?? [];

            $this->images->ensureCapacity($lockedProperty, count($newFiles), $imagesToDelete->count());

            $lockedProperty->update($this->writableAttributes($data, clearMissingNullable: true));
            $this->relationships->sync($lockedProperty, $data, clearMissing: true);

            $oldStoredValues = $imagesToDelete->pluck('image_path')->all();
            $imagesToDelete->each->delete();
            $queuedOldPaths = $this->images->queueStoredValuesForDeletion($oldStoredValues);

            $this->images->storeMany($lockedProperty, $newFiles, $newPaths);

            $result = $this->queries->loadAfterWrite($lockedProperty);

            DB::commit();
        } catch (Throwable $exception) {
            $this->rollbackSafely($exception);
            $this->images->deleteRelativePaths($newPaths);

            throw $exception;
        }

        $this->images->deleteRelativePaths($queuedOldPaths);

        return $result;
    }

    /** @return Collection<int, PropertyImage> */
    public function uploadImages(User $actor, Property $property, array $files): Collection
    {
        $this->assertOwnTransactionBoundary();
        $this->ensureCanManage($actor, $property);
        $newPaths = [];

        try {
            DB::beginTransaction();

            $lockedProperty = Property::query()->lockForUpdate()->findOrFail($property->getKey());
            $this->ensureCanManage($actor, $lockedProperty);
            $this->images->ensureCapacity($lockedProperty, count($files));

            $storedImages = $this->images->storeMany($lockedProperty, $files, $newPaths);

            DB::commit();

            return $storedImages;
        } catch (Throwable $exception) {
            $this->rollbackSafely($exception);
            $this->images->deleteRelativePaths($newPaths);

            throw $exception;
        }
    }

    public function delete(User $actor, Property $property): void
    {
        $this->assertOwnTransactionBoundary();
        $this->ensureCanManage($actor, $property);
        $storedValues = [];
        $queuedPaths = [];

        try {
            DB::beginTransaction();

            $lockedProperty = Property::query()->lockForUpdate()->findOrFail($property->getKey());
            $this->ensureCanManage($actor, $lockedProperty);
            $storedValues = $lockedProperty->images()->pluck('image_path')->all();
            $queuedPaths = $this->images->queueStoredValuesForDeletion($storedValues);
            $lockedProperty->delete();

            DB::commit();
        } catch (Throwable $exception) {
            $this->rollbackSafely($exception);

            throw $exception;
        }

        $this->images->deleteRelativePaths($queuedPaths);
    }

    public function recordView(Property $property): int
    {
        $property->increment('view_count');

        return (int) $property->refresh()->view_count;
    }

    private function ensureCanManage(User $actor, Property $property): void
    {
        $this->ensureCanCreate($actor);

        if (! $actor->isAdmin() && $actor->getKey() !== $property->user_id) {
            throw new AuthorizationException('未授權');
        }
    }

    private function ensureCanCreate(User $actor): void
    {
        if (! $actor->hasAnyRole(UserRole::Owner, UserRole::Admin)) {
            throw new AuthorizationException('未授權，只有屋主或管理員可以管理物件。');
        }
    }

    /** @return array<string, mixed> */
    private function writableAttributes(array $data, bool $clearMissingNullable = false): array
    {
        $attributes = Arr::only($data, self::WRITABLE_FIELDS);

        if ($clearMissingNullable) {
            foreach (self::NULLABLE_FIELDS as $field) {
                if (! array_key_exists($field, $data)) {
                    $attributes[$field] = null;
                }
            }
        }

        return $attributes;
    }

    private function assertOwnTransactionBoundary(): void
    {
        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'PropertyService file operations cannot run inside an existing database transaction.',
            );
        }
    }

    private function rollbackSafely(Throwable $originalException): void
    {
        try {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        } catch (Throwable $rollbackException) {
            Log::critical('Property transaction rollback failed.', [
                'original_exception' => $originalException->getMessage(),
                'rollback_exception' => $rollbackException->getMessage(),
            ]);
        }
    }
}
