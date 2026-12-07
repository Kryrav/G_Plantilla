import { Palette } from 'lucide-react';
import { STORE_LIST } from '../data/stores';
import { StoreId, StoreModel } from '../types/store';

interface StoreSwitcherBarProps {
  activeStore: StoreModel;
  onSelectStore: (id: StoreId) => void;
  onOpenPalette: () => void;
}

export function StoreSwitcherBar({
  activeStore,
  onSelectStore,
  onOpenPalette,
}: StoreSwitcherBarProps) {
  const { theme } = activeStore;

  return (
    <div
      className={`border-b ${theme.borderHairline} ${theme.surfaceMuted} transition-colors duration-200`}
      role="region"
      aria-label="Selector de modelos de tienda"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-between gap-3">
        <div className="flex items-center gap-1.5 overflow-x-auto no-scrollbar" role="tablist" aria-label="Modelos de tienda">
          {STORE_LIST.map((store) => {
            const isSelected = store.id === activeStore.id;
            return (
              <button
                key={store.id}
                type="button"
                role="tab"
                aria-selected={isSelected}
                onClick={() => onSelectStore(store.id)}
                className={`px-3.5 py-2 text-xs sm:text-sm font-medium whitespace-nowrap shrink-0 transition-colors duration-150 min-h-[40px] ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none ${
                  isSelected
                    ? `${theme.accentBg} ${theme.accentText}`
                    : `${theme.textSecondary} hover:opacity-100 opacity-80 ${
                        theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.05]'
                      }`
                }`}
              >
                <span className="font-mono-tabular opacity-75 mr-1.5">{store.orderLabel}.</span>
                <span>{store.shortLabel}</span>
                <span className="hidden md:inline opacity-75"> · {store.brandName}</span>
              </button>
            );
          })}
        </div>

        <button
          type="button"
          onClick={onOpenPalette}
          className={`inline-flex items-center gap-2 px-3.5 py-2 text-xs sm:text-sm font-medium whitespace-nowrap shrink-0 min-h-[40px] border ${theme.borderHairline} ${theme.surfaceBg} ${theme.textPrimary} ${theme.radiusControl} transition-colors duration-150 ${
            theme.isDark ? 'hover:bg-[#1D2430]' : 'hover:bg-black/[0.03]'
          } ${theme.accentRing} focus-visible:outline-none`}
        >
          <Palette className="w-4 h-4 shrink-0" aria-hidden="true" />
          <span>Paleta 60-30-10</span>
        </button>
      </div>
    </div>
  );
}
