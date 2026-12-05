<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Replacements\AcceptReplacementForInspection;
use App\Actions\Replacements\ArbitrateReplacement;
use App\Actions\Replacements\ConfirmReplacement;
use App\Actions\Replacements\DisputeReplacementRejection;
use App\Actions\Replacements\EscalateOverdueReplacements;
use App\Actions\Replacements\HandOverReplacement;
use App\Actions\Replacements\MarkNoReplacement;
use App\Actions\Replacements\MarkReplacementReceived;
use App\Actions\Replacements\RejectReplacement;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Replacements\ArbitrationDecision;
use App\Enums\Replacements\InspectionMethod;
use App\Enums\Replacements\ReplacementRejectionReason;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Calendar\BusinessDays;
use Database\Seeders\Concerns\StagesDemoReplacements;
use Illuminate\Database\Seeder;

/**
 * Local demo replacements for الريادة للإلكترونيات (MW-5.0 – MW-5.4), one request in every state, moved through the real
 * actions and dated back: at فرع قرجي EX-2041 new (مريم, Lenovo, «أزرار لوحة المفاتيح», one day left), EX-2042 new
 * (وليد, Gree, «لا يبرّد»), EX-2039 in inspection (أسامة, TCL 55 delivered to الظهرة, arrived yesterday), EX-2043 with
 * the replacement ready, EX-2036 waiting for the supplier, EX-2038 escalated to Tayser for lack of an answer, EX-2035
 * replaced this month (أسامة, LG fridge), EX-2031 rejected for a fall and disputed (رحاب, S24), EX-2034 ruled for a
 * replacement by Tayser; at فرع الظهرة EX-2044 out of the 7 days (سالم, A55, 12 days) and EX-2033 rejected with the
 * rejection upheld. Idempotent: skipped once the store has replacement requests.
 */
class ReplacementDemoSeeder extends Seeder
{
    use StagesDemoReplacements;

    private const string DAHRA = 'طرابلس، الظهرة، شارع الجمهورية';

    private User $owner;

    private Branch $gargi;

    private Branch $dahra;

    public function run(): void
    {
        $merchant = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();

        if ($merchant === null || $merchant->replacementRequests()->exists()) {
            return;
        }

        $this->owner = User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
        $this->gargi = $merchant->branches()->where('name', 'فرع قرجي')->firstOrFail();
        $this->dahra = $merchant->branches()->where('name', 'فرع الظهرة')->firstOrFail();

        $this->waiting();
        $this->inInspection();
        $this->settled();
        $this->withTayser();
    }

    private function waiting(): void
    {
        $this->dueFromRequest($this->requestOn($this->owner, $this->customer('+218910003304'), $this->gargi, 'لابتوب Lenovo IdeaPad 3', 4, MerchantHomeDemoPlan::at(1, '09:15'),
            ['أزرار لوحة المفاتيح', 'بعض أزرار لوحة المفاتيح لا تستجيب منذ اليوم الثاني.'], 'EX-2041'));
        $this->dueFromRequest($this->requestOn($this->owner, $this->customer('+218910004417'), $this->gargi, 'مكيف Gree 18000', 2, MerchantHomeDemoPlan::today(0.4),
            ['لا يبرّد', 'المكيف يعمل لكنه لا يبرّد حتى على أقل درجة.'], 'EX-2042'));
        $this->dueFromRequest($this->requestOn($this->owner, $this->customer('+218910005678'), $this->dahra, 'سامسونج Galaxy A55', 12, MerchantHomeDemoPlan::today(0.5),
            ['الشاشة تومض', 'الشاشة تومض عند خفض السطوع، وبدأت المشكلة بعد أسبوع من الاستلام.'], 'EX-2044'));
    }

    private function inInspection(): void
    {
        $tv = $this->requestOn($this->owner, $this->customer('+218940002210'), $this->gargi, 'تلفزيون TCL 55', 3, MerchantHomeDemoPlan::at(2, '10:05'),
            ['خط عمودي في الشاشة', 'ظهر خط عمودي في منتصف الشاشة.'], 'EX-2039', self::DAHRA);
        AcceptReplacementForInspection::run($this->owner, $tv, InspectionMethod::StoreDriverCollects);
        MarkReplacementReceived::run($this->owner, $tv);
        $arrived = MerchantHomeDemoPlan::at(1, '17:30');
        $this->moveBack($tv, ['accepted_at' => MerchantHomeDemoPlan::at(2, '11:00'), 'received_at' => $arrived, 'inspection_by' => BusinessDays::after($arrived, 2)]);

        $washer = $this->requestOn($this->owner, $this->customer('+218923003318'), $this->gargi, 'غسالة LG 9 كيلو', 3, MerchantHomeDemoPlan::at(2, '12:40'),
            ['لا تعصر', 'الغسالة لا تبدأ دورة العصر وتتوقف برسالة خطأ.'], 'EX-2043');
        $this->pieceInStock($this->owner, $this->gargi, 'غسالة LG 9 كيلو');
        ConfirmReplacement::run($this->owner, AcceptReplacementForInspection::run($this->owner, $washer, InspectionMethod::CustomerBrings));

        $fridge = $this->requestOn($this->owner, $this->customer('+218925550101'), $this->gargi, 'ثلاجة LG 420 لتر', 5, MerchantHomeDemoPlan::at(3, '13:10'),
            ['لا تبرّد الفريزر', 'الثلاجة تبرّد لكن الفريزر لا يتجمّد.'], 'EX-2036');
        MarkNoReplacement::run($this->owner, MarkReplacementReceived::run($this->owner, AcceptReplacementForInspection::run($this->owner, $fridge, InspectionMethod::StoreDriverCollects)));
    }

    private function settled(): void
    {
        $lg = $this->requestOn($this->owner, $this->customer('+218940002210'), $this->gargi, 'ثلاجة LG 18 قدم', 6, MerchantHomeDemoPlan::at(4, '10:20'),
            ['صوت عالٍ من المحرك', 'صوت طنين عالٍ من المحرك طوال الليل.'], 'EX-2035');
        $this->pieceInStock($this->owner, $this->dahra, 'ثلاجة LG 18 قدم');
        $ready = ConfirmReplacement::run($this->owner, MarkReplacementReceived::run($this->owner, AcceptReplacementForInspection::run($this->owner, $lg, InspectionMethod::CustomerBrings)), $this->dahra);
        HandOverReplacement::run($this->owner, $ready, (string) $ready->handover_code);
        $this->moveBack($lg, ['replaced_at' => MerchantHomeDemoPlan::at(2, '12:00'), 'closed_at' => MerchantHomeDemoPlan::at(2, '12:00')]);

        $phone = $this->requestOn($this->owner, $this->customer('+218920005520'), $this->gargi, 'سامسونج Galaxy S24', 5, MerchantHomeDemoPlan::at(3, '09:40'),
            ['الشاشة لا تستجيب', 'الشاشة لا تستجيب للمس في الجزء السفلي.'], 'EX-2031');
        $inspected = MarkReplacementReceived::run($this->owner, AcceptReplacementForInspection::run($this->owner, $phone, InspectionMethod::CustomerBrings));
        RejectReplacement::run($this->owner, $inspected, ReplacementRejectionReason::MisuseDamage, 'كسر بسبب سقوط', $this->defectPhotos(2, 'inspection'));
        DisputeReplacementRejection::run($phone->customer, $phone, 'الشاشة لم تسقط، المشكلة ظهرت وحدها.');
    }

    private function withTayser(): void
    {
        $support = User::query()->where('organization_type', 'tayser')->holdingStaffRole([TayserRole::GeneralManager, TayserRole::Operations, TayserRole::Support])->firstOrFail();

        $ac = $this->requestOn($this->owner, $this->customer('+218925550102'), $this->gargi, 'مكيف Gree 18000', 6, MerchantHomeDemoPlan::at(4, '15:30'),
            ['تسريب ماء', 'يتسرب الماء من الوحدة الداخلية على الجدار.'], 'EX-2038');
        $this->moveBack($ac, ['respond_by' => MerchantHomeDemoPlan::at(1, '15:30')]);
        EscalateOverdueReplacements::run();

        $headphones = $this->requestOn($this->owner, $this->customer('+218925550103'), $this->gargi, 'سماعات JBL Tune 520', 5, MerchantHomeDemoPlan::at(4, '11:00'),
            ['السماعة اليسرى لا تعمل', 'لا يخرج صوت من السماعة اليسرى.'], 'EX-2034');
        $this->rejectAndDispute($headphones, ReplacementRejectionReason::MisuseDamage, 'سلك مقطوع');
        ArbitrateReplacement::run($support, $headphones, ArbitrationDecision::Replace, 'السلك سليم والعيب في السماعة نفسها.');

        $washer = $this->requestOn($this->owner, $this->customer('+218925550103'), $this->dahra, 'غسالة LG 9 كيلو', 6, MerchantHomeDemoPlan::at(5, '14:00'),
            ['تسريب من الباب', 'يتسرب الماء من باب الغسالة أثناء الغسيل.'], 'EX-2033');
        $this->rejectAndDispute($washer, ReplacementRejectionReason::NoDefectFound, 'جربناها ثلاث دورات بلا تسريب');
        ArbitrateReplacement::run($support, $washer, ArbitrationDecision::UpholdRejection, 'الفحص لم يُظهر تسريباً، والتسريب من خرطوم التصريف في المنزل.');
    }

    private function rejectAndDispute(ReplacementRequest $request, ReplacementRejectionReason $reason, string $note): void
    {
        $inspected = MarkReplacementReceived::run($this->owner, AcceptReplacementForInspection::run($this->owner, $request, InspectionMethod::CustomerBrings));
        RejectReplacement::run($this->owner, $inspected, $reason, $note, $this->defectPhotos(2, 'inspection'));
        DisputeReplacementRejection::run($request->customer, $request);
    }

    private function customer(string $phone): Customer
    {
        return Customer::query()->where('phone', $phone)->firstOrFail();
    }
}
