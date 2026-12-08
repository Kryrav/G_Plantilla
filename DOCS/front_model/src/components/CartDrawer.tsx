import { FormEvent, useEffect, useState } from 'react';
import { CheckCircle2, Minus, Plus, ShoppingBag, Trash2, X } from 'lucide-react';
import { formatPrice } from '../data/stores';
import { CartItem, OrderReceipt, StoreModel } from '../types/store';

interface CartDrawerProps {
  isOpen: boolean;
  store: StoreModel;
  items: CartItem[];
  checkInDate?: string;
  guests?: number;
  onClose: () => void;
  onUpdateQuantity: (productId: string, variantId: string, delta: number) => void;
  onRemoveItem: (productId: string, variantId: string) => void;
  onClearStoreCart: () => void;
}

export function CartDrawer({
  isOpen,
  store,
  items,
  checkInDate,
  guests,
  onClose,
  onUpdateQuantity,
  onRemoveItem,
  onClearStoreCart,
}: CartDrawerProps) {
  const [step, setStep] = useState<'cart' | 'checkout' | 'receipt'>('cart');
  const [customerName, setCustomerName] = useState('');
  const [phone, setPhone] = useState('');
  const [address, setAddress] = useState('');
  const [paymentMethod, setPaymentMethod] = useState<'Tarjeta' | 'Contra entrega'>('Tarjeta');
  const [receipt, setReceipt] = useState<OrderReceipt | null>(null);

  useEffect(() => {
    if (!isOpen) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [isOpen, onClose]);

  useEffect(() => {
    setStep('cart');
    setReceipt(null);
  }, [store.id]);

  if (!isOpen) return null;

  const { theme } = store;

  const subtotal = items.reduce(
    (sum, item) => sum + (item.product.price + item.variant.priceDelta) * item.quantity,
    0
  );
  const qualifiesFreeShipping = subtotal >= store.freeShippingThreshold;
  const shipping = items.length === 0 || qualifiesFreeShipping ? 0 : store.shippingCost;
  const total = subtotal + shipping;
  const remainingForFreeShipping = Math.max(0, store.freeShippingThreshold - subtotal);
  const progressPercent = Math.min(100, Math.round((subtotal / store.freeShippingThreshold) * 100));

  const handleCheckoutSubmit = (e: FormEvent) => {
    e.preventDefault();
    const prefix =
      store.id === 'computadoras'
        ? 'KS'
        : store.id === 'abarrotes'
        ? 'MB'
        : store.id === 'hotel'
        ? 'CA'
        : store.id === 'academia'
        ? 'NA'
        : 'FT';
    const orderNum = `${prefix}-${Math.floor(1000 + Math.random() * 9000)}`;
    const deliveryEstimate =
      store.id === 'abarrotes'
        ? 'Hoy en ventana de 90 minutos'
        : store.id === 'computadoras'
        ? 'Envío asegurado en 24–48 horas'
        : store.id === 'hotel'
        ? `Check-in ${checkInDate || 'programado'} · 15:00 h (${guests ?? 2} huéspedes)`
        : store.id === 'academia'
        ? 'Acceso inmediato al campus y laboratorios Linux'
        : 'Despacho de taller en 24 horas';

    setReceipt({
      orderNumber: orderNum,
      storeName: store.brandName,
      customerName: customerName.trim() || 'Cliente',
      address: address.trim(),
      paymentMethod,
      subtotal,
      shipping,
      total,
      itemCount: items.reduce((acc, item) => acc + item.quantity, 0),
      estimatedDelivery: deliveryEstimate,
    });
    onClearStoreCart();
    setStep('receipt');
  };

  const handleCloseDrawer = () => {
    if (step === 'receipt') {
      setStep('cart');
      setReceipt(null);
      setCustomerName('');
      setPhone('');
      setAddress('');
    }
    onClose();
  };

  return (
    <div
      className="fixed inset-0 z-50 flex justify-end bg-black/60 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-label={`Carrito de ${store.brandName}`}
      onClick={handleCloseDrawer}
    >
      <aside
        className={`w-full max-w-md h-full flex flex-col border-l ${theme.borderHairline} ${theme.surfaceBg} shadow-2xl`}
        onClick={(e) => e.stopPropagation()}
      >
        <div
          className={`px-6 py-5 border-b ${theme.borderHairline} flex items-center justify-between gap-4`}
        >
          <div>
            <h2 className={`${theme.displayFont} text-lg font-semibold ${theme.textPrimary}`}>
              {step === 'cart'
                ? `${store.cartLabel ?? 'Carrito'} · ${store.brandName}`
                : step === 'checkout'
                ? store.isHospitality
                  ? 'Confirmar estancia'
                  : store.isAcademy
                  ? 'Activar inscripción'
                  : 'Confirmar pedido'
                : store.isHospitality
                ? 'Reserva confirmada'
                : store.isAcademy
                ? 'Matrícula activada'
                : 'Pedido confirmado'}
            </h2>
            <p className={`text-xs ${theme.textMuted}`}>
              {step === 'receipt' && receipt
                ? `${
                    store.isHospitality
                      ? 'Reserva'
                      : store.isAcademy
                      ? 'Matrícula'
                      : 'Orden'
                  } #${receipt.orderNumber}`
                : `${items.reduce((sum, i) => sum + i.quantity, 0)} ${
                    store.isHospitality
                      ? 'noches seleccionadas'
                      : store.isAcademy
                      ? 'licencias seleccionadas'
                      : 'artículos seleccionados'
                  }`}
            </p>
          </div>

          <button
            type="button"
            onClick={handleCloseDrawer}
            aria-label={
              store.isHospitality
                ? 'Cerrar reservas'
                : store.isAcademy
                ? 'Cerrar inscripciones'
                : 'Cerrar carrito'
            }
            className={`w-10 h-10 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.textPrimary} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {step === 'cart' && (
          <>
            {items.length > 0 && (
              <div className={`px-6 py-3.5 border-b ${theme.borderHairline} ${theme.surfaceMuted} space-y-2`}>
                <div className={`flex items-center justify-between text-xs ${theme.textSecondary}`}>
                  <span>
                    {store.isHospitality
                      ? qualifiesFreeShipping
                        ? 'Tarifa de limpieza y late check-out incluidos sin costo'
                        : `Desde ${formatPrice(store.freeShippingThreshold, store.currencySymbol)} incluimos limpieza sin cargo`
                      : store.isAcademy
                      ? qualifiesFreeShipping
                        ? 'Entornos Cloud y laboratorios Linux desbloqueados sin costo'
                        : `Desde ${formatPrice(store.freeShippingThreshold, store.currencySymbol)} incluimos laboratorios cloud gratis`
                      : qualifiesFreeShipping
                      ? 'Envío sin costo desbloqueado'
                      : `Agrega ${formatPrice(remainingForFreeShipping, store.currencySymbol)} para envío gratis`}
                  </span>
                  <span className="font-mono-tabular">{progressPercent}%</span>
                </div>
                <div
                  className={`h-1.5 w-full overflow-hidden rounded-full ${
                    theme.isDark ? 'bg-[#252E3C]' : 'bg-black/10'
                  }`}
                >
                  <div
                    className={`h-full ${theme.accentBg} transition-all duration-300`}
                    style={{ width: `${progressPercent}%` }}
                  />
                </div>
              </div>
            )}

            <div className="flex-1 overflow-y-auto px-6 py-5 space-y-4">
              {items.length === 0 ? (
                <div className="h-full flex flex-col items-center justify-center text-center py-12 space-y-3">
                  <ShoppingBag className={`w-8 h-8 ${theme.textMuted}`} aria-hidden="true" />
                  <p className={`text-base font-medium ${theme.textPrimary}`}>
                    {store.isHospitality
                      ? 'Aún no has seleccionado estancias'
                      : store.isAcademy
                      ? 'Aún no has elegido cursos'
                      : 'Tu carrito está vacío'}
                  </p>
                  <p className={`text-sm ${theme.textMuted} max-w-xs`}>
                    {store.isHospitality
                      ? `Explora las residencias y suites de ${store.brandName} para armar tu estancia.`
                      : store.isAcademy
                      ? `Explora las rutas de programación y sistemas de ${store.brandName} para inscribirte.`
                      : `Explora el carrusel o el catálogo de ${store.brandName} para agregar productos.`}
                  </p>
                  <button
                    type="button"
                    onClick={onClose}
                    className={`mt-2 px-4 py-2.5 min-h-[42px] text-sm font-medium ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl}`}
                  >
                    {store.isHospitality
                      ? 'Explorar estancias'
                      : store.isAcademy
                      ? 'Explorar cursos'
                      : 'Ver catálogo'}
                  </button>
                </div>
              ) : (
                items.map((item) => {
                  const unitPrice = item.product.price + item.variant.priceDelta;
                  return (
                    <div
                      key={`${item.product.id}-${item.variant.id}`}
                      className={`pb-4 border-b ${theme.borderHairline} flex items-start justify-between gap-4`}
                    >
                      <div className="space-y-1 min-w-0">
                        <p className={`text-sm font-semibold ${theme.textPrimary} truncate`}>
                          {item.product.name}
                        </p>
                        <p className={`text-xs ${theme.textMuted}`}>{item.variant.label}</p>
                        <p className={`text-sm font-mono-tabular font-medium ${theme.textPrimary}`}>
                          {formatPrice(unitPrice * item.quantity, store.currencySymbol)}
                        </p>
                      </div>

                      <div className="flex items-center gap-2 shrink-0">
                        <div
                          className={`inline-flex items-center border ${theme.borderHairline} ${theme.radiusControl}`}
                        >
                          <button
                            type="button"
                            onClick={() =>
                              onUpdateQuantity(item.product.id, item.variant.id, -1)
                            }
                            aria-label={`Reducir cantidad de ${item.product.name}`}
                            className={`w-8 h-8 inline-flex items-center justify-center ${theme.textPrimary}`}
                          >
                            <Minus className="w-3.5 h-3.5" />
                          </button>
                          <span
                            className={`w-7 text-center text-xs font-mono-tabular ${theme.textPrimary}`}
                          >
                            {item.quantity}
                          </span>
                          <button
                            type="button"
                            onClick={() =>
                              onUpdateQuantity(item.product.id, item.variant.id, 1)
                            }
                            aria-label={`Aumentar cantidad de ${item.product.name}`}
                            className={`w-8 h-8 inline-flex items-center justify-center ${theme.textPrimary}`}
                          >
                            <Plus className="w-3.5 h-3.5" />
                          </button>
                        </div>

                        <button
                          type="button"
                          onClick={() => onRemoveItem(item.product.id, item.variant.id)}
                          aria-label={`Quitar ${item.product.name}`}
                          className={`w-8 h-8 inline-flex items-center justify-center ${theme.textMuted} hover:opacity-100`}
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    </div>
                  );
                })
              )}
            </div>

            {items.length > 0 && (
              <div className={`px-6 py-5 border-t ${theme.borderHairline} space-y-4`}>
                <div className="space-y-1.5 text-sm">
                  <div className={`flex justify-between ${theme.textSecondary}`}>
                    <span>Subtotal</span>
                    <span className="font-mono-tabular">
                      {formatPrice(subtotal, store.currencySymbol)}
                    </span>
                  </div>
                  <div className={`flex justify-between ${theme.textSecondary}`}>
                    <span>
                      {store.isHospitality
                        ? 'Limpieza y preparación'
                        : store.isAcademy
                        ? 'Entornos Cloud y laboratorios'
                        : 'Envío'}
                    </span>
                    <span className="font-mono-tabular">
                      {shipping === 0
                        ? store.isHospitality || store.isAcademy
                          ? 'Incluido'
                          : 'Gratis'
                        : formatPrice(shipping, store.currencySymbol)}
                    </span>
                  </div>
                  <div
                    className={`flex justify-between pt-2 border-t ${theme.borderHairline} text-base font-semibold ${theme.textPrimary}`}
                  >
                    <span>Total</span>
                    <span className="font-mono-tabular">
                      {formatPrice(total, store.currencySymbol)}
                    </span>
                  </div>
                </div>

                <button
                  type="button"
                  onClick={() => setStep('checkout')}
                  className={`w-full py-3 min-h-[44px] text-sm font-medium ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors`}
                >
                  {store.isHospitality
                    ? 'Continuar con tus datos'
                    : store.isAcademy
                    ? 'Continuar a matrícula'
                    : 'Continuar al envío'}
                </button>
              </div>
            )}
          </>
        )}

        {step === 'checkout' && (
          <form onSubmit={handleCheckoutSubmit} className="flex-1 flex flex-col justify-between">
            <div className="p-6 space-y-4 overflow-y-auto">
              <div className="space-y-1.5">
                <label
                  htmlFor="checkout-name"
                  className={`block text-xs font-medium ${theme.textSecondary}`}
                >
                  Nombre completo
                </label>
                <input
                  id="checkout-name"
                  type="text"
                  required
                  value={customerName}
                  onChange={(e) => setCustomerName(e.target.value)}
                  placeholder="Ej. Andrea Morales"
                  className={`w-full px-3.5 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
                />
              </div>

              <div className="space-y-1.5">
                <label
                  htmlFor="checkout-phone"
                  className={`block text-xs font-medium ${theme.textSecondary}`}
                >
                  Teléfono de contacto
                </label>
                <input
                  id="checkout-phone"
                  type="tel"
                  required
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="Ej. 55 1234 5678"
                  className={`w-full px-3.5 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
                />
              </div>

              <div className="space-y-1.5">
                <label
                  htmlFor="checkout-address"
                  className={`block text-xs font-medium ${theme.textSecondary}`}
                >
                  {store.isHospitality
                    ? 'Correo electrónico o notas de llegada'
                    : store.isAcademy
                    ? 'Correo electrónico para activar tu campus'
                    : 'Dirección de entrega y código postal'}
                </label>
                <input
                  id="checkout-address"
                  type="text"
                  required
                  value={address}
                  onChange={(e) => setAddress(e.target.value)}
                  placeholder={
                    store.isHospitality
                      ? 'Ej. andrea@correo.com · Llegada 16:00 h'
                      : store.isAcademy
                      ? 'Ej. dev@dominio.com (recibirás tu acceso)'
                      : 'Calle, número, colonia y CP'
                  }
                  className={`w-full px-3.5 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
                />
              </div>

              <div className="space-y-2 pt-2">
                <p className={`text-xs font-medium ${theme.textSecondary}`}>Método de pago</p>
                <div className="grid grid-cols-2 gap-2.5">
                  {(['Tarjeta', 'Contra entrega'] as const).map((method) => {
                    const selected = paymentMethod === method;
                    const label =
                      store.isHospitality && method === 'Contra entrega'
                        ? 'Pago al check-in'
                        : store.isAcademy && method === 'Contra entrega'
                        ? 'Transferencia'
                        : method;
                    return (
                      <button
                        key={method}
                        type="button"
                        onClick={() => setPaymentMethod(method)}
                        className={`py-2.5 px-3 min-h-[44px] text-xs sm:text-sm font-medium border transition-colors ${theme.radiusControl} ${
                          selected
                            ? `${theme.accentBg} ${theme.accentText} border-transparent`
                            : `${theme.borderHairline} ${theme.textPrimary}`
                        }`}
                      >
                        {label}
                      </button>
                    );
                  })}
                </div>
              </div>
            </div>

            <div className={`px-6 py-5 border-t ${theme.borderHairline} space-y-3`}>
              <div className={`flex justify-between text-sm font-semibold ${theme.textPrimary}`}>
                <span>Total a pagar</span>
                <span className="font-mono-tabular">
                  {formatPrice(total, store.currencySymbol)}
                </span>
              </div>

              <div className="flex gap-2.5">
                <button
                  type="button"
                  onClick={() => setStep('cart')}
                  className={`px-4 py-3 min-h-[44px] text-sm font-medium border ${theme.borderHairline} ${theme.textPrimary} ${theme.radiusControl}`}
                >
                  Volver
                </button>
                <button
                  type="submit"
                  className={`flex-1 py-3 min-h-[44px] text-sm font-medium ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl}`}
                >
                  {store.isHospitality
                    ? 'Confirmar reserva'
                    : store.isAcademy
                    ? 'Confirmar inscripción'
                    : 'Confirmar compra'}
                </button>
              </div>
            </div>
          </form>
        )}

        {step === 'receipt' && receipt && (
          <div className="flex-1 p-6 flex flex-col justify-between">
            <div className="space-y-5 pt-4">
              <div className="space-y-2">
                <CheckCircle2 className={`w-9 h-9 ${theme.accentTextOnSurface}`} aria-hidden="true" />
                <h3 className={`${theme.displayFont} text-2xl font-semibold ${theme.textPrimary}`}>
                  {store.isHospitality
                    ? `Reserva #${receipt.orderNumber} confirmada`
                    : store.isAcademy
                    ? `Matrícula #${receipt.orderNumber} activada`
                    : `Pedido #${receipt.orderNumber} confirmado`}
                </h3>
                <p className={`text-sm ${theme.textSecondary}`}>
                  Gracias, {receipt.customerName}.{' '}
                  {store.isHospitality
                    ? `Tu código de acceso digital está listo en ${receipt.storeName}.`
                    : store.isAcademy
                    ? `Ya tienes habilitados tus cursos y laboratorios en ${receipt.storeName}.`
                    : `Estamos preparando tu orden en ${receipt.storeName}.`}
                </p>
              </div>

              <dl
                className={`p-5 border ${theme.borderHairline} ${theme.surfaceMuted} ${theme.radiusCard} space-y-2.5 text-sm`}
              >
                <div className="flex justify-between gap-4">
                  <dt className={theme.textMuted}>
                    {store.isHospitality
                      ? 'Noches'
                      : store.isAcademy
                      ? 'Licencias'
                      : 'Artículos'}
                  </dt>
                  <dd className={`font-mono-tabular ${theme.textPrimary}`}>
                    {receipt.itemCount}
                  </dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className={theme.textMuted}>
                    {store.isHospitality
                      ? 'Estancia'
                      : store.isAcademy
                      ? 'Disponibilidad'
                      : 'Entrega estimada'}
                  </dt>
                  <dd className={`text-right ${theme.textPrimary}`}>
                    {receipt.estimatedDelivery}
                  </dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className={theme.textMuted}>
                    {store.isHospitality
                      ? 'Contacto / Notas'
                      : store.isAcademy
                      ? 'Cuenta de campus'
                      : 'Dirección'}
                  </dt>
                  <dd className={`text-right ${theme.textPrimary}`}>{receipt.address}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className={theme.textMuted}>Pago</dt>
                  <dd className={theme.textPrimary}>{receipt.paymentMethod}</dd>
                </div>
                <div
                  className={`flex justify-between gap-4 pt-2.5 border-t ${theme.borderHairline} font-semibold`}
                >
                  <dt className={theme.textPrimary}>Total</dt>
                  <dd className={`font-mono-tabular ${theme.textPrimary}`}>
                    {formatPrice(receipt.total, store.currencySymbol)}
                  </dd>
                </div>
              </dl>
            </div>

            <button
              type="button"
              onClick={handleCloseDrawer}
              className={`w-full py-3 min-h-[44px] text-sm font-medium ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl}`}
            >
              Seguir explorando
            </button>
          </div>
        )}
      </aside>
    </div>
  );
}
