import { useEffect, useState } from 'react';
import { Check, Copy, X } from 'lucide-react';
import { STORE_LIST } from '../data/stores';
import { StoreId, StoreModel } from '../types/store';

interface PaletteInspectorModalProps {
  isOpen: boolean;
  activeStore: StoreModel;
  onClose: () => void;
  onSelectStore: (id: StoreId) => void;
}

export function PaletteInspectorModal({
  isOpen,
  activeStore,
  onClose,
  onSelectStore,
}: PaletteInspectorModalProps) {
  const [copiedHex, setCopiedHex] = useState<string | null>(null);

  useEffect(() => {
    if (!isOpen) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [isOpen, onClose]);

  if (!isOpen) return null;

  const { theme } = activeStore;

  const handleCopyHex = async (hex: string) => {
    try {
      await navigator.clipboard.writeText(hex);
      setCopiedHex(hex);
      window.setTimeout(() => {
        setCopiedHex((prev) => (prev === hex ? null : prev));
      }, 1200);
    } catch {
      setCopiedHex(hex);
      window.setTimeout(() => setCopiedHex(null), 1200);
    }
  };

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-black/65 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-labelledby="palette-modal-title"
      onClick={onClose}
    >
      <div
        className={`w-full max-w-5xl max-h-[88vh] overflow-y-auto border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} shadow-2xl p-6 sm:p-8 space-y-8`}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-start justify-between gap-4">
          <div className="space-y-1">
            <p className={`text-xs font-medium ${theme.accentTextOnSurface}`}>
              Sistema cromático 60-30-10 y tipografía
            </p>
            <h2
              id="palette-modal-title"
              className={`${theme.displayFont} text-2xl sm:text-3xl font-semibold tracking-tight ${theme.textPrimary}`}
            >
              Paletas equilibradas de los 4 modelos
            </h2>
            <p className={`text-sm ${theme.textSecondary} max-w-2xl`}>
              Cada modelo distribuye 60% en lienzo neutro, 30% en superficies estructurales y 10%
              en un acento de alto contraste. Haz clic en cualquier tono para copiar su código HEX.
            </p>
          </div>

          <button
            type="button"
            onClick={onClose}
            aria-label="Cerrar inspector de paleta"
            className={`w-10 h-10 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.textPrimary} ${theme.radiusControl} shrink-0`}
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {STORE_LIST.map((model) => {
            const isCurrent = model.id === activeStore.id;
            return (
              <div
                key={model.id}
                className={`p-5 border ${theme.borderHairline} ${theme.surfaceMuted} ${theme.radiusCard} flex flex-col justify-between gap-5`}
              >
                <div className="space-y-4">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className={`text-xs font-mono-tabular ${theme.textMuted}`}>
                        Modelo {model.orderLabel} · {model.shortLabel}
                      </p>
                      <h3
                        className={`${model.theme.displayFont} text-lg font-semibold ${theme.textPrimary}`}
                      >
                        {model.brandName}
                      </h3>
                    </div>
                    {isCurrent && (
                      <span className={`text-xs font-medium ${theme.accentTextOnSurface}`}>
                        Activo
                      </span>
                    )}
                  </div>

                  <div className="h-3 w-full rounded-sm overflow-hidden flex border border-black/10">
                    <div
                      className="h-full"
                      style={{ width: '60%', backgroundColor: model.palette[0].hex }}
                      title={`60% ${model.palette[0].name}`}
                    />
                    <div
                      className="h-full"
                      style={{ width: '30%', backgroundColor: model.palette[1].hex }}
                      title={`30% ${model.palette[1].name}`}
                    />
                    <div
                      className="h-full"
                      style={{ width: '10%', backgroundColor: model.palette[2].hex }}
                      title={`10% ${model.palette[2].name}`}
                    />
                  </div>

                  <div className="space-y-2.5">
                    {model.palette.map((swatch) => {
                      const isCopied = copiedHex === swatch.hex;
                      return (
                        <button
                          key={swatch.hex}
                          type="button"
                          onClick={() => handleCopyHex(swatch.hex)}
                          className={`w-full flex items-center justify-between gap-3 p-2 text-left border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusControl} transition-colors ${
                            theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.03]'
                          }`}
                        >
                          <div className="flex items-center gap-3 min-w-0">
                            <span
                              className="w-7 h-7 rounded-md border border-black/15 shrink-0"
                              style={{ backgroundColor: swatch.hex }}
                              aria-hidden="true"
                            />
                            <div className="min-w-0">
                              <p className={`text-xs font-semibold truncate ${theme.textPrimary}`}>
                                {swatch.name}
                              </p>
                              <p className={`text-[11px] truncate ${theme.textMuted}`}>
                                {swatch.proportion} · {swatch.role}
                              </p>
                            </div>
                          </div>

                          <span
                            className={`inline-flex items-center gap-1 text-xs font-mono-tabular shrink-0 ${theme.textSecondary}`}
                          >
                            {isCopied ? (
                              <>
                                <Check className="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Copiado</span>
                              </>
                            ) : (
                              <>
                                <span>{swatch.hex}</span>
                                <Copy className="w-3 h-3 opacity-60" aria-hidden="true" />
                              </>
                            )}
                          </span>
                        </button>
                      );
                    })}
                  </div>

                  <p className={`text-xs leading-relaxed ${theme.textMuted}`}>
                    {model.typographyNote}
                  </p>
                </div>

                <button
                  type="button"
                  onClick={() => {
                    onSelectStore(model.id);
                    onClose();
                  }}
                  className={`w-full py-2.5 min-h-[40px] text-xs font-medium ${theme.radiusControl} transition-colors ${
                    isCurrent
                      ? `border ${theme.borderHairline} ${theme.textSecondary}`
                      : `${theme.accentBg} ${theme.accentBgHover} ${theme.accentText}`
                  }`}
                >
                  {isCurrent ? 'Modelo en pantalla' : `Ver tienda ${model.brandName}`}
                </button>
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
}
