<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date');
            $table->string('category');
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'card', 'bank_transfer'])->default('cash');
            // When paid in cash from the till, the expense is tied to the open shift
            // and deducted from that shift's expected cash.
            $table->boolean('paid_from_till')->default(false);
            $table->foreignId('shift_id')->nullable()->constrained('clerk_balancings')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->index('expense_date');
        });

        $moduleId = DB::table('modules')->insertGetId([
            'name'        => 'Expense Management',
            'description' => 'Record and review business expenses',
            'icon'        => 'receipt',
            'route'       => 'expenses.index',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $roleIds = DB::table('roles')->whereIn('name', ['Admin', 'Manager'])->pluck('id');
        foreach ($roleIds as $roleId) {
            DB::table('role_module')->insertOrIgnore([
                'role_id'    => $roleId,
                'module_id'  => $moduleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('modules')->where('route', 'expenses.index')->pluck('id');
        DB::table('role_module')->whereIn('module_id', $ids)->delete();
        DB::table('modules')->whereIn('id', $ids)->delete();
        Schema::dropIfExists('expenses');
    }
};
