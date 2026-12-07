import { useMemo, useState } from 'react';
import { STORE_MODELS } from './data/stores';
import { CartItem, Product, ProductVariant, StoreId } from './types/store';
import { StoreSwitcherBar } from './components/StoreSwitcherBar';
import { StoreHeader } from './components/StoreHeader';
import { HeroCarousel } from './components/HeroCarousel';
import { BookingStrip } from './components/BookingStrip';
import { FeaturedCarousel } from './components/FeaturedCarousel';
import { CatalogSection } from './components/CatalogSection';
import { ProofBand } from './components/ProofBand';
import { ProductModal } from './components/ProductModal';
import { CartDrawer } from './components/CartDrawer';
import { PaletteInspectorModal } from './components/PaletteInspectorModal';

export default function App() {
  const [activeStoreId, setActiveStoreId] = useState<StoreId>('hotel');
  const [selectedProduct, setSelectedProduct] = useState<Product | null>(null);
  const [isCartOpen, setIsCartOpen] = useState(false);
  const [isPaletteOpen, setIsPaletteOpen] = useState(false);
  const [cartItems, setCartItems] = useState<CartItem[]>([]);

  const [checkInDate, setCheckInDate] = useState('2026-12-18');
  const [stayNights, setStayNights] = useState(3);
  const [guests, setGuests] = useState(2);
  const [hotelDestination, setHotelDestination] = useState('Todos');

  const activeStore = STORE_MODELS[activeStoreId];
  const { theme } = activeStore;

  const activeStoreCart = useMemo(
    () => cartItems.filter((item) => item.storeId === activeStoreId),
    [cartItems, activeStoreId]
  );

  const activeCartCount = useMemo(
    () => activeStoreCart.reduce((sum, item) => sum + item.quantity, 0),
    [activeStoreCart]
  );

  const handleSelectStore = (id: StoreId) => {
    setActiveStoreId(id);
    setSelectedProduct(null);
  };

  const handleAddToCart = (
    product: Product,
    variant: ProductVariant,
    quantity = 1
  ) => {
    setCartItems((prev) => {
      const existingIndex = prev.findIndex(
        (item) =>
          item.storeId === activeStoreId &&
          item.product.id === product.id &&
          item.variant.id === variant.id
      );

      if (existingIndex >= 0) {
        return prev.map((item, idx) =>
          idx === existingIndex
            ? { ...item, quantity: item.quantity + quantity }
            : item
        );
      }

      return [
        ...prev,
        {
          storeId: activeStoreId,
          product,
          variant,
          quantity,
        },
      ];
    });
  };

  const handleQuickAdd = (product: Product) => {
    const defaultVariant = product.variants[0];
    if (!defaultVariant) return;
    handleAddToCart(
      product,
      defaultVariant,
      activeStore.isHospitality ? stayNights : 1
    );
  };

  const handleInspectProductById = (productId: string) => {
    const found = activeStore.products.find((p) => p.id === productId);
    if (found) {
      setSelectedProduct(found);
    }
  };

  const handleUpdateQuantity = (
    productId: string,
    variantId: string,
    delta: number
  ) => {
    setCartItems((prev) =>
      prev
        .map((item) => {
          if (
            item.storeId === activeStoreId &&
            item.product.id === productId &&
            item.variant.id === variantId
          ) {
            return { ...item, quantity: item.quantity + delta };
          }
          return item;
        })
        .filter((item) => item.quantity > 0)
    );
  };

  const handleRemoveItem = (productId: string, variantId: string) => {
    setCartItems((prev) =>
      prev.filter(
        (item) =>
          !(
            item.storeId === activeStoreId &&
            item.product.id === productId &&
            item.variant.id === variantId
          )
      )
    );
  };

  const handleClearStoreCart = () => {
    setCartItems((prev) => prev.filter((item) => item.storeId !== activeStoreId));
  };

  return (
    <div
      className={`min-h-screen ${theme.pageBg} ${theme.textPrimary} transition-colors duration-200`}
    >
      <StoreSwitcherBar
        activeStore={activeStore}
        onSelectStore={handleSelectStore}
        onOpenPalette={() => setIsPaletteOpen(true)}
      />

      <StoreHeader
        store={activeStore}
        cartCount={activeCartCount}
        onOpenCart={() => setIsCartOpen(true)}
      />

      <main>
        <HeroCarousel
          store={activeStore}
          onInspectProductById={handleInspectProductById}
        />

        {activeStore.isHospitality && (
          <BookingStrip
            store={activeStore}
            checkInDate={checkInDate}
            nights={stayNights}
            guests={guests}
            destination={hotelDestination}
            onChangeCheckIn={setCheckInDate}
            onChangeNights={setStayNights}
            onChangeGuests={setGuests}
            onChangeDestination={setHotelDestination}
          />
        )}

        <FeaturedCarousel
          store={activeStore}
          onSelectProduct={setSelectedProduct}
          onQuickAdd={handleQuickAdd}
        />

        <CatalogSection
          key={activeStore.id}
          store={activeStore}
          selectedCategory={activeStore.isHospitality ? hotelDestination : undefined}
          onCategoryChange={activeStore.isHospitality ? setHotelDestination : undefined}
          onSelectProduct={setSelectedProduct}
          onQuickAdd={handleQuickAdd}
        />

        <ProofBand
          store={activeStore}
          onSelectStore={handleSelectStore}
          onOpenPalette={() => setIsPaletteOpen(true)}
        />
      </main>

      <ProductModal
        store={activeStore}
        product={selectedProduct}
        defaultQuantity={activeStore.isHospitality ? stayNights : 1}
        onClose={() => setSelectedProduct(null)}
        onAddToCart={handleAddToCart}
      />

      <CartDrawer
        isOpen={isCartOpen}
        store={activeStore}
        items={activeStoreCart}
        checkInDate={checkInDate}
        guests={guests}
        onClose={() => setIsCartOpen(false)}
        onUpdateQuantity={handleUpdateQuantity}
        onRemoveItem={handleRemoveItem}
        onClearStoreCart={handleClearStoreCart}
      />

      <PaletteInspectorModal
        isOpen={isPaletteOpen}
        activeStore={activeStore}
        onClose={() => setIsPaletteOpen(false)}
        onSelectStore={handleSelectStore}
      />
    </div>
  );
}
