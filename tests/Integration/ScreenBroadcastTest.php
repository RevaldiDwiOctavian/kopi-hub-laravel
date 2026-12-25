<?php

use App\Events\ScreenChanged;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

it('queues screen invalidation only after the outer transaction commits', function () {
    Queue::fake();

    DB::beginTransaction();
    DB::transaction(fn () => ScreenChanged::catalog(1));
    Queue::assertNothingPushed();
    DB::rollBack();
    Queue::assertNothingPushed();

    DB::beginTransaction();
    DB::transaction(fn () => ScreenChanged::catalog(1));
    Queue::assertNothingPushed();
    DB::commit();

    Queue::assertPushed(BroadcastEvent::class, fn (BroadcastEvent $job) => $job->event->broadcastOn()[0]->name === 'outlet.1.catalog'
        && $job->event->broadcastWith() === []);
});
