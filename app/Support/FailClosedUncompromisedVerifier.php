<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Checks passwords against the Have I Been Pwned range API (k-anonymity).
 *
 * Unlike the framework's NotPwnedVerifier, which treats API failures as "not compromised",
 * this verifier fails closed: when the check cannot be completed the password is rejected.
 */
class FailClosedUncompromisedVerifier implements UncompromisedVerifier
{
    public const string ENDPOINT = 'https://api.pwnedpasswords.com/range/';

    public const int TIMEOUT_SECONDS = 15;

    public function __construct(private readonly HttpFactory $http) {}

    /**
     * @param  array{value: mixed, threshold: int}  $data
     *
     * @throws ValidationException
     */
    public function verify($data): bool
    {
        $value = (string) $data['value'];

        if ($value === '') {
            return false;
        }

        $hash = Str::upper(sha1($value));
        $prefix = Str::substr($hash, 0, 5);
        $suffix = Str::substr($hash, 5);

        try {
            $body = $this->http
                ->withHeaders(['Add-Padding' => 'true'])
                ->timeout(self::TIMEOUT_SECONDS)
                ->get(self::ENDPOINT.$prefix)
                ->throw()
                ->body();
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'password' => __('We could not verify the security of this password right now. Please try again in a few minutes.'),
            ]);
        }

        return Str::of($body)->trim()->explode("\n")->doesntContain(function (string $line) use ($suffix, $data): bool {
            [$lineSuffix, $count] = array_pad(explode(':', trim($line)), 2, '0');

            return hash_equals($suffix, Str::upper($lineSuffix)) && (int) $count > $data['threshold'];
        });
    }
}
