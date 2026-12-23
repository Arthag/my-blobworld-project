import { Color } from 'three';

import { FALLBACK_COLOR } from './constants';

const HEX_COLOR = /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i;

/**
 * Parses a hex color from Blob data. Invalid values fall back to a neutral gray
 * instead of throwing, so one bad record cannot break the whole page.
 */
export function parseColor(value: string | undefined): Color {
    return new Color(value !== undefined && HEX_COLOR.test(value) ? value : FALLBACK_COLOR);
}

/**
 * Only `unicolor` is rendered in version 1. Other color models fall back to the first color
 * until gradients are designed (docs/game-design.md section 3).
 */
export function primaryColor(colors: readonly string[]): Color {
    return parseColor(colors[0]);
}
