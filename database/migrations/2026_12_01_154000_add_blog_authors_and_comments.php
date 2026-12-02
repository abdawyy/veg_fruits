<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->string('author_name')->nullable()->after('image_path');
            $table->boolean('show_author')->default(true)->after('author_name');
            $table->boolean('show_date')->default(true)->after('show_author');
        });

        Schema::create('blog_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_post_id')->constrained()->cascadeOnDelete();
            $table->string('author_name');
            $table->text('body');
            $table->boolean('is_visible')->default(true);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_comments');

        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn(['author_name', 'show_author', 'show_date']);
        });
    }
};
