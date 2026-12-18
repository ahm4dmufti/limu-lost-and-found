<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Accepts only addresses on the university domain from config('liu.email_domain').
 */
class LiuEmail implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = Str::lower((string) config('liu.email_domain'));

        // FR-01: the domain must match exactly (sub-domains and look-alikes are rejected).
        if (! is_string($value) || Str::lower(Str::afterLast($value, '@')) !== $domain) {
            $fail("The :attribute must be a university email address ending in @{$domain}.");
        }
    }
}
