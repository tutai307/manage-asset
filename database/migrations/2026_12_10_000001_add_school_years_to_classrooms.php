<?php

use App\Services\SchoolYear;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            // The school year the class belongs to, e.g. "2026-2027". A class name is unique
            // within one school year, so 7A can exist again every year.
            $table->string('school_year', 9)->nullable()->after('grade');
            // Set when the class's students moved up a grade: the class is kept read-only, so its
            // assignments and marks can still be looked at.
            $table->timestamp('archived_at')->nullable();
            $table->index(['school_year', 'archived_at']);
        });

        // Every class so far belongs to the current year.
        DB::table('classrooms')->update(['school_year' => SchoolYear::current()]);

        Schema::table('users', function (Blueprint $table) {
            // A grade 9 student who left school: the account is locked, and deleted a year later.
            $table->timestamp('graduated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('graduated_at'));
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropIndex(['school_year', 'archived_at']);
            $table->dropColumn(['school_year', 'archived_at']);
        });
    }
};
