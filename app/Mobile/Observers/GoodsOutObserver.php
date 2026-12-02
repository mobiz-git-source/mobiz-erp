<?php

namespace App\Mobile\Observers;

use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\AccountTransactionsApi;

class GoodsOutObserver
{
    // 2026-10-12: created() and updated() are intentionally empty.
    //
    // They used to post a legacy 'Sale' GL entry through
    // AccountTransactionApiController::save(), but that method writes columns
    // (date, client_id, client_id1) that account_transactions no longer has, so every
    // insert failed and the error was swallowed - no 'Sale' rows exist since at least
    // 2026-10-01. Real GL posting (type 'Invoice') is done explicitly in
    // GoodsOutApi::create_van_sale() / create_pos_sale().
    //
    // Meanwhile each call also took the account_transactions_group counter lock INSIDE
    // the surrounding sale/collection transaction (created() on every sale, updated()
    // on every invoice a collection pays), which queued every concurrent request
    // behind it and caused 20-50s collection.post calls.

    /**
     * Handle the GoodsOut "created" event.
     *
     * @param  \App\Mobile\Models\GoodsOutApi  $goodsOut
     * @return void
     */
    public function created(GoodsOutApi $goodsOut)
    {
        //
    }

    /**
     * Handle the GoodsOut "updated" event.
     *
     * @param  \App\Mobile\Models\GoodsOutApi  $goodsOut
     * @return void
     */
    public function updated(GoodsOutApi $goodsOut)
    {
        //
    }

    /**
     * Handle the GoodsOut "deleted" event.
     *
     * @param  \App\Mobile\Models\GoodsOutApi  $goodsOut
     * @return void
     */
    public function deleted(GoodsOutApi $goodsOut)
    {
        //

        AccountTransactionsApi::where('transaction_id',$goodsOut->id)->where('transaction_type',"Sale")->delete();
    }

    /**
     * Handle the GoodsOut "restored" event.
     *
     * @param  \App\Mobile\Models\GoodsOutApi  $goodsOut
     * @return void
     */
    public function restored(GoodsOutApi $goodsOut)
    {
        //
    }

    /**
     * Handle the GoodsOut "force deleted" event.
     *
     * @param  \App\Mobile\Models\GoodsOutApi  $goodsOut
     * @return void
     */
    public function forceDeleted(GoodsOutApi $goodsOut)
    {
        //
    }
}
