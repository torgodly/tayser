<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Lorisleiva\Actions\Concerns\WithAttributes;
use Symfony\Component\Finder\Finder;

/*
|--------------------------------------------------------------------------
| Architecture rules (engineering kit)
|--------------------------------------------------------------------------
|
| Installed from
| .ai/skills/laravel-pest-testing/templates/ArchTest.php to tests/Unit/ArchTest.php.
| One test per kit rule; the description is the rule.
| Run only these:  vendor/bin/pest --group=arch
| A violation is fixed in the code. An exception is ->ignoring(<FQCN>) with a
| comment giving the reason and the owner's approval. Never delete a rule.
| Rationale and adaptations: .ai/skills/laravel-pest-testing/references/arch-rules.md
|
*/

// Presets (Pest 5) ------------------------------------------------------

arch('no debugging or legacy PHP functions')->preset()->php();

arch('no unsafe functions (eval, exec, unserialize, md5, rand, ...)')->preset()->security();

// Actions are the controllers (action-as-controller), so they may reference
// App\Http (resources, middleware classes). ignoring() relaxes the whole preset
// for App\Actions; the rules below restore what matters there.
arch('Laravel directory and naming conventions')->preset()->laravel()->ignoring('App\Actions');

arch('no debug helpers or env() in application code')
    ->expect(['dd', 'ddd', 'dump', 'env', 'exit', 'ray'])
    ->not->toBeUsed();

// General code rules -----------------------------------------------------

arch('application code declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('application code uses strict comparisons')
    ->expect('App')
    ->toUseStrictEquality();

arch('class names match their file paths exactly (PSR-4 casing)')
    ->expect('App')
    ->toBeCasedCorrectly();

arch('source files stay at or under 300 lines')
    ->expect('App')
    ->toHaveLineCountLessThan(301);

// Signature to closing brace; declarative list methods (rules, casts, toArray, ...) are exempt.
test('methods in app/ stay at or under 40 lines', function () {
    $maxLines = 40;
    $declarative = ['rules', 'messages', 'attributes', 'casts', 'toArray', 'toAttributes'];
    $tooLong = [];

    foreach (Finder::create()->files()->in(dirname(__DIR__, 2).'/app')->name('*.php') as $file) {
        $class = 'App\\'.Str::of($file->getRelativePathname())->beforeLast('.php')->replace('/', '\\');

        if (! class_exists($class) && ! trait_exists($class) && ! enum_exists($class)) {
            continue;
        }

        foreach ((new ReflectionClass($class))->getMethods() as $method) {
            $lines = $method->getEndLine() - $method->getStartLine() + 1;

            if ($method->getFileName() === $file->getRealPath() && $lines > $maxLines && ! in_array($method->getName(), $declarative, true)) {
                $tooLong[] = "{$class}::{$method->getName()}() has {$lines} lines";
            }
        }
    }

    expect($tooLong)->toBe([]);
})->group('arch');

// Actions (lorisleiva/laravel-actions) ----------------------------------

arch('actions use the AsAction trait and define handle()')
    ->expect('App\Actions')
    ->classes()
    ->toUseTrait(AsAction::class)
    ->toHaveMethod('handle');

arch('the AsAction trait is only used inside App\Actions')
    ->expect(AsAction::class)
    ->toOnlyBeUsedIn('App\Actions');

arch('actions are named verb-noun without technical suffixes')
    ->expect('App\Actions')
    ->not->toHaveSuffix('Action')
    ->not->toHaveSuffix('Service')
    ->not->toHaveSuffix('Manager')
    ->not->toHaveSuffix('Controller');

arch('actions are not final, so tests can mock them')
    ->expect('App\Actions')
    ->classes()
    ->not->toBeFinal();

arch('actions expose only handle() and laravel-actions hooks')
    ->expect('App\Actions')
    ->not->toHavePublicMethodsBesides([
        '__construct', 'handle', 'asController', 'asJob', 'asListener', 'asCommand',
        'authorize', 'rules', 'prepareForValidation', 'withValidator', 'afterValidator',
        'getValidator', 'getValidationData', 'getValidationMessages', 'getValidationAttributes',
        'getValidationRedirect', 'getValidationErrorBag', 'getValidationFailure',
        'getAuthorizationFailure', 'htmlResponse', 'jsonResponse', 'getControllerMiddleware',
        'configureJob', 'getJobBackoff', 'getJobRetryUntil', 'getJobMiddleware', 'jobFailed',
        'getJobDisplayName', 'getJobTags', 'getJobUniqueId', 'getJobUniqueFor', 'getJobUniqueVia',
        'getJobDebounceFor', 'getJobDebounceId', 'getJobDebounceVia', 'shouldQueue',
        'getCommandSignature', 'getCommandName', 'getCommandDescription', 'getCommandHelp',
        'isCommandHidden',
    ]);

arch('actions never use WithAttributes (it skips rules() and authorize())')
    ->expect('App\Actions')
    ->classes()
    ->not->toUseTrait(WithAttributes::class);

arch('actions get input as arguments, never from request, auth, or session globals')
    ->expect('App\Actions')
    ->not->toUse([
        'request', 'auth', 'session',
        'Illuminate\Http\Request',
        'Illuminate\Support\Facades\Request',
        'Illuminate\Support\Facades\Auth',
        'Illuminate\Support\Facades\Session',
    ]);

arch('models never depend on actions or the HTTP layer')
    ->expect('App\Models')
    ->not->toUse(['App\Actions', 'App\Http']);

// Controllers hold no business logic (they exist for the Precognition ADR and API endpoints)

arch('controllers delegate side effects to actions')
    ->expect('App\Http\Controllers')
    ->not->toUse([
        'Illuminate\Support\Facades\DB',
        'Illuminate\Support\Facades\Mail',
        'Illuminate\Support\Facades\Notification',
        'Illuminate\Support\Facades\Queue',
        'Illuminate\Support\Facades\Bus',
        'Illuminate\Support\Facades\Event',
        'Illuminate\Support\Facades\Http',
        'dispatch',
        'event',
    ]);

// JSON APIs (laravel-api) --------------------------------------------------

arch('API resources extend JsonResource')
    ->expect('App\Http\Resources')
    ->classes()
    ->toExtend(JsonResource::class);

arch('API form requests reject unknown fields')
    ->expect('App\Http\Requests\Api')
    ->classes()
    ->toHaveAttribute(FailOnUnknownFields::class);

// Models and test data -----------------------------------------------------

arch('models have factories, so tests build data through them')
    ->expect('App\Models')
    ->classes()
    ->toUseTrait(HasFactory::class)
    ->ignoring('App\Models\Scopes');
