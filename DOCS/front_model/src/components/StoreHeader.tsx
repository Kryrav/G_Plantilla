import { CalendarCheck, GraduationCap, ShoppingBag } from 'lucide-react';
import { StoreModel } from '../types/store';

interface StoreHeaderProps {
  store: StoreModel;
  cartCount: number;
  onOpenCart: () => void;
}

export function StoreHeader({ store, cartCount, onOpenCart }: StoreHeaderProps) {
  const { theme } = store;
  const catalogLabel = store.navCatalogLabel ?? 'Catálogo';
  const cartLabel = store.cartLabel ?? 'Carrito';

  return (
    <header
      className={`sticky top-0 z-30 border-b ${theme.borderHairline} ${theme.pageBg}/95 backdrop-blur-md transition-colors duration-200`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-8">
        <a
          href="#inicio"
          className={`${theme.displayFont} text-xl font-semibold tracking-tight ${theme.textPrimary} whitespace-nowrap shrink-0 ${theme.accentRing} focus-visible:outline-none rounded`}
        >
          {store.brandName}
        </a>

        <nav
          className="hidden md:flex items-center gap-7 text-sm font-medium"
          aria-label="Navegación principal"
        >
          <a
            href="#inicio"
            className={`${theme.textSecondary} hover:underline underline-offset-4 whitespace-nowrap shrink-0 transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none rounded`}
          >
            Inicio
          </a>
          <a
            href="#destacados"
            className={`${theme.textSecondary} hover:underline underline-offset-4 whitespace-nowrap shrink-0 transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none rounded`}
          >
            Destacados
          </a>
          <a
            href="#catalogo"
            className={`${theme.textSecondary} hover:underline underline-offset-4 whitespace-nowrap shrink-0 transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none rounded`}
          >
            {catalogLabel}
          </a>
          <a
            href="#respaldo"
            className={`${theme.textSecondary} hover:underline underline-offset-4 whitespace-nowrap shrink-0 transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none rounded`}
          >
            Respaldo
          </a>
        </nav>

        <div className="flex items-center shrink-0">
          <button
            type="button"
            onClick={onOpenCart}
            className={`inline-flex items-center gap-2 px-4 py-2.5 min-h-[42px] text-sm font-medium whitespace-nowrap shrink-0 ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none`}
            aria-label={`Abrir ${cartLabel.toLowerCase()} con ${cartCount} elementos`}
          >
            {store.isHospitality ? (
              <CalendarCheck className="w-4 h-4 shrink-0" aria-hidden="true" />
            ) : store.isAcademy ? (
              <GraduationCap className="w-4 h-4 shrink-0" aria-hidden="true" />
            ) : (
              <ShoppingBag className="w-4 h-4 shrink-0" aria-hidden="true" />
            )}
            <span>{cartLabel}</span>
            <span className="font-mono-tabular">({cartCount})</span>
          </button>
        </div>
      </div>
    </header>
  );
}
