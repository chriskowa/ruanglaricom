<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('runlink_pages')) {
            return;
        }

        Schema::table('runlink_pages', function (Blueprint $table) {
            if (! Schema::hasColumn('runlink_pages', 'bg_type')) {
                $table->string('bg_type', 20)->default('theme')->after('header_layout');
            }
            if (! Schema::hasColumn('runlink_pages', 'bg_color')) {
                $table->string('bg_color', 7)->nullable()->after('bg_type');
            }
            if (! Schema::hasColumn('runlink_pages', 'bg_color_end')) {
                $table->string('bg_color_end', 7)->nullable()->after('bg_color');
            }
            if (! Schema::hasColumn('runlink_pages', 'bg_gradient_angle')) {
                $table->string('bg_gradient_angle', 12)->default('135deg')->after('bg_color_end');
            }
            if (! Schema::hasColumn('runlink_pages', 'bg_image')) {
                $table->string('bg_image', 255)->nullable()->after('bg_gradient_angle');
            }
            if (! Schema::hasColumn('runlink_pages', 'bg_image_mode')) {
                $table->string('bg_image_mode', 20)->default('cover')->after('bg_image');
            }
            if (! Schema::hasColumn('runlink_pages', 'bg_overlay_opacity')) {
                $table->unsignedTinyInteger('bg_overlay_opacity')->default(35)->after('bg_image_mode');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('runlink_pages')) {
            return;
        }

        Schema::table('runlink_pages', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('runlink_pages', 'bg_type') ? 'bg_type' : null,
                Schema::hasColumn('runlink_pages', 'bg_color') ? 'bg_color' : null,
                Schema::hasColumn('runlink_pages', 'bg_color_end') ? 'bg_color_end' : null,
                Schema::hasColumn('runlink_pages', 'bg_gradient_angle') ? 'bg_gradient_angle' : null,
                Schema::hasColumn('runlink_pages', 'bg_image') ? 'bg_image' : null,
                Schema::hasColumn('runlink_pages', 'bg_image_mode') ? 'bg_image_mode' : null,
                Schema::hasColumn('runlink_pages', 'bg_overlay_opacity') ? 'bg_overlay_opacity' : null,
            ]);
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
