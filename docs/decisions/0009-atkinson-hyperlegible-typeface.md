# ADR-0009: Atkinson Hyperlegible Next and Mono, vendored as `woff2`

- Status: Proposed (owner review together with [design.md](../design.md))
- Date: 2026-12-01
- Related: [design.md §4.2](../design.md#42-typography), NFR-7, NFR-8, CSS-6; amends the "third-party files" rule of [ADR-0007](0007-vendored-assets-offline.md)

## Context
Three text jobs carry the product:
- a 6-character PIN copied from a projector;
- score numerals read from up to 15 m away;
- short labels read in a hurry on a phone.

Characters that look alike (`I/l/1`, `O/0`) and generic UI faces add friction to all three. The app must also work offline, so web fonts cannot come from a CDN.

## Decision
- Use **Atkinson Hyperlegible Next** (Braille Institute, SIL Open Font License 1.1) for all UI text. Weights are 400, 600 and 700.
- Use **Atkinson Hyperlegible Mono** at weight 600 **for the PIN only**. It may also be used for the score numerals, if Next turns out to lack tabular figures.
- Download the Latin-subset `woff2` files once into `pulseclass/assets/vendor/fonts/`, together with their licences (`OFL-next.txt`, `OFL-mono.txt`). Next is served as one variable file that covers all three weights. Load them with `@font-face` and `font-display: swap` in `style.css`.
- The fallback stack ends in system fonts plus Noto Nastaliq Urdu and Noto Sans Arabic, so Urdu question text renders.

## Consequences
- The PIN and the scores are more legible. The look is distinctive and has a functional reason behind it.
- About 100–200 KB of font files are added. They are cached after the first load, and the LAN cost is negligible.
- Fonts are added to the list of allowed vendored assets. Fonts are not code, so the "no third-party code" rule is unchanged.
- During S0, check whether Atkinson Hyperlegible Next includes the `tnum` OpenType feature. Record the result in [integrations.md](../integrations.md). **Result (P0-6, 2026-12-01): it does**, so score numerals stay in Next with `tabular-nums`.

## Alternatives considered
- **System font stack only:** zero cost, but it varies by device and does not reliably tell `O` from `0` in the PIN.
- **Inter, or Bootstrap's default stack:** the generic default, with no product-specific reason to use it.
- **A display serif:** adds personality, but hurts projector and phone legibility. Cream plus serif is also a known template tell.
