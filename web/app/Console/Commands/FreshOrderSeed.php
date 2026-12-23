<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FreshOrderSeed extends Command
{
    protected $signature = 'seed:fresh-orders';
    protected $description = 'Fresh seed orders and order items';

    public function handle()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('order_items')->truncate();
        DB::table('orders')->truncate();
        Schema::enableForeignKeyConstraints();

        $this->call('db:seed', ['--class' => 'OrderTableSeeder']);
        $this->call('db:seed', ['--class' => 'OrderItemTableSeeder']);
        $this->call('db:seed', ['--class' => 'KdsOrderTableSeeder']);
        $this->call('db:seed', ['--class' => 'OrderTableSeederVersionTwo']);

        $this->info('Fresh order and order items seeded!');
    }
}