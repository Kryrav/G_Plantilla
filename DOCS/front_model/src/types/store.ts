export type StoreId = 'computadoras' | 'abarrotes' | 'ferreteria' | 'hotel' | 'academia';

export type ArtworkVariant =
  | 'pc-monitor'
  | 'pc-laptop'
  | 'pc-keyboard'
  | 'pc-gpu'
  | 'grocery-produce'
  | 'grocery-coffee'
  | 'grocery-bakery'
  | 'grocery-olive'
  | 'hardware-drill'
  | 'hardware-laser'
  | 'hardware-wrench'
  | 'hardware-saw'
  | 'hotel-villa'
  | 'hotel-suite'
  | 'hotel-cabin'
  | 'hotel-loft'
  | 'academy-code'
  | 'academy-linux'
  | 'academy-cloud'
  | 'academy-db';

export interface PaletteSwatch {
  role: string;
  proportion: string;
  name: string;
  hex: string;
  usage: string;
}

export interface ProductVariant {
  id: string;
  label: string;
  priceDelta: number;
  skuSuffix: string;
}

export interface Product {
  id: string;
  sku: string;
  name: string;
  category: string;
  price: number;
  unitLabel?: string;
  level?: 'Inicial' | 'Intermedio' | 'Avanzado';
  hours?: number;
  availability: string;
  shortSpec: string;
  description: string;
  image?: string;
  imagePosition?: string;
  artwork: ArtworkVariant;
  specs: Array<{ label: string; value: string }>;
  variants: ProductVariant[];
  featured?: boolean;
}

export interface HeroSlide {
  id: string;
  indexLabel: string;
  kicker: string;
  headline: string;
  subcopy: string;
  primaryCta: string;
  secondaryCta: string;
  linkedProductId: string;
  image?: string;
  artwork: ArtworkVariant;
  captionTitle: string;
  captionMeta: string;
}

export interface ProofMetric {
  value: string;
  label: string;
  detail: string;
}

export interface StoreThemeClasses {
  isDark: boolean;
  displayFont: string;
  pageBg: string;
  surfaceBg: string;
  surfaceElevated: string;
  surfaceMuted: string;
  borderHairline: string;
  textPrimary: string;
  textSecondary: string;
  textMuted: string;
  accentBg: string;
  accentBgHover: string;
  accentText: string;
  accentTextOnSurface: string;
  accentRing: string;
  tabContainerBg: string;
  tabActiveBg: string;
  tabActiveText: string;
  tabInactiveText: string;
  inputBg: string;
  cardHoverShadow: string;
  radiusCard: string;
  radiusControl: string;
}

export interface StoreModel {
  id: StoreId;
  orderLabel: string;
  shortLabel: string;
  brandName: string;
  sectorLabel: string;
  isHospitality?: boolean;
  isAcademy?: boolean;
  navCatalogLabel?: string;
  cartLabel?: string;
  actionLabel?: string;
  quantityUnitLabel?: string;
  currencySymbol: string;
  freeShippingThreshold: number;
  shippingCost: number;
  searchPlaceholder: string;
  featuredTitle: string;
  featuredSubtitle: string;
  catalogTitle: string;
  catalogSubtitle: string;
  proofKicker: string;
  proofHeadline: string;
  proofBody: string;
  proofMetrics: ProofMetric[];
  testimonial: {
    quote: string;
    author: string;
    role: string;
    organization: string;
  };
  categories: string[];
  heroSlides: HeroSlide[];
  products: Product[];
  palette: PaletteSwatch[];
  typographyNote: string;
  theme: StoreThemeClasses;
}

export interface CartItem {
  storeId: StoreId;
  product: Product;
  variant: ProductVariant;
  quantity: number;
}

export interface OrderReceipt {
  orderNumber: string;
  storeName: string;
  customerName: string;
  address: string;
  paymentMethod: string;
  subtotal: number;
  shipping: number;
  total: number;
  itemCount: number;
  estimatedDelivery: string;
}
