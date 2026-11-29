<?php

declare(strict_types=1);

use App\Http\Controllers\Onboarding\AgreementController;
use App\Http\Controllers\Onboarding\AgreementDocumentController;
use App\Http\Controllers\Onboarding\ApplicantCodeController;
use App\Http\Controllers\Onboarding\ApplicationController;
use App\Http\Controllers\Onboarding\ApplicationStatusController;
use App\Http\Controllers\Onboarding\ApplicationStepController;
use App\Http\Controllers\Onboarding\ReapplyController;
use App\Http\Controllers\Onboarding\ResendApplicantCodeController;
use App\Http\Controllers\Onboarding\SaveApplicationBranchesController;
use App\Http\Controllers\Onboarding\SaveBusinessDetailsController;
use App\Http\Controllers\Onboarding\SaveCommercialRegisterController;
use App\Http\Controllers\Onboarding\SaveOwnerPassportController;
use App\Http\Controllers\Onboarding\SaveSalesSettingsController;
use App\Http\Controllers\Onboarding\SaveTransferAccountController;
use App\Http\Controllers\Onboarding\ScanCommercialRegisterController;
use App\Http\Controllers\Onboarding\ScanOwnerPassportController;
use App\Http\Controllers\Onboarding\SendAgreementCodeController;
use App\Http\Controllers\Onboarding\SendSubmissionCodeController;
use App\Http\Controllers\Onboarding\StartApplicationController;
use App\Http\Controllers\Onboarding\SubmitApplicationController;
use App\Http\Controllers\Onboarding\UploadApplicationDocumentController;
use App\Http\Middleware\RefreshHistoryAfterWrites;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware\EncryptHistory;

/*
|--------------------------------------------------------------------------
| Store application (MW-0.4, MW-0.5, MW-0.6), public applicant
|--------------------------------------------------------------------------
|
| Required from routes/portals/merchant.php inside the /merchant prefix. The applicant is not a
| user: guests only (never a staff session, ADR 0006 §3), the verified phone lives in the session,
| and every route is rate-limited per session and IP; the code and "number registered" endpoints
| add the per-IP and per-phone code limiters (ADR 0006 §21). History is encrypted and every save
| clears it, so browser Back reloads a step from the server (RefreshHistoryAfterWrites).
|
*/

Route::middleware(['guest', 'throttle:applicant', EncryptHistory::class, RefreshHistoryAfterWrites::class])->group(function (): void {
    Route::get('apply', [StartApplicationController::class, 'show'])->name('apply');
    Route::post('apply', [StartApplicationController::class, 'store'])->middleware('throttle:otp-send')->name('apply.store');
    Route::get('apply/code', [ApplicantCodeController::class, 'show'])->name('apply.code');
    Route::post('apply/code', [ApplicantCodeController::class, 'store'])->middleware('throttle:otp-verify')->name('apply.code.verify');
    Route::post('apply/code/resend', ResendApplicantCodeController::class)->middleware('throttle:otp-send')->name('apply.code.resend');

    Route::prefix('application')->name('application')->group(function (): void {
        Route::get('/', [ApplicationController::class, 'show'])->name('');
        Route::get('status', [ApplicationStatusController::class, 'show'])->name('.status');
        Route::post('reapply', ReapplyController::class)->name('.reapply');

        Route::get('steps/{step}', [ApplicationStepController::class, 'show'])->name('.step');
        Route::post('steps/commercial-register', SaveCommercialRegisterController::class)->name('.commercial-register');
        Route::post('steps/commercial-register/scan', ScanCommercialRegisterController::class)->name('.commercial-register.scan');
        Route::post('steps/business', SaveBusinessDetailsController::class)->name('.business');
        Route::post('steps/owner-passport', SaveOwnerPassportController::class)->name('.owner-passport');
        Route::post('steps/owner-passport/scan', ScanOwnerPassportController::class)->name('.owner-passport.scan');
        Route::post('steps/branches', SaveApplicationBranchesController::class)->name('.branches');
        Route::post('documents/{type}', UploadApplicationDocumentController::class)->name('.documents.upload');
        Route::post('steps/transfer-account', SaveTransferAccountController::class)->name('.transfer-account');
        Route::post('steps/sales-settings', SaveSalesSettingsController::class)->name('.sales-settings');

        Route::post('submit/code', SendSubmissionCodeController::class)->middleware('throttle:otp-send')->name('.send-code');
        Route::get('confirm', [SubmitApplicationController::class, 'show'])->name('.confirm');
        Route::post('confirm/resend', SendSubmissionCodeController::class)->middleware('throttle:otp-send')->name('.confirm.resend');
        Route::post('confirm', [SubmitApplicationController::class, 'store'])->middleware('throttle:otp-verify')->name('.submit');

        Route::get('agreement', [AgreementController::class, 'show'])->name('.agreement');
        Route::get('agreement/document', AgreementDocumentController::class)->name('.agreement.document');
        Route::post('agreement/code', SendAgreementCodeController::class)->middleware('throttle:otp-send')->name('.agreement.code');
        Route::post('agreement', [AgreementController::class, 'store'])->middleware('throttle:otp-verify')->name('.agreement.accept');
    });
});
