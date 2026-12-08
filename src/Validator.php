<?php
declare(strict_types=1);

namespace App;

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = trim((string)($data[$field] ?? ''));
            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $label = ucfirst(str_replace('_', ' ', $field));
                $msg = match ($name) {
                    'required' => $value === '' ? "{$label} is required." : null,
                    'min'      => $value !== '' && mb_strlen($value) < (int)$arg ? "{$label} must be at least {$arg} characters." : null,
                    'max'      => mb_strlen($value) > (int)$arg ? "{$label} must be at most {$arg} characters." : null,
                    'email'    => $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false ? "{$label} must be a valid email." : null,
                    'in'       => $value !== '' && !in_array($value, explode(',', (string)$arg), true) ? "{$label} has an invalid value." : null,
                    default    => null,
                };
                if ($msg !== null) {
                    $errors[$field] = $msg;
                    break;
                }
            }
        }
        return $errors;
    }
}
