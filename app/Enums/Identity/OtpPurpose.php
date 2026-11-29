<?php

declare(strict_types=1);

namespace App\Enums\Identity;

/**
 * Why a one-time code was sent; a code only verifies for its own purpose.
 */
enum OtpPurpose: string
{
    case NewDeviceSignIn = 'new_device_sign_in';
    case PasswordReset = 'password_reset';
    case MerchantApplication = 'merchant_application';
    case MerchantApplicationSubmit = 'merchant_application_submit';
    case MerchantAgreement = 'merchant_agreement';
    case AccountChange = 'account_change';
    case OrderConfirmation = 'order_confirmation';
    case AutoDebitMandate = 'auto_debit_mandate';
    case SaleConfirmation = 'sale_confirmation';
}
