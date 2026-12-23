import { useTranslation } from '@/hooks/useTranslation';
import type { LightingMode } from '@/types/blob';

interface LightSwitchProps {
    lighting: LightingMode;
    onChange: (lighting: LightingMode) => void;
    /** "all" switches every Blob on the page (on only while every box is on); otherwise it is one box. */
    scope?: 'box' | 'all';
}

/** Toggles between normal colors (lights on) and Gloom colors (lights off). */
export default function LightSwitch({ lighting, onChange, scope = 'box' }: LightSwitchProps) {
    const { t } = useTranslation();
    const lightsOn = lighting === 'normal';
    const label = scope === 'all' ? t('lights.all') : t(lightsOn ? 'lights.on' : 'lights.off');

    return (
        <button
            type="button"
            role="switch"
            aria-checked={lightsOn}
            onClick={() => onChange(lightsOn ? 'gloom' : 'normal')}
            className={`rounded-full px-3 py-1 text-xs font-medium ${
                lightsOn ? 'border border-amber-400 bg-amber-100 text-stone-800' : 'bg-slate-800 text-cyan-200'
            }`}
        >
            {lightsOn ? '☀' : '☾'} {label}
        </button>
    );
}
