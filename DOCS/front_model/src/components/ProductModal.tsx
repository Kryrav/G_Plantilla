import { useEffect, useState } from 'react';
import { Minus, Plus, X } from 'lucide-react';
import { formatPrice } from '../data/stores';
import { Product, ProductVariant, StoreModel } from '../types/store';
import { ProductVisual } from './ProductVisual';

interface ProductModalProps {
  store: StoreModel;
  product: Product | null;
  defaultQuantity?: number;
  onClose: () => void;
  onAddToCart: (product: Product, variant: ProductVariant, quantity: number) => void;
}

export function ProductModal({
  store,
  product,
  defaultQuantity = 1,
  onClose,
  onAddToCart,
}: ProductModalProps) {
  const [selectedVariantId, setSelectedVariantId] = useState<string>('');
  const [quantity, setQuantity] = useState(defaultQuantity);

  useEffect(() => {
    if (product) {
      setSelectedVariantId(product.variants[0]?.id ?? '');
      setQuantity(defaultQuantity);
    }
  }, [product, defaultQuantity]);

  useEffect(() => {
    if (!product) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [product, onClose]);

  if (!product) return null;

  const { theme } = store;
  const activeVariant =
    product.variants.find((v) => v.id === selectedVariantId) ?? product.variants[0];
  const unitPrice = product.price + (activeVariant?.priceDelta ?? 0);
  const fullSku = `${product.sku}-${activeVariant?.skuSuffix ?? '01'}`;

  const handleConfirm = () => {
    if (!activeVariant) return;
    onAddToCart(product, activeVariant, quantity);
    onClose();
  };

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-black/65 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-labelledby="pdp-modal-title"
      onClick={onClose}
    >
      <div
        className={`relative w-full max-w-4xl max-h-[90vh] overflow-y-auto border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} shadow-2xl`}
        onClick={(e) => e.stopPropagation()}
      >
        <button
          type="button"
          onClick={onClose}
          aria-label="Cerrar detalle de producto"
          className={`absolute top-4 right-4 z-10 w-10 h-10 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.surfaceBg} ${theme.textPrimary} ${theme.radiusControl} transition-colors ${
            theme.isDark ? 'hover:bg-[#232B39]' : 'hover:bg-black/[0.05]'
          } ${theme.accentRing} focus-visible:outline-none`}
        >
          <X className="w-4 h-4" />
        </button>

        <div className="grid grid-cols-1 lg:grid-cols-12">
          <div
            className={`lg:col-span-6 aspect-[4/3] lg:aspect-auto lg:min-h-[460px] ${theme.surfaceElevated} border-b lg:border-b-0 lg:border-r ${theme.borderHairline}`}
          >
            <ProductVisual
              image={product.image}
              imagePosition={product.imagePosition}
              artwork={product.artwork}
              storeId={store.id}
              alt={product.name}
            />
          </div>

          <div className="lg:col-span-6 p-6 sm:p-8 flex flex-col justify-between gap-6">
            <div className="space-y-5">
              <div className="space-y-2 pr-10">
                <p className={`text-xs ${theme.textMuted}`}>
                  {product.category} · {product.availability} ·{' '}
                  <span className="font-mono-tabular">{fullSku}</span>
                </p>

                <h2
                  id="pdp-modal-title"
                  className={`${theme.displayFont} text-2xl sm:text-3xl font-semibold tracking-tight ${theme.textPrimary}`}
                >
                  {product.name}
                </h2>

                <p className={`text-2xl font-semibold font-mono-tabular ${theme.textPrimary}`}>
                  {formatPrice(unitPrice, store.currencySymbol)}
                  {product.unitLabel && (
                    <span className={`text-xs font-normal ml-2 ${theme.textMuted}`}>
                      / {product.unitLabel}
                    </span>
                  )}
                </p>
              </div>

              <p className={`text-sm leading-relaxed ${theme.textSecondary}`}>
                {product.description}
              </p>

              <div className="space-y-2.5">
                <p className={`text-xs font-medium ${theme.textMuted}`}>
                  {store.isHospitality
                    ? 'Plan de estancia'
                    : store.isAcademy
                    ? 'Plan de inscripción'
                    : 'Configuración / Presentación'}
                </p>
                <div className="flex flex-wrap gap-2">
                  {product.variants.map((variant) => {
                    const isSelected = variant.id === activeVariant?.id;
                    return (
                      <button
                        key={variant.id}
                        type="button"
                        onClick={() => setSelectedVariantId(variant.id)}
                        className={`px-3.5 py-2.5 min-h-[42px] text-xs sm:text-sm font-medium border transition-colors ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none ${
                          isSelected
                            ? `${theme.accentBg} ${theme.accentText} border-transparent`
                            : `${theme.borderHairline} ${theme.textPrimary} ${
                                theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
                              }`
                        }`}
                      >
                        {variant.label}
                      </button>
                    );
                  })}
                </div>
              </div>

              <dl className={`pt-4 border-t ${theme.borderHairline} space-y-2.5`}>
                {product.specs.map((spec) => (
                  <div
                    key={spec.label}
                    className="flex items-baseline justify-between gap-4 text-xs sm:text-sm"
                  >
                    <dt className={`${theme.textMuted} shrink-0`}>{spec.label}</dt>
                    <dd className={`${theme.textPrimary} text-right font-medium`}>
                      {spec.value}
                    </dd>
                  </div>
                ))}
              </dl>
            </div>

            <div className={`pt-5 border-t ${theme.borderHairline} flex items-center gap-3`}>
              <div
                className={`inline-flex items-center border ${theme.borderHairline} ${theme.radiusControl}`}
              >
                <button
                  type="button"
                  onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                  aria-label={
                    store.isHospitality
                      ? 'Disminuir noches'
                      : store.isAcademy
                      ? 'Disminuir licencias'
                      : 'Disminuir cantidad'
                  }
                  className={`w-10 h-11 inline-flex items-center justify-center ${theme.textPrimary} ${theme.accentRing} focus-visible:outline-none`}
                >
                  <Minus className="w-4 h-4" />
                </button>
                <span
                  className={`px-2 min-w-[44px] text-center text-sm font-mono-tabular font-medium ${theme.textPrimary}`}
                >
                  {quantity}
                  {store.isHospitality ? ' n' : store.isAcademy ? ' lic' : ''}
                </span>
                <button
                  type="button"
                  onClick={() => setQuantity((q) => Math.min(20, q + 1))}
                  aria-label={
                    store.isHospitality
                      ? 'Aumentar noches'
                      : store.isAcademy
                      ? 'Aumentar licencias'
                      : 'Aumentar cantidad'
                  }
                  className={`w-10 h-11 inline-flex items-center justify-center ${theme.textPrimary} ${theme.accentRing} focus-visible:outline-none`}
                >
                  <Plus className="w-4 h-4" />
                </button>
              </div>

              <button
                type="button"
                onClick={handleConfirm}
                className={`flex-1 px-5 py-3 min-h-[44px] text-sm font-medium whitespace-nowrap ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none`}
              >
                {store.actionLabel ?? 'Agregar'} · {formatPrice(unitPrice * quantity, store.currencySymbol)}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
