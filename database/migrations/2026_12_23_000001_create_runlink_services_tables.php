<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('runlink_services')) {
            Schema::create('runlink_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('slug', 120);
                $table->string('title', 140);
                $table->string('summary', 220)->nullable();
                $table->text('description')->nullable();
                $table->string('category', 30)->default('shoe_care');
                $table->string('service_mode', 30)->default('drop_off'); // drop_off | pickup_delivery | home_service | online
                $table->string('service_area', 120)->nullable();
                $table->string('thumbnail_path', 255)->nullable();
                $table->string('booking_mode', 20)->default('direct'); // direct | request
                $table->boolean('is_active')->default(true);
                $table->string('moderation_status', 20)->default('approved')->index(); // pending | approved | suspended | rejected
                $table->text('moderation_note')->nullable();
                $table->json('moderation_meta')->nullable();
                $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('moderated_at')->nullable();
                $table->unsignedInteger('orders_count')->default(0);
                $table->boolean('is_featured')->default(false)->index();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['user_id', 'slug']);
            });
        }

        if (! Schema::hasTable('runlink_service_packages')) {
            Schema::create('runlink_service_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained('runlink_services')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('description', 255)->nullable();
                $table->decimal('price', 12, 2);
                $table->string('duration_label', 60)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('runlink_service_orders')) {
            Schema::create('runlink_service_orders', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_number', 50)->unique();
                $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('service_id')->constrained('runlink_services')->cascadeOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('runlink_service_packages')->nullOnDelete();
                $table->string('service_title_snapshot', 140);
                $table->string('package_name_snapshot', 100);
                $table->unsignedSmallInteger('qty')->default(1);
                $table->decimal('unit_price', 12, 2);
                $table->decimal('amount', 12, 2);
                $table->decimal('fee_percent', 5, 2)->default(5.00);
                $table->decimal('platform_fee_amount', 12, 2)->default(0);
                $table->decimal('seller_amount', 12, 2)->default(0);
                $table->string('status', 20)->default('pending')->index(); // requested | pending | paid | in_progress | ready | completed | disputed | refunded | cancelled | declined
                $table->string('fulfillment_mode', 30)->nullable();
                $table->date('preferred_date')->nullable();
                $table->string('pickup_address', 255)->nullable();
                $table->text('customer_note')->nullable();
                $table->text('seller_note')->nullable();
                $table->string('midtrans_order_id', 100)->nullable()->unique();
                $table->string('snap_token', 255)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('escrow_locked_at')->nullable();
                $table->timestamp('ready_at')->nullable();
                $table->timestamp('auto_complete_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('dispute_reason')->nullable();
                $table->string('dispute_resolution', 40)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('fee_configs') && ! DB::table('fee_configs')->where('module', 'runlink_service')->exists()) {
            DB::table('fee_configs')->insert([
                'module' => 'runlink_service',
                'fee_percentage' => 5.00,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('runlink_service_orders');
        Schema::dropIfExists('runlink_service_packages');
        Schema::dropIfExists('runlink_services');
    }
};
