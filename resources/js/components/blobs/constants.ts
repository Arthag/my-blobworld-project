// Tunable look-and-feel values for Blob rendering.
// Gloom glow strength and animations are open design questions (docs/game-design.md section 19),
// so every value here is a prototype default that is expected to change.

/** Valid adult size range from docs/game-design.md. Clamped for display safety only. */
export const MIN_BLOB_SIZE = 0.5;
export const MAX_BLOB_SIZE = 2.0;

/** Base radius of a Blob with size 1.0 in scene units. */
export const BLOB_BASE_RADIUS = 0.5;

/** Camera framing is fixed to the largest Blob, so smaller Blobs look smaller in the same box. */
export const CAMERA_FOV_DEGREES = 35;
export const CAMERA_DISTANCE = 5.2;
export const CAMERA_TARGET_Y = 0.55;

export const FALLBACK_COLOR = '#9aa5b1';

export const LIGHTING = {
    normal: {
        background: '#fdf3df',
        ambient: 0.9,
        key: 2.4,
        glow: 0,
    },
    gloom: {
        background: '#0b1020',
        ambient: 0.12,
        key: 0.35,
        /** Emissive strength of the body and eye highlights in Gloom mode. */
        glow: 0.75,
    },
} as const;

export const IDLE = {
    breatheSpeed: 1.8,
    breatheAmount: 0.045,
    bobAmount: 0.035,
    blinkIntervalSeconds: 3.6,
    blinkDurationSeconds: 0.14,
} as const;
