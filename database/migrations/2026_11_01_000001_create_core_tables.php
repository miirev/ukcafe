<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('username', 50)->nullable()->unique();   // staf (Kasir/Manajer)
            $t->string('phone', 20)->nullable()->unique();      // pelanggan
            $t->string('password');
            $t->enum('role', ['kasir', 'manajer', 'pelanggan']);
            $t->boolean('must_change_password')->default(false);
            $t->string('api_token', 64)->nullable()->unique();  // sha256 dari token APK
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->nullable();
            $t->string('nama', 50)->unique();
            $t->timestamps();
        });

        Schema::create('ingredients', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->nullable()->unique();
            $t->string('nama', 100);
            $t->string('nama_key', 100)->unique();               
            $t->enum('satuan', ['g', 'ml', 'pcs']);              
            $t->decimal('stok', 14, 3)->default(0);
            $t->decimal('stok_minimum', 14, 3)->default(0);
            $t->decimal('harga_per_satuan', 14, 4)->default(0);  
            $t->date('harga_diperbarui')->nullable();
            $t->timestamps();
        });

        Schema::create('menus', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->nullable()->unique();
            $t->string('nama', 100);
            $t->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $t->unsignedInteger('harga_jual');
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $t->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $t->decimal('takaran', 14, 3);
            $t->timestamps();
            $t->unique(['menu_id', 'ingredient_id']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('nomor', 20)->nullable()->unique();
            $t->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();       
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->restrictOnDelete();   
            $t->string('nama_pelanggan', 100)->nullable();
            $t->unsignedTinyInteger('meja');
            $t->enum('metode_bayar', ['Tunai', 'QRIS']);
            $t->string('catatan', 200)->nullable();
            $t->enum('status', ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'])->default('Baru');
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('service');
            $t->unsignedBigInteger('pajak');
            $t->unsignedBigInteger('total');
            $t->timestamps();
            $t->index('status');
            $t->index(['user_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('menu_id')->constrained('menus')->restrictOnDelete();
            $t->string('nama_menu', 100);               
            $t->unsignedInteger('harga');               
            $t->unsignedSmallInteger('qty');
            $t->unsignedBigInteger('subtotal');
        });

        Schema::create('order_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $t->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $t->decimal('jumlah', 14, 3);
        });

        Schema::create('stock_ins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $t->date('tanggal');
            $t->decimal('jumlah', 14, 3);
            $t->unsignedBigInteger('total_biaya')->nullable();
            $t->string('pemasok', 100)->nullable();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
        });

        DB::statement('ALTER TABLE ingredients ADD CONSTRAINT chk_ing_stok CHECK (stok >= 0 AND stok_minimum >= 0)');
        DB::statement('ALTER TABLE recipes ADD CONSTRAINT chk_rec_takaran CHECK (takaran > 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_oi_qty CHECK (qty > 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_ord_meja CHECK (meja BETWEEN 1 AND 10)');
    }

    public function down(): void
    {
        foreach (['settings', 'stock_ins', 'order_usages', 'order_items', 'orders', 'recipes', 'menus', 'ingredients', 'categories', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
