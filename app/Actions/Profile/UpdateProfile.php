<?php

namespace App\Actions\Profile;

use App\Actions\StoreImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdateProfile
{
    public function __construct(private readonly StoreImage $storeImage) {}

    /**
     * Save the profile changes and replace the avatar when a new one is given.
     *
     * @param  array<string, mixed>  $attributes
     * @return bool False when the new avatar could not be stored; the old photo
     *              and the saved profile changes stay in place.
     */
    public function handle(User $user, array $attributes, ?UploadedFile $avatar = null): bool
    {
        $user->fill($attributes);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($avatar === null) {
            return true;
        }

        $oldPath = $user->avatar_path;

        try {
            $user->forceFill(['avatar_path' => $this->storeImage->square($avatar)])->save();
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        if ($oldPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        return true;
    }
}
