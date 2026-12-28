<?php

namespace DutchCodingCompany\FilamentSocialite;

use Closure;
use Filament\Support\Concerns\EvaluatesClosures;
use InvalidArgumentException;

/**
 * The picture behind the login page. Closures are evaluated each time the page
 * is shown, so that the picture can change, for example with the season.
 */
class LoginPicture
{
    use EvaluatesClosures;

    protected string | Closure $sky = 'transparent';

    protected string $side = 'middle';

    protected int $phoneOffset = 0;

    protected bool $coversWindow = false;

    protected bool | Closure $isOnDarkSky = false;

    final public function __construct(protected string | Closure | null $url)
    {
        //
    }

    /**
     * Without an address, for example when the closure returns null, the pages stay as they are.
     */
    public static function make(string | Closure | null $url): static
    {
        return new static($url);
    }

    /**
     * The plain colour above the picture on phones, as in CSS.
     */
    public function sky(string | Closure $color): static
    {
        $this->sky = $color;

        return $this;
    }

    /**
     * The empty side of the picture. It is left, middle or right, and
     * the same for right-to-left languages, because the picture is not mirrored.
     */
    public function formOnThe(string $side): static
    {
        if (! in_array($side, ['left', 'middle', 'right'], true)) {
            throw new InvalidArgumentException("The form can be on the left, middle or right, not on the [{$side}].");
        }

        $this->side = $side;

        return $this;
    }

    /**
     * Where the left edge of the picture is on a phone, in pixels. The picture
     * is 800 pixels wide there, so -400 shows its right half. When it covers the
     * window it is wider, one and a half times the height of the window. It moves
     * only when the window is narrower than the picture, as on an upright phone.
     */
    public function phoneOffset(int $pixels): static
    {
        $this->phoneOffset = $pixels;

        return $this;
    }

    /**
     * The picture covers the whole window at every size, phones included, and
     * the page stands in the middle, across and down. The side has no effect then.
     */
    public function coverWindow(bool $condition = true): static
    {
        $this->coversWindow = $condition;

        return $this;
    }

    /**
     * White text on the sky.
     */
    public function onDarkSky(bool | Closure $condition = true): static
    {
        $this->isOnDarkSky = $condition;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->evaluate($this->url);
    }

    /**
     * Only the characters of a colour, so that it stays one value in a style attribute.
     */
    public function getSky(): string
    {
        return (string) preg_replace('~[^\w\s#%.,()/+*-]~', '', $this->evaluate($this->sky));
    }

    public function getSide(): string
    {
        return $this->coversWindow ? 'middle' : $this->side;
    }

    public function getPhoneOffset(): int
    {
        return $this->phoneOffset;
    }

    public function coversWindow(): bool
    {
        return $this->coversWindow;
    }

    public function isOnDarkSky(): bool
    {
        return (bool) $this->evaluate($this->isOnDarkSky);
    }
}
