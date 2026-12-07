import { useEffect, useState } from 'react';
import { ArrowLeft, ArrowRight, Pause, Play } from 'lucide-react';
import { AnimatePresence, motion } from 'motion/react';
import { StoreModel } from '../types/store';
import { ProductVisual } from './ProductVisual';

interface HeroCarouselProps {
  store: StoreModel;
  onInspectProductById: (productId: string) => void;
}

export function HeroCarousel({ store, onInspectProductById }: HeroCarouselProps) {
  const [activeIndex, setActiveIndex] = useState(0);
  const [isPaused, setIsPaused] = useState(false);

  const slides = store.heroSlides;
  const currentSlide = slides[activeIndex] ?? slides[0];
  const { theme } = store;

  useEffect(() => {
    setActiveIndex(0);
    setIsPaused(false);
  }, [store.id]);

  useEffect(() => {
    if (isPaused) return;
    const timer = window.setInterval(() => {
      setActiveIndex((prev) => (prev + 1) % slides.length);
    }, 6000);
    return () => window.clearInterval(timer);
  }, [isPaused, slides.length]);

  const handlePrev = () => {
    setActiveIndex((prev) => (prev - 1 + slides.length) % slides.length);
  };

  const handleNext = () => {
    setActiveIndex((prev) => (prev + 1) % slides.length);
  };

  return (
    <section
      id="inicio"
      className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-14 lg:pt-12 lg:pb-20"
      onMouseEnter={() => setIsPaused(true)}
      onMouseLeave={() => setIsPaused(false)}
      aria-roledescription="carousel"
      aria-label={`Destacados de ${store.brandName}`}
    >
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-stretch">
        <div
          className={`lg:col-span-5 flex flex-col justify-between p-6 sm:p-8 lg:p-10 border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard}`}
        >
          <AnimatePresence mode="wait">
            <motion.div
              key={currentSlide.id}
              initial={{ opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -8 }}
              transition={{ duration: 0.24, ease: [0.16, 1, 0.3, 1] }}
              className="space-y-5"
            >
              <p className={`text-xs sm:text-sm font-medium ${theme.accentTextOnSurface}`}>
                {currentSlide.kicker}
              </p>

              <h1
                className={`${theme.displayFont} text-3xl sm:text-4xl lg:text-[2.65rem] font-semibold leading-[1.12] tracking-tight text-balance ${theme.textPrimary}`}
              >
                {currentSlide.headline}
              </h1>

              <p className={`text-base leading-relaxed ${theme.textSecondary} max-w-[52ch]`}>
                {currentSlide.subcopy}
              </p>

              <div className="pt-2 flex flex-wrap items-center gap-3">
                <a
                  href="#catalogo"
                  className={`inline-flex items-center justify-center px-5 py-3 min-h-[44px] text-sm font-medium whitespace-nowrap shrink-0 ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none`}
                >
                  {currentSlide.primaryCta}
                </a>

                <button
                  type="button"
                  onClick={() => onInspectProductById(currentSlide.linkedProductId)}
                  className={`inline-flex items-center justify-center px-4 py-3 min-h-[44px] text-sm font-medium whitespace-nowrap shrink-0 border ${theme.borderHairline} ${theme.textPrimary} ${theme.radiusControl} transition-colors duration-150 ${
                    theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
                  } ${theme.accentRing} focus-visible:outline-none`}
                >
                  {currentSlide.secondaryCta}
                </button>
              </div>
            </motion.div>
          </AnimatePresence>

          <div
            className={`mt-10 pt-6 border-t ${theme.borderHairline} flex items-center justify-between gap-4`}
          >
            <div className="flex items-center gap-1.5" role="tablist" aria-label="Diapositivas">
              {slides.map((slide, idx) => {
                const isActive = idx === activeIndex;
                return (
                  <button
                    key={slide.id}
                    type="button"
                    role="tab"
                    aria-selected={isActive}
                    aria-label={`Ir a la diapositiva ${slide.indexLabel}`}
                    onClick={() => setActiveIndex(idx)}
                    className={`min-w-[40px] min-h-[40px] px-2.5 text-xs font-mono-tabular font-medium transition-colors duration-150 ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none ${
                      isActive
                        ? `${theme.accentBg} ${theme.accentText}`
                        : `${theme.textMuted} ${
                            theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.05]'
                          }`
                    }`}
                  >
                    {slide.indexLabel}
                  </button>
                );
              })}
            </div>

            <div className="flex items-center gap-1.5">
              <button
                type="button"
                onClick={() => setIsPaused((prev) => !prev)}
                aria-label={isPaused ? 'Reanudar carrusel' : 'Pausar carrusel'}
                className={`w-10 h-10 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.textSecondary} ${theme.radiusControl} transition-colors duration-150 ${
                  theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
                } ${theme.accentRing} focus-visible:outline-none`}
              >
                {isPaused ? <Play className="w-4 h-4" /> : <Pause className="w-4 h-4" />}
              </button>
              <button
                type="button"
                onClick={handlePrev}
                aria-label="Diapositiva anterior"
                className={`w-10 h-10 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.textPrimary} ${theme.radiusControl} transition-colors duration-150 ${
                  theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
                } ${theme.accentRing} focus-visible:outline-none`}
              >
                <ArrowLeft className="w-4 h-4" />
              </button>
              <button
                type="button"
                onClick={handleNext}
                aria-label="Siguiente diapositiva"
                className={`w-10 h-10 inline-flex items-center justify-center border ${theme.borderHairline} ${theme.textPrimary} ${theme.radiusControl} transition-colors duration-150 ${
                  theme.isDark ? 'hover:bg-[#1E2633]' : 'hover:bg-black/[0.04]'
                } ${theme.accentRing} focus-visible:outline-none`}
              >
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>

        <div
          className={`lg:col-span-7 relative min-h-[300px] sm:min-h-[400px] lg:min-h-[490px] overflow-hidden border ${theme.borderHairline} ${theme.surfaceElevated} ${theme.radiusCard}`}
        >
          <AnimatePresence mode="wait">
            <motion.div
              key={currentSlide.id}
              initial={{ opacity: 0.25, scale: 1.02 }}
              animate={{ opacity: 1, scale: 1 }}
              exit={{ opacity: 0.25 }}
              transition={{ duration: 0.3, ease: [0.16, 1, 0.3, 1] }}
              className="w-full h-full lg:h-full"
            >
              <ProductVisual
                image={currentSlide.image}
                artwork={currentSlide.artwork}
                storeId={store.id}
                alt={currentSlide.captionTitle}
                isHero
                className="min-h-[300px] sm:min-h-[400px] lg:h-full"
              />
            </motion.div>
          </AnimatePresence>

          <div
            className="absolute inset-x-0 bottom-0 p-5 sm:p-6 bg-gradient-to-t from-black/80 via-black/45 to-transparent flex flex-col sm:flex-row sm:items-end justify-between gap-2 pointer-events-none"
          >
            <div>
              <p className="text-sm sm:text-base font-semibold text-white">
                {currentSlide.captionTitle}
              </p>
              <p className="text-xs sm:text-sm text-white/85 font-mono-tabular">
                {currentSlide.captionMeta}
              </p>
            </div>
            <span className="text-xs font-mono-tabular text-white/80">
              {currentSlide.indexLabel} / 0{slides.length}
            </span>
          </div>
        </div>
      </div>
    </section>
  );
}
