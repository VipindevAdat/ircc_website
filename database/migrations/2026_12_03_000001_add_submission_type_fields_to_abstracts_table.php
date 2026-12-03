<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Submission type + type-specific fields. All nullable: abstracts created
     * before this change have no type; drafts must pick one on next save.
     */
    public function up(): void
    {
        Schema::table('abstracts', function (Blueprint $table) {
            $table->string('submission_type', 32)->nullable()->after('abstract_domain');
            $table->unsignedSmallInteger('papers_reviewed')->nullable()->after('abstract_content');
            $table->text('problem_statement')->nullable()->after('papers_reviewed');
            $table->text('hypothesis')->nullable()->after('problem_statement');
            $table->text('progress_till_now')->nullable()->after('hypothesis');
            $table->text('methodology')->nullable()->after('progress_till_now');
            $table->text('experiments')->nullable()->after('methodology');
            $table->text('results_analysis')->nullable()->after('experiments');
            $table->text('conclusions')->nullable()->after('results_analysis');
            $table->boolean('poster_opt_in')->nullable()->after('references');
        });
    }

    public function down(): void
    {
        Schema::table('abstracts', function (Blueprint $table) {
            $table->dropColumn([
                'submission_type',
                'papers_reviewed',
                'problem_statement',
                'hypothesis',
                'progress_till_now',
                'methodology',
                'experiments',
                'results_analysis',
                'conclusions',
                'poster_opt_in',
            ]);
        });
    }
};
