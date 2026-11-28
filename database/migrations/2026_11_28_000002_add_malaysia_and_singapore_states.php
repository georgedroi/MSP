<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Malaysian states and federal territories, and Singapore as a single entry, keyed by country code.
     */
    private const STATES = [
        'MY' => [
            'JHR' => 'Johor',
            'KDH' => 'Kedah',
            'KTN' => 'Kelantan',
            'MLK' => 'Melaka',
            'NSN' => 'Negeri Sembilan',
            'PHG' => 'Pahang',
            'PNG' => 'Pulau Pinang',
            'PRK' => 'Perak',
            'PLS' => 'Perlis',
            'SBH' => 'Sabah',
            'SWK' => 'Sarawak',
            'SGR' => 'Selangor',
            'TRG' => 'Terengganu',
            'KUL' => 'W.P. Kuala Lumpur',
            'LBN' => 'W.P. Labuan',
            'PJY' => 'W.P. Putrajaya',
        ],
        'SG' => [
            'SG' => 'Singapore',
        ],
    ];

    public function up(): void
    {
        foreach (self::STATES as $countryCode => $states) {
            $countryId = DB::table('countries')->where('code', $countryCode)->value('id');

            if (! $countryId) {
                continue;
            }

            foreach ($states as $code => $name) {
                $exists = DB::table('country_states')
                    ->where('country_code', $countryCode)
                    ->where('code', $code)
                    ->exists();

                if (! $exists) {
                    DB::table('country_states')->insert([
                        'country_id' => $countryId,
                        'country_code' => $countryCode,
                        'code' => $code,
                        'default_name' => $name,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::STATES as $countryCode => $states) {
            DB::table('country_states')
                ->where('country_code', $countryCode)
                ->whereIn('code', array_keys($states))
                ->delete();
        }
    }
};
