<?php

namespace Database\Seeders;

use App\Models\Availability;
use App\Models\FixedDayOff;
use App\Models\Order;
use App\Models\User;
use App\Services\OpeningHours;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo-gegevens voor het rooster (stap 5).
 *
 * - Extra bezorgers en koks
 * - Hun beschikbaarheid voor de komende 2 weken, en één vaste nooit-dag
 * - Bezorgde demo-bestellingen in de afgelopen weken, met tijden
 *
 * Twee keer seeden maakt niets dubbel, en wat al bestaat blijft staan.
 */
class RosterSeeder extends Seeder
{
    public function run(): void
    {
        // Medewerkers: e-mail => [naam, rol, minuten per bestelling (null = nieuw), dagen dat hij kan (1 = maandag)]
        $staff = [
            'bezorger@restaurant.test' => ['Bezorger', 'bezorger', 24, [1, 2, 3, 4, 5]],
            'ali@restaurant.test' => ['Ali', 'bezorger', 15, [1, 2, 4, 5, 6, 7]],
            'sanne@restaurant.test' => ['Sanne', 'bezorger', 19, [1, 2, 3, 4, 5, 6]],
            'lotte@restaurant.test' => ['Lotte', 'bezorger', 28, [1, 4, 5, 6, 7]],
            'sem@restaurant.test' => ['Sem', 'bezorger', null, [2, 5, 6, 7]],
            'keuken@restaurant.test' => ['Keuken', 'keuken', 18, [1, 2, 3, 4]],
            'fatima@restaurant.test' => ['Fatima', 'keuken', 10, [2, 3, 4, 5, 6, 7]],
            'daan@restaurant.test' => ['Daan', 'keuken', 14, [3, 4, 5, 6, 7]],
            'noor@restaurant.test' => ['Noor', 'keuken', null, [1, 2, 5, 6]],
        ];

        $users = [];
        foreach ($staff as $email => [$name, $role, $minutes, $days]) {
            // Bestaat het account al (zoals keuken@ en bezorger@), dan blijft het zoals het is
            $user = User::firstOrNew(['email' => $email]);
            if (! $user->exists) {
                $user->name = $name;
                $user->password = $role === 'keuken' ? 'demo-keuken' : 'demo-bezorger';
                $user->role = $role;
                $user->save();
            }
            $users[$email] = $user;
        }

        // Eén vaste nooit-dag: Sanne kan nooit op zondag
        FixedDayOff::firstOrCreate(
            ['user_id' => $users['sanne@restaurant.test']->id, 'weekday' => 7],
            ['reason' => 'Elke zondag voetbaltraining en wedstrijd'],
        );

        // Beschikbaarheid voor de komende 2 weken. firstOrCreate: wat iemand zelf koos, blijft staan.
        $today = OpeningHours::now()->startOfDay();
        foreach ($staff as $email => [$name, $role, $minutes, $days]) {
            for ($i = 0; $i < config('rooster.dagen_beschikbaarheid'); $i++) {
                $date = $today->addDays($i);
                Availability::firstOrCreate(
                    ['user_id' => $users[$email]->id, 'date' => $date->format('Y-m-d')],
                    ['available' => in_array($date->isoWeekday(), $days, true)],
                );
            }
        }

        // Wie heeft er al bezorgd of gekookt? Nieuwe medewerkers (null) niet.
        $couriers = [];
        $cooks = [];
        foreach ($staff as $email => [$name, $role, $minutes, $days]) {
            if ($minutes !== null) {
                $role === 'bezorger' ? $couriers[] = [$users[$email], $minutes] : $cooks[] = [$users[$email], $minutes];
            }
        }

        // Bezorgde bestellingen in de afgelopen 5 weken (tot en met gisteren).
        // 5 weken, zodat ook voor elke dag van deze week 4 weken terug gegevens zijn.
        // Maandag tot donderdag 10 per dag, vrijdag tot zondag 18 per dag.
        DB::transaction(function () use ($today, $couriers, $cooks) {
            for ($daysAgo = 35; $daysAgo >= 1; $daysAgo--) {
                $day = $today->subDays($daysAgo);
                $count = $day->isoWeekday() >= 5 ? 18 : 10;

                for ($n = 0; $n < $count; $n++) {
                    // Vaste code per dag en nummer: zo komt elke bestelling er maar één keer in
                    $token = 'demo-rooster-'.$day->format('Y-m-d').'-'.$n;
                    if (Order::where('checkout_token', $token)->exists()) {
                        continue;
                    }

                    [$courier, $deliverMinutes] = $couriers[$n % count($couriers)];
                    [$cook, $cookMinutes] = $cooks[$n % count($cooks)];

                    // Besteld tussen 17:00 en 21:00, met een beetje verschil in de tijden
                    $ordered = $day->setTime(17, 0)->addMinutes($n * 13 % 240);
                    $started = $ordered->addMinutes(3);
                    $ready = $started->addMinutes($cookMinutes + $n % 4);
                    $pickedUp = $ready->addMinutes(4);
                    $delivered = $pickedUp->addMinutes($deliverMinutes + $n % 5);

                    $order = new Order;
                    $order->checkout_token = $token;
                    $order->customer_name = 'Demo klant';
                    $order->status = 'bezorgd';
                    $order->postcode = '1071DJ';
                    $order->huisnummer = 6;
                    $order->address = 'Museumplein 6, 1071DJ Amsterdam';
                    $order->distance_meters = 2363;
                    $order->subtotal_cents = 1250;
                    $order->delivery_fee_cents = 250;
                    $order->total_cents = 1500;
                    $order->cook_id = $cook->id;
                    $order->ready_by_id = $cook->id;
                    $order->courier_id = $courier->id;
                    // De database bewaart UTC
                    $order->created_at = $ordered->utc();
                    $order->updated_at = $delivered->utc();
                    $order->kitchen_started_at = $started->utc();
                    $order->ready_at = $ready->utc();
                    $order->picked_up_at = $pickedUp->utc();
                    $order->delivered_at = $delivered->utc();
                    $order->save();

                    // Zonder kopie van het recept (ingredients leeg): deze oude bestellingen
                    // halen nooit iets van de voorraad af. We roepen Stock::deduct ook niet aan.
                    $order->items()->create([
                        'dish_id' => null,
                        'dish_name' => 'Pasta Carbonara',
                        'price_cents' => 1250,
                        'quantity' => 1,
                        'ingredients' => null,
                    ]);
                }
            }
        });
    }
}
