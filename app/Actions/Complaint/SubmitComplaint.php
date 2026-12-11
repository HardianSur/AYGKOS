<?php

namespace App\Actions\Complaint;

use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SubmitComplaint
{
    /**
     * Store a complaint and its private attachments as one unit.
     *
     * The database rows and the written files are rolled back together: any
     * failure removes the files that were already stored before rethrowing.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): Complaint
    {
        $written = [];

        try {
            return DB::transaction(function () use ($user, $data, &$written): Complaint {
                $complaint = $user->complaints()->create([
                    'kost_id' => $this->kostId($data),
                    'room_type_id' => $this->roomTypeId($data),
                    'category' => $data['category'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'status' => 'baru',
                ]);

                foreach ($this->attachments($data) as $file) {
                    $path = $file->store("complaints/{$complaint->id}", 'local');

                    if ($path === false) {
                        throw new RuntimeException('The complaint attachment could not be stored.');
                    }

                    $written[] = $path;

                    $complaint->attachments()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                    ]);
                }

                return $complaint;
            });
        } catch (Throwable $exception) {
            if ($written !== []) {
                Storage::disk('local')->delete($written);
            }

            throw $exception;
        }
    }

    /**
     * Only a laporan_kost keeps the chosen kost; other categories are dropped.
     *
     * @param  array<string, mixed>  $data
     */
    private function kostId(array $data): ?string
    {
        if (($data['category'] ?? null) !== 'laporan_kost') {
            return null;
        }

        $kostId = $data['kost_id'] ?? null;

        return is_string($kostId) && $kostId !== '' ? $kostId : null;
    }

    /**
     * Only a laporan_kost keeps the chosen room type; other categories drop it.
     *
     * @param  array<string, mixed>  $data
     */
    private function roomTypeId(array $data): ?string
    {
        if (($data['category'] ?? null) !== 'laporan_kost') {
            return null;
        }

        $roomTypeId = $data['room_type_id'] ?? null;

        return is_string($roomTypeId) && $roomTypeId !== '' ? $roomTypeId : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<UploadedFile>
     */
    private function attachments(array $data): array
    {
        $attachments = $data['attachments'] ?? [];

        if (! is_array($attachments)) {
            return [];
        }

        $files = [];

        foreach ($attachments as $attachment) {
            if ($attachment instanceof UploadedFile) {
                $files[] = $attachment;
            }
        }

        return $files;
    }
}
