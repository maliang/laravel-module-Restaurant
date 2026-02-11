<?php

namespace Modules\Restaurant\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class Uninstall extends Command
{
    protected $signature = 'restaurant:uninstall {--force : 强制执行}';
    protected $description = '卸载 Restaurant 模块';

    protected array $tables = [
        'restaurant_carts',
        'restaurant_order_items',
        'restaurant_orders',
        'restaurant_dishes',
        'restaurant_dish_categories',
        'restaurants',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Restaurant module...');

        if (!$this->option('force') && !$this->confirm('This will delete all restaurant data. Continue?')) {
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        $this->info('Restaurant module uninstalled successfully!');
        return self::SUCCESS;
    }
}
