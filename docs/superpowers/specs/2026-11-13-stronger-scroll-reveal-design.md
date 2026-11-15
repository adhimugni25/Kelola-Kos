# Stronger Scroll Reveal — Design

## Intent
Make the existing public-page scroll reveal more noticeable, since the current 16px/560ms opacity-and-translate effect feels too subtle.

## Goals and boundaries
- Increase the reveal motion to 32px, strengthen the fade, and scale from 0.98 to 1 over 700ms with a smooth easing curve.
- Keep the existing one-time-per-section IntersectionObserver behavior and reduced-motion handling unchanged.
- No new dependencies, JavaScript changes, or animation of unrelated pages/elements.

## Approaches
- **Tune existing CSS (chosen):** smallest change and preserves current observer/accessibility behavior.
- Add staggered child animations: more expressive, but broader and less consistent with the request to strengthen the current effect.
- Add an animation library: unnecessary dependency and complexity for this single transition.

## Implementation and verification
Update the `[data-scroll-reveal]` styles in `resources/css/app.css`; retain the existing reduced-motion media query and visible state. Run the landing-page test, full PHP test suite, `npm run build`, and `git diff --check`.

## Implementation calls
- Use a 32px vertical offset, initial opacity 0.45, scale 0.98, and 700ms transition; final opacity and scale are 1.
- Keep the current easing family, adapted to the longer duration.
