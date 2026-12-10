<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-10) Sales orders that still have something not invoiced, read from the order LINES.
 *
 * close_status is only set when an order is closed by hand, so company 16 had 15,547 of 17,379 orders "open" by
 * their header (EXPLAIN ANALYZE, SQL 60). The Deliveries board and the Sales orders desk checked the lines of every
 * one of them (15,547 lookups per query, 0.3-0.8 s in MySQL, 2-3 s under load) to find the ~3,200 really open.
 *
 * goods_out_order_detail.is_open (virtual column, SQL 61) = quantity > 0 AND invoiced < quantity, indexed with
 * deleted_at, goods_out_id and amount: the open lines are read straight from that index, and only their orders are
 * looked at. Without the column (SQL 61 not run) ids() returns null and callers keep their old query.
 */
class OpenOrders
{
    public static function ready(): bool
    {
        static $ok = null;
        return $ok ??= Schema::hasColumn('goods_out_order_detail', 'is_open');
    }

    /**
     * ids of the company's orders (not deleted, not cancelled, not closed by hand) with at least one line not fully
     * invoiced; $valued: only lines with a value (amount > 0), as the Sales orders desk counts them
     */
    public static function ids(int $sid, bool $valued = false): ?array
    {
        if (!self::ready()) return null;
        $rows = DB::select(
            'SELECT STRAIGHT_JOIN DISTINCT d.goods_out_id AS id
               FROM goods_out_order_detail d
               JOIN goods_out_order o ON o.id = d.goods_out_id
              WHERE d.is_open = 1 AND d.deleted_at IS NULL' . ($valued ? ' AND d.amount > 0' : '') . '
                AND o.store_id = ? AND o.deleted_at IS NULL AND o.status <> 0 AND o.close_status = 0',
            [$sid]
        );
        return array_map(fn ($r) => (int) $r->id, $rows);
    }
}
