<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'animals' => [
            'animals_user_created_idx' => ['user_id', 'created_at'],
        ],
        'citizen_requests' => [
            'requests_user_created_idx' => ['user_id', 'created_at'],
        ],
        'case_reports' => [
            'reports_user_created_idx' => ['user_id', 'created_at'],
            'reports_state_created_idx' => ['estado', 'created_at'],
        ],
        'support_tickets' => [
            'tickets_user_created_idx' => ['user_id', 'created_at'],
        ],
        'portal_notifications' => [
            'notifications_owner_read_idx' => ['user_id', 'rol_destino', 'leida_at', 'created_at'],
        ],
        'campaigns' => [
            'campaigns_state_start_idx' => ['estado', 'fecha_inicio'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($indexes as $indexName => $columns) {
                if (! $this->hasColumns($tableName, $columns) || Schema::hasIndex($tableName, $indexName)) {
                    continue;
                }

                Schema::table($tableName, fn (Blueprint $table) => $table->index($columns, $indexName));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach (array_keys($indexes) as $indexName) {
                if (Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex($indexName));
                }
            }
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function hasColumns(string $table, array $columns): bool
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }
};
