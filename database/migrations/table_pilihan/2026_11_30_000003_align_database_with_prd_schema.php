<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // In the current app this table is a bean-type cache; DATABASE.md reserves
        // cafe_beans for the actual bean inventory relation.
        if (Schema::hasTable('cafe_beans') && !Schema::hasTable('cafe_bean_types')) {
            Schema::rename('cafe_beans', 'cafe_bean_types');
        }

        if (!Schema::hasTable('bean_processes')) Schema::create('bean_processes', function (Blueprint $table): void {
            $table->tinyIncrements('id'); $table->string('name', 60)->unique(); $table->string('slug', 60)->unique(); $table->unsignedTinyInteger('sort_order')->default(0); $table->boolean('is_active')->default(true);
        });
        if (!Schema::hasTable('flavor_notes')) Schema::create('flavor_notes', function (Blueprint $table): void {
            $table->tinyIncrements('id'); $table->string('name', 40)->unique(); $table->string('slug', 40)->unique(); $table->unsignedTinyInteger('sort_order')->default(0); $table->boolean('is_active')->default(true);
        });
        if (!Schema::hasTable('price_tiers')) Schema::create('price_tiers', function (Blueprint $table): void {
            $table->unsignedTinyInteger('tier')->primary(); $table->string('label', 5); $table->unsignedInteger('min_price')->nullable(); $table->unsignedInteger('max_price')->nullable(); $table->string('description', 100)->nullable();
        });
        if (!Schema::hasTable('cafe_tags')) Schema::create('cafe_tags', function (Blueprint $table): void {
            $table->smallIncrements('id'); $table->enum('type', ['category', 'vibe']); $table->string('name', 60); $table->string('slug', 60); $table->unsignedTinyInteger('sort_order')->default(0); $table->boolean('is_active')->default(true); $table->unique(['type', 'slug']);
        });
        if (!Schema::hasTable('cafe_tag_map')) Schema::create('cafe_tag_map', function (Blueprint $table): void {
            $table->foreignId('cafe_id')->constrained()->cascadeOnDelete(); $table->unsignedSmallInteger('tag_id'); $table->foreign('tag_id')->references('id')->on('cafe_tags')->restrictOnDelete(); $table->primary(['cafe_id', 'tag_id']); $table->index('tag_id');
        });
        if (!Schema::hasTable('beans')) Schema::create('beans', function (Blueprint $table): void {
            $table->id(); $table->char('public_id', 36)->unique(); $table->string('name', 120); $table->string('origin', 120)->nullable();
            $table->unsignedTinyInteger('species_id')->nullable(); $table->foreignId('bean_type_id')->constrained('bean_types')->restrictOnDelete();
            $table->unsignedTinyInteger('process_id')->nullable(); $table->unsignedTinyInteger('roast_level_id');
            $table->enum('status', ['active', 'pending', 'inactive'])->default('pending'); $table->foreignId('created_by_cafe_id')->nullable()->constrained('cafes')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
            $table->foreign('species_id')->references('id')->on('coffee_species')->restrictOnDelete(); $table->foreign('process_id')->references('id')->on('bean_processes')->restrictOnDelete(); $table->foreign('roast_level_id')->references('id')->on('roast_levels')->restrictOnDelete();
            $table->unique(['name', 'origin']); $table->index(['status', 'bean_type_id']); $table->index('roast_level_id'); $table->index('process_id');
        });
        if (!Schema::hasTable('bean_flavor_notes')) Schema::create('bean_flavor_notes', function (Blueprint $table): void {
            $table->foreignId('bean_id')->constrained('beans')->cascadeOnDelete(); $table->unsignedTinyInteger('flavor_note_id'); $table->foreign('flavor_note_id')->references('id')->on('flavor_notes')->restrictOnDelete(); $table->primary(['bean_id', 'flavor_note_id']); $table->index('flavor_note_id');
        });
        if (!Schema::hasTable('cafe_beans')) Schema::create('cafe_beans', function (Blueprint $table): void {
            $table->unsignedBigInteger('cafe_id'); $table->unsignedBigInteger('bean_id'); $table->enum('stock_status', ['available', 'low', 'out'])->default('available'); $table->unsignedSmallInteger('sort_order')->default(0); $table->timestamps(); $table->primary(['cafe_id', 'bean_id']); $table->index(['cafe_id', 'stock_status']); $table->index('bean_id');
        });
        // MySQL keeps FK names database-wide after the legacy table is renamed.
        // These explicit names avoid colliding with cafe_beans_cafe_id_foreign.
        $cafeBeanForeignKeys = Schema::getForeignKeys('cafe_beans');
        $cafeBeanForeignKeyColumns = array_column($cafeBeanForeignKeys, 'columns');
        if (!in_array(['cafe_id'], $cafeBeanForeignKeyColumns, true)) Schema::table('cafe_beans', function (Blueprint $table): void { $table->foreign('cafe_id', 'fk_cafe_bean_inventory_cafe')->references('id')->on('cafes')->cascadeOnDelete(); });
        if (!in_array(['bean_id'], $cafeBeanForeignKeyColumns, true)) Schema::table('cafe_beans', function (Blueprint $table): void { $table->foreign('bean_id', 'fk_cafe_bean_inventory_bean')->references('id')->on('beans')->restrictOnDelete(); });
        DB::table('bean_processes')->insertOrIgnore(array_map(static fn (array $v): array => ['name' => $v[0], 'slug' => $v[1], 'sort_order' => $v[2], 'is_active' => true], [['Natural', 'natural', 1], ['Washed', 'washed', 2], ['Honey', 'honey', 3], ['Anaerobic', 'anaerobic', 4], ['Giling Basah', 'giling-basah', 5], ['Carbonic Maceration', 'carbonic-maceration', 6], ['Lainnya', 'lainnya', 7]]));
        DB::table('flavor_notes')->insertOrIgnore(array_map(static fn (array $v): array => ['name' => $v[0], 'slug' => $v[1], 'sort_order' => $v[2], 'is_active' => true], [['Herbal','herbal',1],['Caramel','caramel',2],['Spicy','spicy',3],['Fruity','fruity',4],['Chocolate','chocolate',5],['Nutty','nutty',6],['Citrus','citrus',7],['Floral','floral',8],['Wine','wine',9],['Tea-like','tea-like',10],['Bright','bright',11],['Sweet','sweet',12],['Balanced','balanced',13],['Smoky','smoky',14],['Cocoa','cocoa',15],['Bold','bold',16],['Earthy','earthy',17],['Bitter','bitter',18]]));
        DB::table('price_tiers')->insertOrIgnore([['tier' => 1, 'label' => '$', 'min_price' => 0, 'max_price' => 19999], ['tier' => 2, 'label' => '$$', 'min_price' => 20000, 'max_price' => 50000], ['tier' => 3, 'label' => '$$$', 'min_price' => 50001, 'max_price' => 100000], ['tier' => 4, 'label' => '$$$$', 'min_price' => 100001, 'max_price' => null]]);
        DB::table('cafe_tags')->insertOrIgnore([['type' => 'category', 'name' => 'Kopi Spesialti', 'slug' => 'kopi-spesialti', 'sort_order' => 1, 'is_active' => true], ['type' => 'category', 'name' => 'Roastery', 'slug' => 'roastery', 'sort_order' => 2, 'is_active' => true], ['type' => 'vibe', 'name' => 'Suasana Santai', 'slug' => 'suasana-santai', 'sort_order' => 1, 'is_active' => true]]);

        if (!Schema::hasColumn('menu_items', 'bean_id')) Schema::table('menu_items', function (Blueprint $table): void { $table->foreignId('bean_id')->nullable()->after('category_id')->constrained('beans')->nullOnDelete(); });
        if (!Schema::hasColumn('reviews', 'order_id')) Schema::table('reviews', function (Blueprint $table): void { $table->foreignId('order_id')->nullable()->after('user_id')->constrained('orders')->nullOnDelete(); });
        if (!Schema::hasColumn('cafes', 'is_visible')) Schema::table('cafes', function (Blueprint $table): void { $table->boolean('is_visible')->default(true)->after('accepts_orders'); });
        if (Schema::hasColumn('cafes', 'has_self_roasting') && !Schema::hasColumn('cafes', 'has_self_brewing')) Schema::table('cafes', function (Blueprint $table): void { $table->renameColumn('has_self_roasting', 'has_self_brewing'); });
        elseif (!Schema::hasColumn('cafes', 'has_self_brewing')) Schema::table('cafes', function (Blueprint $table): void { $table->boolean('has_self_brewing')->default(false); });
        Schema::table('cafes', function (Blueprint $table): void {
            if (!Schema::hasColumn('cafes', 'verified_by')) $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('cafes', 'verified_at')) $table->dateTime('verified_at')->nullable();
            if (!Schema::hasColumn('cafes', 'verification_note')) $table->string('verification_note', 255)->nullable();
        });

        if (!Schema::hasTable('cafe_order_settings')) Schema::create('cafe_order_settings', function (Blueprint $table): void {
            $table->foreignId('cafe_id')->primary()->constrained()->cascadeOnDelete(); $table->boolean('auto_accept')->default(false); $table->boolean('paused')->default(false); $table->unsignedSmallInteger('max_active_orders')->default(15); $table->unsignedTinyInteger('est_prep_min')->default(12); $table->unsignedTinyInteger('est_prep_max')->default(15); $table->timestamps();
        });
        if (!Schema::hasTable('cafe_payment_methods')) Schema::create('cafe_payment_methods', function (Blueprint $table): void {
            $table->foreignId('cafe_id')->constrained()->cascadeOnDelete(); $table->enum('method', ['qris', 'cash', 'debit_card']); $table->boolean('is_enabled')->default(false); $table->enum('qris_mode', ['gateway', 'static'])->nullable(); $table->string('qris_merchant_name', 100)->nullable(); $table->timestamps(); $table->primary(['cafe_id', 'method']);
        });
        if (!Schema::hasTable('cafe_tables')) Schema::create('cafe_tables', function (Blueprint $table): void {
            $table->id(); $table->foreignId('cafe_id')->constrained()->cascadeOnDelete(); $table->string('table_number', 10)->nullable(); $table->char('qr_token', 32)->unique(); $table->boolean('is_active')->default(true); $table->timestamp('created_at')->useCurrent(); $table->unique(['cafe_id', 'table_number']); $table->index(['cafe_id', 'is_active']);
        });

        if (!Schema::hasColumn('orders', 'customer_name')) Schema::table('orders', function (Blueprint $table): void {
            $table->string('customer_name', 80)->nullable(); $table->string('source', 20)->default('app');
            $table->foreignId('table_id')->nullable()->constrained('cafe_tables')->nullOnDelete();
            $table->enum('payment_method', ['qris', 'cash', 'debit_card'])->default('qris');
            $table->enum('payment_status', ['unpaid', 'paid', 'failed', 'expired', 'refunded'])->default('unpaid');
            $table->enum('cancelled_by', ['customer', 'owner', 'system'])->nullable();
        });
        if (Schema::hasColumn('orders', 'user_id')) Schema::table('orders', function (Blueprint $table): void { $table->foreignId('user_id')->nullable()->change(); });
        if (Schema::hasColumn('payments', 'method')) Schema::table('payments', function (Blueprint $table): void { $table->string('method', 20)->change(); });
        if (!Schema::hasColumn('payments', 'mode')) Schema::table('payments', function (Blueprint $table): void { $table->string('mode', 20)->default('gateway'); });
        if (!Schema::hasColumn('payments', 'received_by')) Schema::table('payments', function (Blueprint $table): void { $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete(); });
        if (!Schema::hasColumn('payments', 'channel')) Schema::table('payments', function (Blueprint $table): void { $table->string('channel', 30)->nullable(); });
        if (Schema::hasColumn('payments', 'provider')) Schema::table('payments', function (Blueprint $table): void { $table->string('provider', 30)->nullable()->change(); });

        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'admin_role')) $table->string('admin_role', 20)->nullable();
            if (!Schema::hasColumn('users', 'must_change_password')) $table->boolean('must_change_password')->default(false);
        });
        DB::table('users')->where('role', 'admin')->whereNull('admin_role')->update(['admin_role' => 'super_admin']);
        Schema::table('idempotency_keys', function (Blueprint $table): void {
            if (!Schema::hasColumn('idempotency_keys', 'guest_key')) $table->string('guest_key', 80)->nullable();
            if (Schema::hasColumn('idempotency_keys', 'user_id')) $table->foreignId('user_id')->nullable()->change();
        });
        try { Schema::table('idempotency_keys', function (Blueprint $table): void { $table->unique(['guest_key', 'endpoint', 'idem_key'], 'uq_idem_guest'); }); } catch (\Throwable $e) {}
        Schema::table('reviews', function (Blueprint $table): void {
            if (!Schema::hasColumn('reviews', 'is_anonymous')) $table->boolean('is_anonymous')->default(false);
            if (!Schema::hasColumn('reviews', 'auto_flags')) $table->json('auto_flags')->nullable();
            $table->string('status', 20)->default('pending')->change();
        });
        Schema::table('review_reports', function (Blueprint $table): void {
            if (!Schema::hasColumn('review_reports', 'report_code')) $table->string('report_code', 12)->nullable()->unique();
            if (!Schema::hasColumn('review_reports', 'reporter_role')) $table->string('reporter_role', 20)->default('user');
            if (!Schema::hasColumn('review_reports', 'assigned_to')) $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('review_reports', 'internal_note')) $table->string('internal_note', 500)->nullable();
            if (!Schema::hasColumn('review_reports', 'resolution')) $table->string('resolution', 30)->nullable();
            $table->string('reason', 30)->change();
            $table->string('status', 20)->default('open')->change();
        });
        Schema::table('notification_preferences', function (Blueprint $table): void { $table->string('category', 30)->change(); });
        if (!Schema::hasTable('moderation_terms')) Schema::create('moderation_terms', function (Blueprint $table): void {
            $table->id(); $table->string('term', 60); $table->enum('kind', ['profanity', 'spam']); $table->boolean('is_active')->default(true); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('created_at')->useCurrent(); $table->unique(['kind', 'term']);
        });

        Schema::table('partnership_requests', function (Blueprint $table): void {
            if (!Schema::hasColumn('partnership_requests', 'application_code')) $table->string('application_code', 20)->nullable()->unique();
            if (!Schema::hasColumn('partnership_requests', 'created_user_id')) $table->foreignId('created_user_id')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('partnership_requests', 'created_cafe_id')) $table->foreignId('created_cafe_id')->nullable()->constrained('cafes')->nullOnDelete();
            if (!Schema::hasColumn('partnership_requests', 'rejection_reason')) $table->string('rejection_reason', 255)->nullable();
            if (!Schema::hasColumn('partnership_requests', 'status_changed_at')) $table->dateTime('status_changed_at')->nullable();
        });
        if (!Schema::hasTable('code_sequences')) Schema::create('code_sequences', function (Blueprint $table): void { $table->string('seq_key', 40)->primary(); $table->unsignedBigInteger('last_value')->default(0); $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate(); });
        DB::table('code_sequences')->insertOrIgnore([['seq_key' => 'order', 'last_value' => 1000, 'updated_at' => now()], ['seq_key' => 'report', 'last_value' => 0, 'updated_at' => now()]]);

        DB::table('app_settings')->insertOrIgnore([
            ['setting_key' => 'platform_name', 'setting_value' => 'Coffenfo', 'description' => 'Nama platform'],
            ['setting_key' => 'default_city', 'setting_value' => 'Batam', 'description' => 'Kota default'],
            ['setting_key' => 'default_language', 'setting_value' => 'id', 'description' => 'Bahasa default'],
            ['setting_key' => 'timezone', 'setting_value' => 'Asia/Jakarta', 'description' => 'Zona waktu'],
            ['setting_key' => 'moderation_require_approval', 'setting_value' => '1', 'description' => 'Review perlu persetujuan admin'],
            ['setting_key' => 'moderation_profanity_filter', 'setting_value' => '1', 'description' => 'Tandai bahasa kasar'],
            ['setting_key' => 'moderation_spam_detection', 'setting_value' => '1', 'description' => 'Tandai spam'],
            ['setting_key' => 'moderation_auto_hide_reports', 'setting_value' => '1', 'description' => 'Sembunyikan otomatis setelah ambang laporan'],
            ['setting_key' => 'partnership_sla_days', 'setting_value' => '2', 'description' => 'SLA tindak lanjut mitra dalam hari kerja'],
        ]);
        if (DB::getDriverName() === 'mysql') {
            try { DB::statement('ALTER TABLE cafe_order_settings ADD CONSTRAINT chk_cafe_order_prep CHECK (est_prep_max >= est_prep_min), ADD CONSTRAINT chk_cafe_order_capacity CHECK (max_active_orders BETWEEN 1 AND 200)'); } catch (\Throwable $e) {}
            try { DB::statement("ALTER TABLE cafe_payment_methods ADD CONSTRAINT chk_cafe_payment_qris CHECK (method = 'qris' OR (qris_mode IS NULL AND qris_merchant_name IS NULL))"); } catch (\Throwable $e) {}
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_next_code');
            DB::unprepared('CREATE PROCEDURE sp_next_code(IN p_key VARCHAR(40), OUT p_value BIGINT UNSIGNED) BEGIN INSERT INTO code_sequences (seq_key, last_value) VALUES (p_key, 1) ON DUPLICATE KEY UPDATE last_value = LAST_INSERT_ID(last_value + 1); IF ROW_COUNT() = 1 THEN SET p_value = 1; ELSE SET p_value = LAST_INSERT_ID(); END IF; END');
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_refresh_cafe_bean_cache');
            DB::unprepared('CREATE PROCEDURE sp_refresh_cafe_bean_cache(IN p_cafe_id BIGINT UNSIGNED) BEGIN DELETE FROM cafe_bean_types WHERE cafe_id = p_cafe_id; DELETE FROM cafe_species WHERE cafe_id = p_cafe_id; DELETE FROM cafe_roast_levels WHERE cafe_id = p_cafe_id; INSERT INTO cafe_bean_types (cafe_id, bean_type_id) SELECT DISTINCT cb.cafe_id, b.bean_type_id FROM cafe_beans cb JOIN beans b ON b.id = cb.bean_id WHERE cb.cafe_id = p_cafe_id AND cb.stock_status <> \'out\' AND b.status = \'active\'; INSERT INTO cafe_species (cafe_id, species_id) SELECT DISTINCT cb.cafe_id, b.species_id FROM cafe_beans cb JOIN beans b ON b.id = cb.bean_id WHERE cb.cafe_id = p_cafe_id AND cb.stock_status <> \'out\' AND b.status = \'active\' AND b.species_id IS NOT NULL; INSERT INTO cafe_roast_levels (cafe_id, roast_level_id) SELECT DISTINCT cb.cafe_id, b.roast_level_id FROM cafe_beans cb JOIN beans b ON b.id = cb.bean_id WHERE cb.cafe_id = p_cafe_id AND cb.stock_status <> \'out\' AND b.status = \'active\'; END');
            DB::unprepared('CREATE OR REPLACE VIEW v_admin_activity AS SELECT r.created_at AS occurred_at, \'review_created\' AS activity_type, u.name AS actor_name, c.name AS subject_name, r.public_id AS ref_id FROM reviews r JOIN users u ON u.id = r.user_id JOIN cafes c ON c.id = r.cafe_id UNION ALL SELECT c.created_at, \'cafe_pending\', NULL, c.name, c.public_id FROM cafes c WHERE c.status = \'pending\' UNION ALL SELECT rr.created_at, \'report_created\', ru.name, c.name, rr.report_code FROM review_reports rr JOIN users ru ON ru.id = rr.reporter_user_id JOIN reviews rv ON rv.id = rr.review_id JOIN cafes c ON c.id = rv.cafe_id UNION ALL SELECT b.created_at, \'bean_added\', NULL, b.name, b.public_id FROM beans b UNION ALL SELECT u.created_at, \'user_joined\', u.name, NULL, u.public_id FROM users u WHERE u.role = \'user\'');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') { DB::unprepared('DROP VIEW IF EXISTS v_admin_activity'); DB::unprepared('DROP PROCEDURE IF EXISTS sp_refresh_cafe_bean_cache'); DB::unprepared('DROP PROCEDURE IF EXISTS sp_next_code'); }
        foreach ([['menu_items', 'bean_id'], ['reviews', 'order_id'], ['orders', 'table_id'], ['payments', 'received_by'], ['review_reports', 'assigned_to']] as [$tableName, $column]) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, $column)) Schema::table($tableName, function (Blueprint $table) use ($column): void { $table->dropConstrainedForeignId($column); });
        }
        Schema::dropIfExists('code_sequences'); Schema::dropIfExists('moderation_terms');
        Schema::dropIfExists('cafe_tables'); Schema::dropIfExists('cafe_payment_methods'); Schema::dropIfExists('cafe_order_settings');
        Schema::dropIfExists('cafe_beans'); Schema::dropIfExists('bean_flavor_notes'); Schema::dropIfExists('beans'); Schema::dropIfExists('cafe_tag_map'); Schema::dropIfExists('cafe_tags'); Schema::dropIfExists('price_tiers'); Schema::dropIfExists('flavor_notes'); Schema::dropIfExists('bean_processes');
        if (Schema::hasTable('idempotency_keys') && Schema::hasColumn('idempotency_keys', 'guest_key')) Schema::table('idempotency_keys', function (Blueprint $table): void { $table->dropUnique('uq_idem_guest'); $table->dropColumn('guest_key'); });
        if (Schema::hasTable('cafe_bean_types') && !Schema::hasTable('cafe_beans')) Schema::rename('cafe_bean_types', 'cafe_beans');
    }
};
