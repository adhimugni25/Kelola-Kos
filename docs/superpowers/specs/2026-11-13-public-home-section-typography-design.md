# Public Home Section Typography — Design

## Intent
Make headings and supporting descriptions on the public home page feel more professional and consistent, while leaving the hero entirely unchanged.

## Goals and boundaries
- Establish consistent hierarchy and spacing for section headings and descriptions after the hero: listings, partner map, subscription plans, FAQ, and contact.
- Improve readability with clear type scale, line height, and sensible text measure.
- Do not change hero markup/styles, copy, card layouts, section order, colors, or interaction behavior.

## Approaches
- **Shared type treatment for non-hero sections (chosen):** consistent hierarchy with small targeted Blade class updates; avoids introducing broad global styling.
- Edit each section independently: flexible, but likely to preserve current inconsistency.
- Rework overall section layouts: broader visual change than requested and risks altering content/card composition.

## Implementation direction
Use the existing Inter/system sans stack and theme colors. Give non-hero section headings a consistent stronger scale/weight and descriptions a comfortable 16px size, relaxed line-height, muted color, and a bounded measure. Keep the hero untouched. Apply the same language to section headings that have no description by adjusting only their heading treatment.

## Verification
Run the landing page feature tests, full PHP suite, Vite build, and `git diff --check`. Confirm the hero block is unchanged.

## Builder calls
The exact Tailwind utility values and whether a small shared CSS selector is cleaner than repeated classes are left to implementation, keeping the patch small and consistent with current Blade conventions.
