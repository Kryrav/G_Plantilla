import { useRef, useState } from 'react';
import { ArrowLeft, ArrowRight, Check, Plus } from 'lucide-react';
import { formatPrice } from '../data/stores';
import { Product, StoreModel } from '../types/store';
import { ProductVisual } from './ProductVisual';

interface FeaturedCarouselProps {
  store: StoreModel;
  onSelectProduct: (product: Product) => void;
  onQuickAdd: (product: Product) => void;
}

export function FeaturedCarousel({
  store,
  onSelectProduct,
  onQuickAdd,
}: FeaturedCarouselProps) {
  const scrollRef = useRef<HTMLDivElement>(null);
  const [addedId, setAddedId] = useState<string | null>(null);
  const { theme } = store;

  const scrollByCard = (direction: 'left' | 'right') => {
    const container = scrollRef.current;
    if (!container) return;
    const distance = Math.max(container.clientWidth * 0.72, 320);
    container.scrollBy({
      left: direction === 'left' ? -distance : distance,
      behavior: 'smooth',
    });
  };

  const handleQuickAddClick = (product: Product) => {
    onQuickAdd(product);
    setAddedId(product.id);
    window.setTimeout(() => {
      setAddedId((current) => (current === product.id ? null : current));
    }, 1100);
  };

  return (
    <section
      id="destacados"
      className={`border-t ${theme.borderHairline} ${theme.surfaceMuted} py-14 lg:py-20 transition-colors duration-200`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
          <div className="space-y-1.5">
            <p className={`text-xs font-medium ${theme.accentTextOnSurface}`}>
              Carrusel destacado · {store.sectorLabel}
            </p>
            <h2
              className={`${theme.displayFont} text-2xl sm:text-3xl font-semibold tracking-tight text-balance ${theme.textPrimary}`}
            >
              {store.featuredTitle}
            </h2>
            <p className={`text-sm sm:text-base ${theme.textSecondary} max-w-2xl`}>
              {store.featuredSubtitle}
            </p>
          </div>

          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={() => scrollByCard('left')}
              aria-label="Desplazar carrusel a la izquierda"
              className={`w-11 h-11 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.surfaceBg} ${theme.textPrimary} ${theme.radiusControl} transition-colors duration-150 ${
                theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
              } ${theme.accentRing} focus-visible:outline-none`}
            >
              <ArrowLeft className="w-4 h-4" />
            </button>
            <button
              type="button"
              onClick={() => scrollByCard('right')}
              aria-label="Desplazar carrusel a la derecha"
              className={`w-11 h-11 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.surfaceBg} ${theme.textPrimary} ${theme.radiusControl} transition-colors duration-150 ${
                theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
              } ${theme.accentRing} focus-visible:outline-none`}
            >
              <ArrowRight className="w-4 h-4" />
            </button>
          </div>
        </div>

        <div
          ref={scrollRef}
          className="flex gap-6 overflow-x-auto no-scrollbar snap-x snap-mandatory pb-2"
        >
          {store.products.map((product) => {
            const isAdded = addedId === product.id;
            return (
              <article
                key={product.id}
                className={`group snap-start shrink-0 w-[84vw] sm:w-[330px] lg:w-[348px] flex flex-col border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} overflow-hidden transition-all duration-200 hover:-translate-y-0.5 ${theme.cardHoverShadow}`}
              >
                <button
                  type="button"
                  onClick={() => onSelectProduct(product)}
                  className={`aspect-[4/3] w-full overflow-hidden text-left ${theme.surfaceElevated} ${theme.accentRing} focus-visible:outline-none`}
                  aria-label={`Ver detalles de ${product.name}`}
                >
                  <ProductVisual
                    image={product.image}
                    imagePosition={product.imagePosition}
                    artwork={product.artwork}
                    storeId={store.id}
                    alt={product.name}
                  />
                </button>

                <div className="p-5 flex-1 flex flex-col justify-between gap-4">
                  <div className="space-y-1.5">
                    <div className={`flex items-center gap-2 text-xs ${theme.textMuted}`}>
                      <span>{product.category}</span>
                      <span aria-hidden="true">·</span>
                      <span>{product.availability}</span>
                    </div>

                    <button
                      type="button"
                      onClick={() => onSelectProduct(product)}
                      className={`text-left text-base font-semibold leading-snug ${theme.textPrimary} hover:underline underline-offset-4 ${theme.accentRing} focus-visible:outline-none rounded`}
                    >
                      {product.name}
                    </button>

                    <p className={`text-sm leading-relaxed ${theme.textSecondary} line-clamp-2`}>
                      {product.shortSpec}
                    </p>
                  </div>

                  <div className={`pt-3 border-t ${theme.borderHairline} flex items-center justify-between gap-3`}>
                    <div>
                      <p className={`text-base font-semibold font-mono-tabular ${theme.textPrimary}`}>
                        {formatPrice(product.price, store.currencySymbol)}
                      </p>
                      {product.unitLabel && (
                        <p className={`text-xs ${theme.textMuted}`}>{product.unitLabel}</p>
                      )}
                    </div>

                    <button
                      type="button"
                      onClick={() => handleQuickAddClick(product)}
                      className={`inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] text-xs font-medium whitespace-nowrap shrink-0 ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none ${
                        isAdded
                          ? `${theme.accentBg} ${theme.accentText}`
                          : `border ${theme.borderHairline} ${theme.textPrimary} ${
                              theme.isDark ? 'hover:bg-[#1F2735]' : 'hover:bg-black/[0.04]'
                            }`
                      }`}
                    >
                      {isAdded ? (
                        <>
                          <Check className="w-3.5 h-3.5" aria-hidden="true" />
                          <span>
                            {store.isHospitality
                              ? 'Añadida'
                              : store.isAcademy
                              ? 'Inscrito'
                              : 'Agregado'}
                          </span>
                        </>
                      ) : (
                        <>
                          <Plus className="w-3.5 h-3.5" aria-hidden="true" />
                          <span>{store.actionLabel ?? 'Agregar'}</span>
                        </>
                      )}
                    </button>
                  </div>
                </div>
              </article>
            );
          })}
        </div>
      </div>
    </section>
  );
}
