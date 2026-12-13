<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Field;
use App\Models\FieldPhoto;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FieldService
{
    public function __construct(private ImageKitService $imageKit) {}

    // ---------------------------------------------------------- Player side

    public function search(array $filters): LengthAwarePaginator
    {
        $query = Field::active()->with(['coverPhoto', 'area.city']);

        if (! empty($filters['area_id'])) {
            $query->inArea((int) $filters['area_id']);
        }

        if (! empty($filters['city_id'])) {
            $query->whereHas('area', fn ($q) => $q->where('city_id', $filters['city_id']));
        }

        if (! empty($filters['q'])) {
            $query->where('name', 'like', '%' . $filters['q'] . '%');
        }

        if (isset($filters['lat'], $filters['lng'])) {
            $query->near((float) $filters['lat'], (float) $filters['lng'], (float) ($filters['radius'] ?? 10));
        } else {
            $query->latest();
        }

        return $query->paginate(15);
    }

    // ----------------------------------------------------------- Owner side

    public function create(User $owner, array $data): Field
    {
        return DB::transaction(function () use ($owner, $data) {
            $field = Field::create([
                'owner_id'       => $owner->id,
                'area_id'        => $data['area_id'],
                'name'           => $data['name'],
                'description'    => $data['description'] ?? null,
                'address'        => $data['address'],
                'latitude'       => $data['latitude'],
                'longitude'      => $data['longitude'],
                'price_per_hour' => $data['price_per_hour'],
                'slot_minutes'   => $data['slot_minutes'] ?? 60,
                'status'         => $data['status'] ?? Field::STATUS_ACTIVE,
            ]);

            $this->syncWorkingHours($field, $data['working_hours']);

            return $field;
        });
    }

    public function update(Field $field, array $data): Field
    {
        return DB::transaction(function () use ($field, $data) {
            $field->update(collect($data)->except('working_hours')->all());

            if (isset($data['working_hours'])) {
                $this->syncWorkingHours($field, $data['working_hours']);
            }

            return $field;
        });
    }

    public function delete(Field $field): void
    {
        $hasUpcoming = $field->bookings()->blocking()->where('ends_at', '>', now())->exists();

        if ($hasUpcoming) {
            abort(409, 'This field has upcoming bookings and cannot be deleted.');
        }

        $field->delete(); // soft delete
    }

    private function syncWorkingHours(Field $field, array $hours): void
    {
        foreach ($hours as $h) {
            if ($h['close_time'] <= $h['open_time']) {
                throw ValidationException::withMessages([
                    'working_hours' => 'close_time must be after open_time.',
                ]);
            }
        }

        $field->workingHours()->delete();

        $field->workingHours()->createMany(
            collect($hours)->map(fn ($h) => [
                'day_of_week' => $h['day_of_week'],
                'open_time'   => $h['open_time'],
                'close_time'  => $h['close_time'],
            ])->all()
        );
    }

    // --------------------------------------------------------------- Photos

    /** @param UploadedFile[] $files */
    public function addPhotos(Field $field, array $files): Collection
    {
        $max = config('booking.max_photos_per_field');

        if ($field->photos()->count() + count($files) > $max) {
            abort(422, "A field can have at most {$max} photos.");
        }

        // الرفع على ImageKit بيتم برا الـ transaction
        $uploaded = [];
        try {
            foreach ($files as $file) {
                $uploaded[] = $this->imageKit->upload($file, "fields/{$field->id}");
            }
        } catch (\Throwable $e) {
            $this->cleanup($uploaded);
            throw $e;
        }

        try {
            return DB::transaction(function () use ($field, $uploaded) {
                $hasCover = $field->photos()->where('is_cover', true)->exists();
                $order    = (int) $field->photos()->max('sort_order');

                return collect($uploaded)->map(fn ($u, $i) => $field->photos()->create([
                    'imagekit_file_id' => $u['file_id'],
                    'url'              => $u['url'],
                    'thumbnail_url'    => $u['thumbnail_url'],
                    'is_cover'         => ! $hasCover && $i === 0,
                    'sort_order'       => ++$order,
                ]));
            });
        } catch (\Throwable $e) {
            $this->cleanup($uploaded); // نمسح من ImageKit لو الداتابيز فشلت
            throw $e;
        }
    }

    public function deletePhoto(FieldPhoto $photo): void
    {
        $fileId = $photo->imagekit_file_id;

        DB::transaction(function () use ($photo) {
            $wasCover = $photo->is_cover;
            $field    = $photo->field;

            $photo->delete();

            if ($wasCover) {
                $field->photos()->first()?->update(['is_cover' => true]);
            }
        });

        $this->imageKit->delete($fileId);
    }

    public function setCover(Field $field, FieldPhoto $photo): FieldPhoto
    {
        DB::transaction(function () use ($field, $photo) {
            $field->photos()->update(['is_cover' => false]);
            $photo->update(['is_cover' => true]);
        });

        return $photo->refresh();
    }

    private function cleanup(array $uploaded): void
    {
        foreach ($uploaded as $u) {
            $this->imageKit->delete($u['file_id']);
        }
    }
}
