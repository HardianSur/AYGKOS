<?php

namespace App\Actions\RoomType\Concerns;

use Illuminate\Http\UploadedFile;

trait NormalizesRoomTypeData
{
    /**
     * @param  array<string, mixed>  $data
     * @return list<UploadedFile>
     */
    private function photos(array $data): array
    {
        $photos = $data['photos'] ?? [];

        if (! is_array($photos)) {
            return [];
        }

        $files = [];

        foreach ($photos as $photo) {
            if ($photo instanceof UploadedFile) {
                $files[] = $photo;
            }
        }

        return $files;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function categories(array $data): array
    {
        $categories = $data['photo_categories'] ?? [];

        if (! is_array($categories)) {
            return [];
        }

        $values = [];

        foreach ($categories as $category) {
            $values[] = is_string($category) && $category !== '' ? $category : 'kamar';
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function ids(array $data, string $key): array
    {
        $values = $data[$key] ?? [];

        if (! is_array($values)) {
            return [];
        }

        $ids = [];

        foreach ($values as $value) {
            if (is_string($value) && $value !== '') {
                $ids[] = $value;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function specifications(array $data): array
    {
        $values = $data['specifications'] ?? [];

        if (! is_array($values)) {
            return [];
        }

        $specifications = [];

        foreach ($values as $id => $value) {
            if (is_string($id) && $id !== '' && is_scalar($value)) {
                $specifications[$id] = (string) $value;
            }
        }

        return $specifications;
    }
}
