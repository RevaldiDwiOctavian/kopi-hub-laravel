<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION kopihub_reject_audit_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Audit logs are append-only' USING ERRCODE = '55000';
            END;
            $$;
            CREATE TRIGGER audit_logs_append_only
                BEFORE UPDATE OR DELETE OR TRUNCATE ON audit_logs
                FOR EACH STATEMENT EXECUTE FUNCTION kopihub_reject_audit_mutation();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER audit_logs_append_only ON audit_logs; DROP FUNCTION kopihub_reject_audit_mutation();');
    }
};
