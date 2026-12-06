<?php

namespace App\Actions\Complaint;

use App\Models\Complaint;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RespondToComplaint
{
    /**
     * Save the Admin response and notify the complainant in one transaction.
     *
     * @param  array{status: string, admin_response: string}  $data
     */
    public function handle(Complaint $complaint, User $admin, array $data): Complaint
    {
        return DB::transaction(function () use ($complaint, $admin, $data): Complaint {
            $complaint->update([
                'status' => $data['status'],
                'admin_response' => $data['admin_response'],
                'handled_by' => $admin->id,
                'responded_at' => now(),
            ]);

            Notification::create([
                'user_id' => $complaint->user_id,
                'type' => 'aduan_diperbarui',
                'message' => "Aduan \"{$complaint->title}\" diperbarui menjadi {$data['status']}.",
                'reference_type' => 'complaint',
                'reference_id' => $complaint->id,
                'read_at' => null,
            ]);

            return $complaint->refresh();
        });
    }
}
