<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->json('presentation_snapshot')->nullable();
            $table->string('template_version', 32)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('certificates')->whereNotNull('presentation_snapshot')->exists()) {
            throw new RuntimeException('Export certificate presentation snapshots before rolling back this migration.');
        }

        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropColumn(['presentation_snapshot', 'template_version']);
        });
    }
};
