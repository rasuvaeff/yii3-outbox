<?php

declare(strict_types=1);

namespace Rasuvaeff\Yii3Outbox\Tests;

use Rasuvaeff\PropertyTesting\ArbitraryInterface;
use Rasuvaeff\PropertyTesting\Classify;
use Rasuvaeff\PropertyTesting\Gen;
use Rasuvaeff\PropertyTesting\Property;
use Rasuvaeff\PropertyTesting\StateMachine\RuleSequence;
use Rasuvaeff\Yii3Outbox\Processor;
use Rasuvaeff\Yii3Outbox\Tests\Support\Sim\OutboxClusterMachine;
use Testo\Codecov\Covers;
use Testo\Test;

/**
 * Deterministic simulation: two workers, one outbox, virtual time and
 * one-shot storage and publisher faults chosen by the seed.
 */
#[Test]
#[Covers(Processor::class)]
final class ProcessorSimulationTest
{
    #[Property(runs: 300, timeoutMs: 5000)]
    public function everyRecordedMessageSettlesWhateverFailsOnce(RuleSequence $sequence): void
    {
        $machine = null;

        $sequence->run(factory: static function () use (&$machine): OutboxClusterMachine {
            return $machine = new OutboxClusterMachine();
        });

        \assert($machine instanceof OutboxClusterMachine);
        Classify::when($machine->faults->fired() !== [], label: 'a storage fault fired');
        Classify::when($machine->publisher->delivered->duplicates() !== [], label: 'a message delivered twice');
        $machine->drain();
    }

    /** @return array<string, ArbitraryInterface> */
    public static function everyRecordedMessageSettlesWhateverFailsOnceGenerators(): array
    {
        return ['sequence' => Gen::rules(OutboxClusterMachine::class, minLength: 0, maxLength: 40)];
    }
}
