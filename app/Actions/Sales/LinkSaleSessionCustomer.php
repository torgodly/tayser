<?php

declare(strict_types=1);

namespace App\Actions\Sales;

use App\Actions\Orders\NotifyOrderCustomer;
use App\Data\Sales\SaleSessionCheck;
use App\Enums\Orders\OrderMessage;
use App\Enums\Orders\OrderRefusalReason;
use App\Enums\Sales\SaleSessionOutcome;
use App\Exceptions\Orders\OrderRefusal;
use App\Http\Portals\PortalContext;
use App\Models\Customer;
use App\Models\SaleSession;
use App\Models\User;
use App\States\Sales\SaleSessionStatus\Cart;
use App\Support\Phone\LibyanPhone;
use App\Support\Sales\SaleLinking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The seller links the cart to the customer's phone when scanning is not possible (MW-1.2 «ربط
 * الزبون · رقم الهاتف»). The result tells the seller what to do (GS4-03): within the limit the
 * cart goes to the customer's app; a number without an account gets a sign-up link by SMS and
 * nothing is reserved; pending activation, rejected, blocked and over-limit customers each get
 * their own advice.
 */
class LinkSaleSessionCustomer
{
    use AsAction;

    public function __construct(private readonly SaleLinking $linking) {}

    public function handle(User $seller, SaleSession $session, string $phone): SaleSessionCheck
    {
        Gate::forUser($seller)->authorize('manage', $session);
        Validator::make(['phone' => $phone], ['phone' => ['required', LibyanPhone::rule()]])->validate();
        $number = LibyanPhone::parse($phone) ?? throw new OrderRefusal(OrderRefusalReason::CustomerNotLinked);

        return DB::transaction(function () use ($session, $number): SaleSessionCheck {
            $locked = SaleSession::query()->with(['branch', 'merchant'])->lockForUpdate()->findOrFail($session->id);

            if (! $locked->status instanceof Cart) {
                throw new OrderRefusal(OrderRefusalReason::SessionNotOpen);
            }

            $customer = Customer::query()->where('phone', $number->formatE164())->first();

            if ($customer === null) {
                $locked->forceFill(['outcome' => SaleSessionOutcome::NotRegistered, 'customer_phone' => $number->formatE164()])->save();
                NotifyOrderCustomer::run($number, OrderMessage::SignupLink, ['store' => $locked->merchant->displayName()]);

                return new SaleSessionCheck(SaleSessionOutcome::NotRegistered);
            }

            $check = $this->linking->check($locked, $customer);
            $this->linking->apply($locked, $customer, $check);

            return $check;
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['phone' => ['required', 'string', 'max:20']];
    }

    /**
     * Keeps the check's figures (the plan, its monthly installment or the difference over the limit) for the panel.
     */
    public function asController(ActionRequest $request, SaleSession $saleSession): RedirectResponse
    {
        $check = $this->handle(PortalContext::staff($request), $saleSession, $request->string('phone')->toString());
        $request->session()->put(ShowInStoreSales::CHECKS.'.'.$saleSession->public_id, $check->figures());

        return back();
    }
}
