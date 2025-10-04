<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 初期管理者を作成
        Admin::create([
            'name' => '管理者',
            'email' => 'admin@iufes.jp',
            'password' => Hash::make('password'),
            'role' => 'full',
        ]);

        Admin::create([
            'name' => '承認者',
            'email' => 'approver@iufes.jp',
            'password' => Hash::make('password'),
            'role' => 'approver',
        ]);
    }
}
