<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->foreignId('pkl_cover_letter_request_id')->nullable()->constrained('pkl_cover_letter_requests')->nullOnDelete();
        });

        // Link older notifications only when the student number identifies one request.
        foreach (DB::table('notifications')->where('type', 'pkl_cover_letter')->get() as $notification) {
            if (! preg_match('/^NIS\/NISN: (.+)$/m', $notification->body, $match)) {
                continue;
            }
            $ids = DB::table('pkl_cover_letter_requests')->where('student_number', trim($match[1]))->pluck('id');
            if ($ids->count() === 1) {
                DB::table('notifications')->where('id', $notification->id)->update(['pkl_cover_letter_request_id' => $ids->first()]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pkl_cover_letter_request_id');
        });
    }
};
