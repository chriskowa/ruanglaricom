<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('runlink_pages')) {
            Schema::create('runlink_pages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->boolean('is_enabled')->default(true);
                $table->boolean('admin_disabled')->default(false)->index();
                $table->text('admin_disabled_reason')->nullable();
                $table->timestamp('admin_disabled_at')->nullable();
                $table->foreignId('admin_disabled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_featured')->default(false)->index();
                $table->timestamp('username_changed_at')->nullable();
                $table->string('headline', 120)->nullable();
                $table->text('bio')->nullable();
                $table->string('cover_image', 255)->nullable();
                $table->string('theme_preset', 30)->default('editorial_paper');
                $table->string('accent_color', 20)->nullable();
                $table->string('button_style', 20)->default('solid'); // solid | outline | soft
                $table->string('heading_font', 30)->default('inter_tight'); // inter_tight | sora | space_grotesk
                $table->string('header_layout', 15)->default('center'); // center | left
                $table->json('sections_config')->nullable();
                $table->json('social_links')->nullable();
                $table->string('seo_title', 120)->nullable();
                $table->string('seo_description', 255)->nullable();
                $table->unsignedBigInteger('view_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('runlink_links')) {
            Schema::create('runlink_links', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('type', 20)->default('link'); // link | cta | whatsapp | community | affiliate
                $table->string('title', 100);
                $table->string('subtitle', 160)->nullable();
                $table->string('url', 500);
                $table->string('thumbnail_path', 255)->nullable();
                $table->boolean('is_highlighted')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->unsignedBigInteger('click_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('runlink_digital_products')) {
            Schema::create('runlink_digital_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('slug', 120);
                $table->string('title', 140);
                $table->string('summary', 220)->nullable();
                $table->text('description')->nullable();
                $table->string('category', 30)->default('guide'); // ebook | training_plan | spreadsheet | checklist | guide | bundle | other
                $table->string('thumbnail_path', 255)->nullable();
                $table->string('preview_url', 500)->nullable();
                $table->string('file_path', 255);
                $table->string('file_original_name', 255);
                $table->string('file_mime', 120)->nullable();
                $table->unsignedBigInteger('file_size_bytes')->default(0);
                $table->decimal('price', 12, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('moderation_status', 20)->default('approved')->index(); // pending | approved | suspended | rejected
                $table->text('moderation_note')->nullable();
                $table->json('moderation_meta')->nullable();
                $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('moderated_at')->nullable();
                $table->unsignedInteger('sales_count')->default(0);
                $table->unsignedInteger('download_count')->default(0);
                $table->boolean('is_featured')->default(false)->index();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['user_id', 'slug']);
            });
        }

        if (! Schema::hasTable('runlink_digital_orders')) {
            Schema::create('runlink_digital_orders', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_number', 50)->unique();
                $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('runlink_digital_products')->cascadeOnDelete();
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('fee_percent', 5, 2)->default(5.00);
                $table->decimal('platform_fee_amount', 12, 2)->default(0);
                $table->decimal('seller_amount', 12, 2)->default(0);
                $table->string('status', 20)->default('pending')->index(); // pending | paid | completed | disputed | refunded | cancelled
                $table->string('midtrans_order_id', 100)->nullable()->unique();
                $table->string('snap_token', 255)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('escrow_locked_at')->nullable();
                $table->timestamp('escrow_release_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedSmallInteger('download_count')->default(0);
                $table->unsignedSmallInteger('max_downloads')->default(10);
                $table->timestamp('last_downloaded_at')->nullable();
                $table->text('dispute_reason')->nullable();
                $table->string('dispute_resolution', 40)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('runlink_reports')) {
            Schema::create('runlink_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('runlink_page_id')->nullable()->constrained('runlink_pages')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('runlink_digital_products')->nullOnDelete();
                $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 30); // scam | phishing | copyright | not_running | inappropriate | broken_file | other
                $table->text('details')->nullable();
                $table->string('status', 20)->default('open')->index(); // open | reviewing | resolved | dismissed
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('handled_at')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('fee_configs') && ! DB::table('fee_configs')->where('module', 'runlink_digital')->exists()) {
            DB::table('fee_configs')->insert([
                'module' => 'runlink_digital',
                'fee_percentage' => 5.00,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('runlink_reports');
        Schema::dropIfExists('runlink_digital_orders');
        Schema::dropIfExists('runlink_digital_products');
        Schema::dropIfExists('runlink_links');
        Schema::dropIfExists('runlink_pages');
    }
};
