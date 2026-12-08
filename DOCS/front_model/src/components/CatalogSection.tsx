import { useMemo, useState } from 'react';
import { Check, Plus, Search, X } from 'lucide-react';
import { formatPrice } from '../data/stores';
import { Product, StoreModel } from '../types/store';
import { ProductVisual } from './ProductVisual';

interface CatalogSectionProps {
  store: StoreModel;
  selectedCategory?: string;
  selectedLevel?: string;
  onCategoryChange?: (category: string) => void;
  onResetFilters?: () => void;
  onSelectProduct: (product: Product) => void;
  onQuickAdd: (product: Product) => void;
}

export function CatalogSection({
  store,
  selectedCategory,
  selectedLevel = 'Todos',
  onCategoryChange,
  onResetFilters,
  onSelectProduct,
  onQuickAdd,
}: CatalogSectionProps) {
  const [internalCategory, setInternalCategory] = useState('Todos');
  const [searchQuery, setSearchQuery] = useState('');
  const [addedId, setAddedId] = useState<string | null>(null);
  const { theme } = store;

  const activeCategory = selectedCategory ?? internalCategory;
  const setActiveCategory = (next: string) => {
    if (onCategoryChange) {
      onCategoryChange(next);
    } else {
      setInternalCategory(next);
    }
  };

  const effectiveCategory = store.categories.includes(activeCategory)
    ? activeCategory
    : 'Todos';

  const filteredProducts = useMemo(() => {
    const query = searchQuery.trim().toLowerCase();
    return store.products.filter((item) => {
      const matchesCategory =
        effectiveCategory === 'Todos' || item.category === effectiveCategory;
      const matchesLevel =
        !selectedLevel ||
        selectedLevel === 'Todos' ||
        item.level === selectedLevel;
      const matchesSearch =
        !query ||
        item.name.toLowerCase().includes(query) ||
        item.category.toLowerCase().includes(query) ||
        item.shortSpec.toLowerCase().includes(query);
      return matchesCategory && matchesLevel && matchesSearch;
    });
  }, [store.products, effectiveCategory, selectedLevel, searchQuery]);

  const handleQuickAdd = (product: Product) => {
    onQuickAdd(product);
    setAddedId(product.id);
    window.setTimeout(() => {
      setAddedId((current) => (current === product.id ? null : current));
    }, 1100);
  };

  return (
    <section
      id="catalogo"
      className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24"
    >
      <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
        <div className="space-y-1.5">
          <h2
            className={`${theme.displayFont} text-2xl sm:text-3xl font-semibold tracking-tight text-balance ${theme.textPrimary}`}
          >
            {store.catalogTitle}
          </h2>
          <p className={`text-sm sm:text-base ${theme.textSecondary} max-w-xl`}>
            {store.catalogSubtitle}
          </p>
        </div>

        <div className="relative w-full lg:w-80">
          <Search
            className={`w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 ${theme.textMuted} pointer-events-none`}
            aria-hidden="true"
          />
          <input
            type="search"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder={store.searchPlaceholder}
            aria-label={store.searchPlaceholder}
            className={`w-full pl-10 pr-9 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none transition-colors`}
          />
          {searchQuery && (
            <button
              type="button"
              onClick={() => setSearchQuery('')}
              aria-label="Limpiar búsqueda"
              className={`absolute right-2.5 top-1/2 -translate-y-1/2 p-1 ${theme.textMuted} hover:opacity-100`}
            >
              <X className="w-4 h-4" />
            </button>
          )}
        </div>
      </div>

      <div className="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div
          className={`inline-flex flex-wrap items-center gap-1 p-1 ${theme.tabContainerBg} ${theme.radiusControl}`}
          role="tablist"
          aria-label="Filtrar catálogo por categoría"
        >
          {store.categories.map((category) => {
            const isActive = effectiveCategory === category;
            return (
              <button
                key={category}
                type="button"
                role="tab"
                aria-selected={isActive}
                onClick={() => setActiveCategory(category)}
                className={`px-3.5 py-2 min-h-[40px] text-xs sm:text-sm font-medium whitespace-nowrap shrink-0 transition-colors duration-150 ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none ${
                  isActive
                    ? `${theme.tabActiveBg} ${theme.tabActiveText}`
                    : theme.tabInactiveText
                }`}
              >
                {category}
              </button>
            );
          })}
        </div>

        <p className={`text-xs sm:text-sm font-mono-tabular ${theme.textMuted}`}>
          {filteredProducts.length}{' '}
          {store.isHospitality
            ? filteredProducts.length === 1
              ? 'alojamiento disponible'
              : 'alojamientos disponibles'
            : store.isAcademy
            ? filteredProducts.length === 1
              ? 'curso disponible'
              : 'cursos disponibles'
            : filteredProducts.length === 1
            ? 'artículo disponible'
            : 'artículos disponibles'}
        </p>
      </div>

      {filteredProducts.length === 0 ? (
        <div
          className={`p-12 text-center border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} space-y-4`}
        >
          <p className={`text-base font-medium ${theme.textPrimary}`}>
            {searchQuery
              ? `No encontramos resultados para "${searchQuery}".`
              : 'No hay programas con esta combinación de filtros.'}
          </p>
          <button
            type="button"
            onClick={() => {
              setSearchQuery('');
              setActiveCategory('Todos');
              onResetFilters?.();
            }}
            className={`px-4 py-2.5 min-h-[42px] text-sm font-medium ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl}`}
          >
            Mostrar todo el catálogo
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
          {filteredProducts.map((product) => {
            const isAdded = addedId === product.id;
            return (
              <article
                key={product.id}
                className={`group flex flex-col border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} overflow-hidden transition-all duration-200 hover:-translate-y-0.5 ${theme.cardHoverShadow}`}
              >
                <button
                  type="button"
                  onClick={() => onSelectProduct(product)}
                  className={`aspect-[4/3] w-full overflow-hidden text-left ${theme.surfaceElevated} ${theme.accentRing} focus-visible:outline-none`}
                  aria-label={`Abrir ficha de ${product.name}`}
                >
                  <ProductVisual
                    image={product.image}
                    imagePosition={product.imagePosition}
                    artwork={product.artwork}
                    storeId={store.id}
                    alt={product.name}
                  />
                </button>

                <div className="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-5">
                  <div className="space-y-2">
                    <div className={`flex items-center justify-between gap-2 text-xs ${theme.textMuted}`}>
                      <span>
                        {product.category} · {product.availability}
                      </span>
                      <span className="font-mono-tabular">{product.sku}</span>
                    </div>

                    <button
                      type="button"
                      onClick={() => onSelectProduct(product)}
                      className={`text-left text-base sm:text-lg font-semibold leading-snug ${theme.textPrimary} hover:underline underline-offset-4 ${theme.accentRing} focus-visible:outline-none rounded`}
                    >
                      {product.name}
                    </button>

                    <p className={`text-sm leading-relaxed ${theme.textSecondary}`}>
                      {product.shortSpec}
                    </p>
                  </div>

                  <div className={`pt-4 border-t ${theme.borderHairline} flex items-center justify-between gap-3`}>
                    <div>
                      <p className={`text-lg font-semibold font-mono-tabular ${theme.textPrimary}`}>
                        {formatPrice(product.price, store.currencySymbol)}
                        {store.isHospitality && (
                          <span className={`text-xs font-normal ml-1 ${theme.textMuted}`}>
                            / noche
                          </span>
                        )}
                      </p>
                      <p className={`text-xs ${theme.textMuted}`}>
                        {store.isAcademy && product.unitLabel
                          ? product.unitLabel
                          : `${product.variants.length} ${
                              store.isHospitality ? 'planes de estancia' : 'opciones disponibles'
                            }`}
                      </p>
                    </div>

                    <div className="flex items-center gap-2">
                      <button
                        type="button"
                        onClick={() => onSelectProduct(product)}
                        className={`px-3 py-2 min-h-[40px] text-xs font-medium whitespace-nowrap shrink-0 border ${theme.borderHairline} ${theme.textSecondary} ${theme.radiusControl} transition-colors duration-150 ${
                          theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
                        } ${theme.accentRing} focus-visible:outline-none`}
                      >
                        {store.isAcademy ? 'Temario' : 'Detalles'}
                      </button>

                      <button
                        type="button"
                        onClick={() => handleQuickAdd(product)}
                        className={`inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] text-xs font-medium whitespace-nowrap shrink-0 ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none`}
                      >
                        {isAdded ? (
                          <>
                            <Check className="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Listo</span>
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
                </div>
              </article>
            );
          })}
        </div>
      )}
    </section>
  );
}
