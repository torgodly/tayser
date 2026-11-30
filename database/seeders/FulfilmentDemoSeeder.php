<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Fulfilment\AddDriver;
use App\Actions\Fulfilment\AssignDriver;
use App\Actions\Fulfilment\ConfirmCashHandover;
use App\Actions\Fulfilment\HandOverOrder;
use App\Actions\Fulfilment\RateOrder;
use App\Actions\Fulfilment\ReportDeliveryFailed;
use App\Actions\Fulfilment\ReturnDeliveryToBranch;
use App\Actions\Fulfilment\RevealPickupCode;
use App\Actions\Fulfilment\SendOrderWithDriver;
use App\Actions\Fulfilment\SuspendDriver;
use App\Actions\Orders\AcceptOrder;
use App\Actions\Orders\MarkOrderReady;
use App\Data\Fulfilment\DriverDetails;
use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Identity\MerchantRole;
use App\Enums\Orders\FulfilmentMethod;
use App\Enums\Orders\PaymentType;
use App\Enums\Plans\PlanDuration;
use App\Models\Branch;
use App\Models\CashCollection;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\States\Customers\Active;
use App\Support\Money\Lyd;
use Database\Seeders\Concerns\PlacesDemoOrders;
use Illuminate\Database\Seeder;

/**
 * Local demo fulfilment for الريادة للإلكترونيات at فرع قرجي (MW-4.0/4.4): four drivers (فرج الككلي,
 * علي بن عمران and مراد الزنتاني active, حمزة الفيتوري suspended) and a delivery in each state:
 * waiting for a driver, assigned, out with فرج to الظهرة, failed and waiting for the customer,
 * back at the branch, delivered with the cash still with فرج, delivered with a 50.00 shortage
 * recorded against مراد, and a delivered pickup rated 5 stars. Cash orders are placed with the
 * cash switch on for a moment (open cash orders continue when it is off, R6.4). Moved through
 * the real actions and dated over the two days before today (made ready then, out or delivered today; the order out with فرج came in today,
 * among MW-1.0's «طلبات اليوم»); idempotent:
 * skipped once the store has drivers.
 */
class FulfilmentDemoSeeder extends Seeder
{
    use PlacesDemoOrders;

    private const string DAHRA = 'طرابلس، الظهرة، شارع الجمهورية';

    private const string GARGARESH = 'طرابلس، قرقارش، شارع الملكة';

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $branch = $merchant?->branches()->where('name', 'فرع قرجي')->first();
        $customers = Customer::query()->whereState('status', Active::class)->orderBy('id')->take(3)->get()->values();

        if ($merchant === null || $branch === null || $customers->count() < 3 || $merchant->drivers()->exists()) {
            return;
        }

        $owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
        [$farag, $ali, $murad] = $this->drivers($owner, $branch);
        [$nora, $maryam, $ahmed] = [$customers[0], $customers[1], $customers[2]];
        $cash = $this->cashOrders($owner, $branch, [$nora, $maryam, $ahmed]);

        $waiting = $this->ready($owner, $this->order($maryam, $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths, fulfilment: FulfilmentMethod::Delivery, address: self::GARGARESH));
        AssignDriver::run($owner, $cash['assigned'], $ali);
        SendOrderWithDriver::run($owner, AssignDriver::run($owner, $cash['with_driver'], $farag));
        ReportDeliveryFailed::run($owner, SendOrderWithDriver::run($owner, AssignDriver::run($owner, $cash['failed'], $murad)), DeliveryFailureReason::CustomerUnreachable);
        ReturnDeliveryToBranch::run($owner, $cash['returned']);

        $this->deliverWith($owner, $branch, $cash['cash_with_driver'], $farag);
        $this->deliverWith($owner, $branch, $cash['discrepancy'], $murad);
        ConfirmCashHandover::run($owner, CashCollection::query()->whereBelongsTo($cash['discrepancy'])->sole(), Lyd::ofDirham($cash['discrepancy']->total_amount - 50_000));

        $pickup = $this->ready($owner, $this->order($maryam, $branch, ['شاحن أنكر 30 واط'], PlanDuration::ThreeMonths));
        $delivered = HandOverOrder::run($owner, $branch, RevealPickupCode::run($maryam, $pickup)->code);
        RateOrder::run($maryam, $delivered, 5, 'استلمت الطلب بسرعة والموظفين محترمين.');

        foreach ([...array_values($cash), $waiting, $delivered] as $index => $order) {
            $this->dated($order, MerchantHomeDemoPlan::at(1 + $index % 2, sprintf('%02d:20', 9 + $index)));
        }

        $this->dated($cash['with_driver'], MerchantHomeDemoPlan::today(0.55), ['accepted_at' => MerchantHomeDemoPlan::today(0.58), 'ready_at' => MerchantHomeDemoPlan::today(0.6)]);
    }

    /**
     * @return list<Driver>
     */
    private function drivers(User $owner, Branch $branch): array
    {
        $drivers = array_map(fn (array $driver): Driver => AddDriver::run($owner, new DriverDetails($driver[0], $driver[1], $branch, $driver[2])), [
            ['فرج الككلي', '0913400101', 'هيونداي أكسنت'],
            ['علي بن عمران', '0923400102', 'كيا بيكانتو'],
            ['مراد الزنتاني', '0913400103', 'دراجة نارية'],
            ['حمزة الفيتوري', '0943400104', null],
        ]);
        SuspendDriver::run($owner, $drivers[3]);

        return array_slice($drivers, 0, 3);
    }

    /**
     * Ready cash delivery orders, placed while the cash switch is on for a moment.
     *
     * @param  list<Customer>  $customers
     * @return array<string, Order>
     */
    private function cashOrders(User $owner, Branch $branch, array $customers): array
    {
        [$nora, $maryam, $ahmed] = $customers;
        $cash = fn (Customer $customer, string $product, string $address): Order => $this->ready($owner, $this->order($customer, $branch, [$product], paymentType: PaymentType::Cash, fulfilment: FulfilmentMethod::Delivery, address: $address));

        return $this->withCashSwitchOn(fn (): array => [
            'assigned' => $cash($ahmed, 'سماعات JBL Tune 520', self::GARGARESH),
            'with_driver' => $cash($nora, 'سامسونج Galaxy A55', self::DAHRA),
            'failed' => $cash($maryam, 'شاحن أنكر 30 واط', self::GARGARESH),
            'returned' => $cash($ahmed, 'شاحن أنكر 30 واط', self::DAHRA),
            'cash_with_driver' => $cash($nora, 'سماعات JBL Tune 520', self::DAHRA),
            'discrepancy' => $cash($ahmed, 'سامسونج Galaxy A55', self::GARGARESH),
        ]);
    }

    private function ready(User $owner, Order $order): Order
    {
        return MarkOrderReady::run($owner, AcceptOrder::run($owner, $order));
    }

    private function deliverWith(User $owner, Branch $branch, Order $order, Driver $driver): void
    {
        SendOrderWithDriver::run($owner, AssignDriver::run($owner, $order, $driver));
        $order->loadMissing('customer');
        HandOverOrder::run($owner, $branch, RevealPickupCode::run($order->customer, $order)->code, $order);
    }
}
