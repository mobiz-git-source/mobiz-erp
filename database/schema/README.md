# Database structure snapshot

`mobiz_van-structure.sql` is the structure of the live `mobiz_van` database (tables, columns, indexes,
triggers; no data), taken with `php artisan schema:dump` on 14-Dec-2026, with AUTO_INCREMENT counters removed.

It is for reference and for building a local test database with the real column types. Laravel does not
load it (it only loads `mysql-schema.sql`), and it is not run on deploy.

Keep it current: when a change to the structure is run on the server (the numbered SQL files), update the
matching table here in the same pull request, or take a fresh dump:

    cd /var/www/mobizerp && php artisan schema:dump
    # copy database/schema/mysql-schema.sql here as mobiz_van-structure.sql, then delete it on the server

Not yet in this snapshot (run after it was taken): 83 (ledger dr/cr to decimal(15,3)),
84 (latin1 tables to utf8mb4, indexes on goods_out_return_detail and work_center_labor_allocation_details).
Already taken out of this snapshot: xact_closing_stocks (old outside stock sync, dropped by SQL 86).
