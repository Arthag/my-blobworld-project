import {
    AmbientLight,
    CanvasTexture,
    Color,
    DirectionalLight,
    Group,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PerspectiveCamera,
    PlaneGeometry,
    Scene,
    SphereGeometry,
} from 'three';

import type { BlobAppearance, LightingMode } from '@/types/blob';

import { parseColor, primaryColor } from './colors';
import {
    BLOB_BASE_RADIUS,
    CAMERA_DISTANCE,
    CAMERA_FOV_DEGREES,
    CAMERA_TARGET_Y,
    IDLE,
    LIGHTING,
    MAX_BLOB_SIZE,
    MIN_BLOB_SIZE,
} from './constants';
import { applyBodyColor, createBodyMaterial, type BodyMaterial } from './materials';

// Everything that is identical for every Blob is created once and shared, so 30 Blobs do not
// mean 30 copies of the same geometry, material or texture. Shared objects are never disposed
// by a single BlobModel.
const bodyGeometry = new SphereGeometry(1, 48, 32);
const eyeGeometry = new SphereGeometry(1, 14, 10);
const shadowGeometry = new PlaneGeometry(1, 1);

const eyeMaterials: Record<LightingMode, MeshStandardMaterial> = {
    normal: new MeshStandardMaterial({ color: 0xffffff, roughness: 0.25 }),
    // Eyes stay readable in the dark with a faint white glow.
    gloom: new MeshStandardMaterial({ color: 0xffffff, roughness: 0.25, emissive: 0xffffff, emissiveIntensity: 0.35 }),
};
const pupilMaterial = new MeshStandardMaterial({ color: 0x1b1b24, roughness: 0.2 });

let shadowMaterial: MeshBasicMaterial | null = null;

function getShadowMaterial(): MeshBasicMaterial {
    if (shadowMaterial) {
        return shadowMaterial;
    }
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 128;
    const context = canvas.getContext('2d');
    if (!context) {
        throw new Error('2D canvas context is not available.');
    }
    const gradient = context.createRadialGradient(64, 64, 0, 64, 64, 64);
    gradient.addColorStop(0, 'rgba(0,0,0,0.45)');
    gradient.addColorStop(1, 'rgba(0,0,0,0)');
    context.fillStyle = gradient;
    context.fillRect(0, 0, 128, 128);
    shadowMaterial = new MeshBasicMaterial({ map: new CanvasTexture(canvas), transparent: true, depthWrite: false });
    return shadowMaterial;
}

function clampSize(size: number): number {
    // Display safety only. The authoritative size rules live in Laravel.
    return Math.min(MAX_BLOB_SIZE, Math.max(MIN_BLOB_SIZE, Number.isFinite(size) ? size : 1));
}

/** Deterministic number in [0, 1) from a Blob id, so every Blob animates a little differently. */
function variance(id: number, channel: number): number {
    const x = Math.sin(id * 12.9898 + channel * 78.233) * 43758.5453;
    return x - Math.floor(x);
}

/**
 * The Three.js scene for one Blob: body, eyes, shadow, lights and camera.
 * Owns its body material and animation state; geometries and the remaining materials are shared.
 * Knows nothing about breeding or inheritance, it only reads Blob attributes.
 */
export class BlobModel {
    readonly scene = new Scene();
    readonly camera = new PerspectiveCamera(CAMERA_FOV_DEGREES, 1, 0.1, 50);
    readonly background = new Color();

    private readonly ambient = new AmbientLight(0xffffff);
    private readonly key = new DirectionalLight(0xffffff);
    private readonly root = new Group();
    private readonly body: Mesh;
    private readonly eyes: Group[] = [];
    private readonly pupils: Mesh[] = [];
    private readonly eyeWhites: Mesh[] = [];
    private readonly shadow: Mesh;
    private bodyMaterial: BodyMaterial;
    private appliedMaterialModel: string;

    // Individual animation state: no two Blobs breathe, blink or look around in sync.
    private readonly phase: number;
    private readonly breatheSpeed: number;
    private readonly breatheAmount: number;
    private readonly blinkInterval: number;
    private readonly lookSpeed: number;

    private size = 1;
    private scale = 1;
    private lighting: LightingMode;
    private aspect = 0;

    constructor(blob: BlobAppearance, lighting: LightingMode, scale = 1) {
        this.lighting = lighting;
        this.scale = scale;

        this.phase = variance(blob.id, 0) * Math.PI * 2;
        this.breatheSpeed = IDLE.breatheSpeed * (0.85 + variance(blob.id, 1) * 0.3);
        this.breatheAmount = IDLE.breatheAmount * (0.8 + variance(blob.id, 2) * 0.4);
        this.blinkInterval = IDLE.blinkIntervalSeconds * (0.7 + variance(blob.id, 3) * 0.6);
        this.lookSpeed = 0.35 + variance(blob.id, 4) * 0.4;

        this.bodyMaterial = createBodyMaterial(blob.genes.meshMaterialModel);
        this.appliedMaterialModel = blob.genes.meshMaterialModel;
        this.body = new Mesh(bodyGeometry, this.bodyMaterial);

        for (const side of [-1, 1]) {
            const eye = new Group();
            const white = new Mesh(eyeGeometry, eyeMaterials[lighting]);
            white.scale.setScalar(0.16);
            const pupil = new Mesh(eyeGeometry, pupilMaterial);
            pupil.scale.setScalar(0.085);
            pupil.position.set(0, 0, 0.12);
            eye.add(white, pupil);
            eye.position.set(side * 0.32, 0.18, 0.86);
            this.eyes.push(eye);
            this.eyeWhites.push(white);
            this.pupils.push(pupil);
            this.body.add(eye);
        }

        this.shadow = new Mesh(shadowGeometry, getShadowMaterial());
        this.shadow.rotation.x = -Math.PI / 2;
        this.shadow.position.y = 0.002;
        this.shadow.scale.setScalar(2.2);
        this.scene.add(this.shadow);

        this.root.add(this.body);
        this.scene.add(this.root, this.ambient, this.key);
        this.key.position.set(2.5, 4, 3.5);

        this.camera.position.set(0, CAMERA_TARGET_Y + 0.55, CAMERA_DISTANCE);
        this.camera.lookAt(0, CAMERA_TARGET_Y, 0);

        this.applyAppearance(blob);
    }

    /** Replaces the displayed Blob, e.g. after the player edits colors in the prototype. */
    update(blob: BlobAppearance, lighting: LightingMode, scale = 1): void {
        this.lighting = lighting;
        this.scale = scale;
        this.applyAppearance(blob);
    }

    setAspect(aspect: number): void {
        if (aspect === this.aspect) {
            return;
        }
        this.aspect = aspect;
        this.camera.aspect = aspect;
        // Keep the Blob fully visible in tall or narrow viewports by widening the vertical FOV.
        this.camera.fov = aspect < 1 ? CAMERA_FOV_DEGREES / Math.max(aspect, 0.5) : CAMERA_FOV_DEGREES;
        this.camera.updateProjectionMatrix();
    }

    /** Advances the idle animation. `time` is in seconds. */
    animate(time: number): void {
        const t = time + this.phase;
        const breathe = Math.sin(t * this.breatheSpeed);
        const squash = 1 + breathe * this.breatheAmount;
        const radius = BLOB_BASE_RADIUS * this.size * this.scale;

        this.body.scale.set(radius / squash, radius * squash, radius / squash);
        // The Blob rests on the ground: its bottom stays at y = 0 while it squashes.
        this.root.position.y = radius * squash + Math.max(0, breathe) * IDLE.bobAmount;

        const blinkPhase = t % this.blinkInterval;
        const blink = blinkPhase < IDLE.blinkDurationSeconds
            ? Math.sin((blinkPhase / IDLE.blinkDurationSeconds) * Math.PI)
            : 0;
        const lookX = Math.sin(t * this.lookSpeed) * 0.035;
        const lookY = Math.sin(t * this.lookSpeed * 0.7 + 1.3) * 0.015;
        for (let i = 0; i < this.eyes.length; i++) {
            this.eyes[i]?.scale.set(1, 1 - blink * 0.9, 1);
            this.pupils[i]?.position.set(lookX, lookY, 0.12);
        }
    }

    /** Releases what this model owns. Shared geometries and materials stay alive. */
    dispose(): void {
        this.bodyMaterial.dispose();
    }

    private applyAppearance(blob: BlobAppearance): void {
        const { genes } = blob;

        if (genes.meshMaterialModel !== this.appliedMaterialModel) {
            this.bodyMaterial.dispose();
            this.bodyMaterial = createBodyMaterial(genes.meshMaterialModel);
            this.body.material = this.bodyMaterial;
            this.appliedMaterialModel = genes.meshMaterialModel;
        }

        const look = LIGHTING[this.lighting];
        const color = this.lighting === 'gloom'
            ? primaryColor(genes.gloomColors)
            : primaryColor(genes.colors);
        applyBodyColor(this.bodyMaterial, color, look.glow);

        this.size = clampSize(genes.size);
        this.background.set(parseColor(look.background));
        this.ambient.intensity = look.ambient;
        this.key.intensity = look.key;

        for (const white of this.eyeWhites) {
            white.material = eyeMaterials[this.lighting];
        }
        // No ground shadow in the dark: skipping the mesh also skips a draw call.
        this.shadow.visible = this.lighting !== 'gloom';
    }
}
