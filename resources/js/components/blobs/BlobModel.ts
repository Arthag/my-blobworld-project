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

import { primaryColor, parseColor } from './colors';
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

// Geometries and the shadow texture are identical for every Blob and are shared.
const bodyGeometry = new SphereGeometry(1, 48, 32);
const eyeGeometry = new SphereGeometry(1, 24, 16);
const shadowGeometry = new PlaneGeometry(1, 1);
let shadowTexture: CanvasTexture | null = null;

function getShadowTexture(): CanvasTexture {
    if (shadowTexture) {
        return shadowTexture;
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
    shadowTexture = new CanvasTexture(canvas);
    return shadowTexture;
}

function clampSize(size: number): number {
    // Display safety only. The authoritative size rules live in Laravel.
    return Math.min(MAX_BLOB_SIZE, Math.max(MIN_BLOB_SIZE, Number.isFinite(size) ? size : 1));
}

/**
 * The Three.js scene for one Blob: body, eyes, shadow, lights and camera.
 * Owns its own materials and animation state; geometries are shared.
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
    private readonly eyeMaterial = new MeshStandardMaterial({ color: 0xffffff, roughness: 0.25 });
    private readonly pupilMaterial = new MeshStandardMaterial({ color: 0x1b1b24, roughness: 0.2 });
    private readonly shadowMaterial = new MeshBasicMaterial({
        map: getShadowTexture(),
        transparent: true,
        depthWrite: false,
    });
    private bodyMaterial: BodyMaterial;
    private appliedMaterialModel: string;
    private readonly phase: number;
    private size = 1;
    private scale = 1;
    private blob: BlobAppearance;
    private lighting: LightingMode;

    constructor(blob: BlobAppearance, lighting: LightingMode, scale = 1) {
        this.blob = blob;
        this.lighting = lighting;
        this.scale = scale;
        this.phase = (blob.id * 1.37) % (Math.PI * 2);

        this.bodyMaterial = createBodyMaterial(blob.genes.meshMaterialModel);
        this.appliedMaterialModel = blob.genes.meshMaterialModel;
        this.body = new Mesh(bodyGeometry, this.bodyMaterial);

        for (const side of [-1, 1]) {
            const eye = new Group();
            const white = new Mesh(eyeGeometry, this.eyeMaterial);
            white.scale.setScalar(0.16);
            const pupil = new Mesh(eyeGeometry, this.pupilMaterial);
            pupil.scale.setScalar(0.085);
            pupil.position.set(0, 0, 0.12);
            eye.add(white, pupil);
            eye.position.set(side * 0.32, 0.18, 0.86);
            this.eyes.push(eye);
            this.body.add(eye);
        }

        const shadow = new Mesh(shadowGeometry, this.shadowMaterial);
        shadow.rotation.x = -Math.PI / 2;
        shadow.position.y = 0.002;
        shadow.scale.setScalar(2.2);
        this.scene.add(shadow);

        this.root.add(this.body);
        this.scene.add(this.root, this.ambient, this.key);
        this.key.position.set(2.5, 4, 3.5);

        this.camera.position.set(0, CAMERA_TARGET_Y + 0.55, CAMERA_DISTANCE);
        this.camera.lookAt(0, CAMERA_TARGET_Y, 0);

        this.applyAppearance();
    }

    /** Replaces the displayed Blob, e.g. after the player edits colors in the prototype. */
    update(blob: BlobAppearance, lighting: LightingMode, scale = 1): void {
        this.blob = blob;
        this.lighting = lighting;
        this.scale = scale;
        this.applyAppearance();
    }

    setAspect(aspect: number): void {
        this.camera.aspect = aspect;
        // Keep the Blob fully visible in tall or narrow viewports by widening the vertical FOV.
        this.camera.fov = aspect < 1 ? CAMERA_FOV_DEGREES / Math.max(aspect, 0.5) : CAMERA_FOV_DEGREES;
        this.camera.updateProjectionMatrix();
    }

    /** Advances the idle animation. `time` is in seconds. */
    animate(time: number): void {
        const t = time + this.phase;
        const breathe = Math.sin(t * IDLE.breatheSpeed);
        const squash = 1 + breathe * IDLE.breatheAmount;
        const radius = BLOB_BASE_RADIUS * this.size * this.scale;

        this.body.scale.set(radius / squash, radius * squash, radius / squash);
        // The Blob rests on the ground: its bottom stays at y = 0 while it squashes.
        this.root.position.y = radius * squash + Math.max(0, breathe) * IDLE.bobAmount;

        const blinkPhase = t % IDLE.blinkIntervalSeconds;
        const blink = blinkPhase < IDLE.blinkDurationSeconds
            ? Math.sin((blinkPhase / IDLE.blinkDurationSeconds) * Math.PI)
            : 0;
        for (const eye of this.eyes) {
            eye.scale.y = 1 - blink * 0.9;
        }
    }

    dispose(): void {
        this.bodyMaterial.dispose();
        this.eyeMaterial.dispose();
        this.pupilMaterial.dispose();
        this.shadowMaterial.dispose();
    }

    private applyAppearance(): void {
        const { genes } = this.blob;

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
        this.background.set(look.background);
        this.ambient.intensity = look.ambient;
        this.key.intensity = look.key;

        // Eyes stay readable in the dark with a faint glow in the Gloom color.
        this.eyeMaterial.emissive.copy(this.lighting === 'gloom' ? parseColor('#ffffff') : new Color(0));
        this.eyeMaterial.emissiveIntensity = this.lighting === 'gloom' ? 0.35 : 0;
        this.shadowMaterial.opacity = this.lighting === 'gloom' ? 0.0 : 1;
    }
}
