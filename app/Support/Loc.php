<?php

namespace App\Support;

use JsonSerializable;
use Stringable;

/**
 * A user-facing string in every supported language ({"en": "...", "hi": "..."}).
 *
 * Casting to string returns the active locale, falling back to the app fallback
 * locale and then to any non-empty translation, so partially translated
 * content (e.g. an employer post written only in Hindi) still renders.
 */
final class Loc implements JsonSerializable, Stringable
{
    public const LOCALES = ['en', 'hi'];

    /** @param array<string,string> $values */
    public function __construct(private readonly array $values = []) {}

    /** @param  array<string,mixed>|string|self|null  $value */
    public static function make(array|string|self|null $value): self
    {
        if ($value instanceof self) {
            return $value;
        }
        if ($value === null) {
            return new self([]);
        }
        if (is_string($value)) {
            return new self(self::clean(['en' => $value]));
        }

        return new self(self::clean($value));
    }

    /** Same text in every language — for identifiers or language-neutral content. */
    public static function same(string $value): self
    {
        return new self(self::clean(array_fill_keys(self::LOCALES, $value)));
    }

    /**
     * @param  array<string,mixed>  $value
     * @return array<string,string>
     */
    private static function clean(array $value): array
    {
        $out = [];
        foreach (self::LOCALES as $locale) {
            $text = $value[$locale] ?? null;
            if (is_string($text) || is_numeric($text)) {
                $text = trim((string) $text);
                if ($text !== '') {
                    $out[$locale] = $text;
                }
            }
        }

        return $out;
    }

    public function get(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if (isset($this->values[$locale])) {
            return $this->values[$locale];
        }
        $fallback = config('app.fallback_locale', 'en');
        if (isset($this->values[$fallback])) {
            return $this->values[$fallback];
        }

        return $this->values ? reset($this->values) : '';
    }

    public function has(string $locale): bool
    {
        return isset($this->values[$locale]);
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    /** @return array<string,string> */
    public function toArray(): array
    {
        return $this->values;
    }

    public function __get(string $name): string
    {
        return $this->values[$name] ?? '';
    }

    public function __isset(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function __toString(): string
    {
        return $this->get();
    }

    public function jsonSerialize(): array
    {
        return $this->values;
    }
}
