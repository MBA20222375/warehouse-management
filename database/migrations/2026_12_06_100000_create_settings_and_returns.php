<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->string('type', 20)->default('company'); // company, individual, institution
            $table->boolean('is_active')->default(true);
            $table->decimal('credit_balance', 12, 2)->default(0);
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('credit_balance', 12, 2)->default(0);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('type', 10); // sales, purchase
            $table->foreignId('sales_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('status', 20)->default('pending'); // pending, completed, cancelled
            $table->string('settlement', 20)->default('refund'); // refund (money back) or credit (credit note)
            $table->decimal('total', 12, 2)->default(0);
            $table->string('reason')->nullable();
            $table->string('notes')->nullable();
            $table->date('returned_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained('returns')->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_factor')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_active', 'last_login_at']));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('is_active'));
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn(['city', 'is_active', 'credit_balance']));
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['city', 'type', 'is_active', 'credit_balance']));
        Schema::dropIfExists('settings');
    }
};
