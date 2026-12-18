<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_sequences', function (Blueprint $table): void {
            $table->string('transaction_type', 3);
            $table->date('sequence_date');
            $table->unsignedInteger('last_number')->default(0);
            $table->primary(['transaction_type', 'sequence_date']);
        });

        $existingSequences = [];

        foreach ([['sales', 'SAL'], ['purchases', 'PUR']] as [$table, $prefix]) {
            DB::table($table)
                ->select(['id', 'transaction_number'])
                ->orderBy('id')
                ->chunkById(200, function (Collection $records) use (&$existingSequences, $prefix): void {
                    foreach ($records as $record) {
                        if (preg_match('/^'.$prefix.'-(\d{8})-(\d{3,9})$/D', $record->transaction_number, $matches) !== 1) {
                            continue;
                        }

                        $year = (int) substr($matches[1], 0, 4);
                        $month = (int) substr($matches[1], 4, 2);
                        $day = (int) substr($matches[1], 6, 2);

                        if (! checkdate($month, $day, $year)) {
                            continue;
                        }

                        $sequenceDate = $year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                        $lastNumber = (int) $matches[2];
                        $existingSequences[$prefix][$sequenceDate] = max($existingSequences[$prefix][$sequenceDate] ?? 0, $lastNumber);
                    }
                });
        }

        $rows = [];

        foreach ($existingSequences as $prefix => $dates) {
            foreach ($dates as $sequenceDate => $lastNumber) {
                $rows[] = [
                    'transaction_type' => $prefix,
                    'sequence_date' => $sequenceDate,
                    'last_number' => $lastNumber,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('transaction_sequences')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_sequences');
    }
};
